<?php

namespace App\Models;

use App\Services\Comptabilite;
use App\Services\Gestion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Commande d'une entreprise à un fournisseur inscrit. */
class Commande extends Model
{
    public const ETATS = ['pending' => 'En attente', 'accepted' => 'Acceptée', 'refused' => 'Refusée', 'cancelled' => 'Annulée', 'received' => 'Reçue'];

    protected $fillable = ['fournisseur_user_id', 'token', 'status', 'total', 'message'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function fournisseur()
    {
        return $this->belongsTo(User::class, 'fournisseur_user_id');
    }

    public function lines()
    {
        return $this->hasMany(CommandeLine::class);
    }

    /** $quantites : [product_id => quantité] ; les prix viennent du catalogue. */
    public static function passer(Company $company, User $fournisseur, array $quantites, string $token, ?string $message): self
    {
        return DB::transaction(function () use ($company, $fournisseur, $quantites, $token, $message) {
            Company::lockForUpdate()->findOrFail($company->id);
            if ($deja = $company->commandes()->where('token', $token)->first()) {
                return $deja;
            }

            $lignes = $fournisseur->products()->enVente()->whereIn('id', array_keys($quantites))->get()->map(function ($p) use ($quantites) {
                if ($p->quantity < $quantites[$p->id]) {
                    self::refus(__('Stock insuffisant pour :article (reste :reste).', ['article' => $p->product_name, 'reste' => $p->quantity]));
                }

                return ['product_id' => $p->id, 'name' => $p->product_name, 'quantity' => (int) $quantites[$p->id], 'unit_price' => $p->price];
            });
            if ($lignes->count() !== count($quantites) || $lignes->isEmpty()) {
                self::refus(__('Un article n\'est plus disponible.'));
            }

            $commande = $company->commandes()->create([
                'fournisseur_user_id' => $fournisseur->id, 'token' => $token, 'message' => $message,
                'total' => $lignes->sum(fn ($l) => Comptabilite::centimes($l['unit_price']) * $l['quantity']) / 100,
            ]);
            $commande->lines()->createMany($lignes->all());

            return $commande;
        });
    }

    /** Le fournisseur accepte : les quantités sont retirées de son stock. */
    public function accepter(): void
    {
        $this->changer('pending', 'accepted', function () {
            foreach ($this->lines as $l) {
                $p = Product::lockForUpdate()->find($l->product_id);
                if (! $p || $p->quantity < $l->quantity) {
                    self::refus(__('Stock insuffisant pour :article (reste :reste).', ['article' => $l->name, 'reste' => $p->quantity ?? 0]));
                }
                $p->decrement('quantity', $l->quantity);
            }
        });
    }

    /** L'entreprise a reçu la marchandise : achat, stock et dette sont enregistrés. $d : lignes [id => [article_id, sale_price]], method, recu */
    public function recevoir(Gestion $gestion, User $user, array $d): void
    {
        $this->changer('accepted', 'received', function () use ($gestion, $user, $d) {
            $contact = $this->company->contacts()->firstOrCreate(
                ['type' => 'fournisseur', 'fournisseur_user_id' => $this->fournisseur_user_id],
                ['name' => $this->fournisseur->username, 'phone' => $this->fournisseur->phone_number],
            );
            $lignes = $this->lines->map(fn ($l) => [
                'quantity' => $l->quantity,
                'unit_price' => $l->unit_price,
                'article_id' => $d['lignes'][$l->id]['article_id'] ?? $this->company->articles()->create([
                    'name' => $l->name, 'sale_price' => $d['lignes'][$l->id]['sale_price'], 'cost_price' => $l->unit_price, 'quantity' => 0,
                ])->id,
            ])->all();
            $gestion->acheter($this->company, $user, ['token' => $this->token, 'contact_id' => $contact->id, 'method' => $d['method'], 'recu' => $d['recu'] ?? null, 'lignes' => $lignes]);
        });
    }

    public function changer(string $de, string $vers, ?callable $action = null): void
    {
        DB::transaction(function () use ($de, $vers, $action) {
            if (self::lockForUpdate()->findOrFail($this->id)->status !== $de) {
                self::refus(__('Cette commande a déjà changé. Actualisez la page.'));
            }
            $action && $action();
            $this->update(['status' => $vers]);
        });
    }

    private static function refus(string $message): never
    {
        throw ValidationException::withMessages(['commande' => $message]);
    }
}
