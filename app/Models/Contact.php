<?php

namespace App\Models;

use App\Services\Comptabilite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Client ou fournisseur de l'entreprise, avec sa dette. */
class Contact extends Model
{
    protected $fillable = ['type', 'name', 'phone', 'fournisseur_user_id'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function operations()
    {
        return $this->hasMany(Operation::class);
    }

    /** Reste à payer, en centimes. */
    public function dette(): int
    {
        return self::calculer($this->operations()->whereNull('cancelled_at')->get())['dette'];
    }

    /** Les paiements soldent d'abord les achats les plus anciens : « depuis » est la date du plus ancien impayé. */
    public static function calculer(Collection $operations): array
    {
        [$paiements, $credits] = $operations->partition(fn ($o) => in_array($o->type, ['encaissement', 'reglement']));
        $verse = $paiements->sum(fn ($o) => Comptabilite::centimes($o->total));
        $dette = 0;
        $depuis = null;
        foreach ($credits->sortBy([['date', 'asc'], ['id', 'asc']]) as $o) {
            $reste = Comptabilite::centimes($o->total) - Comptabilite::centimes($o->paid);
            $couvert = min($verse, $reste);
            $verse -= $couvert;
            $dette += $reste - $couvert;
            if ($reste > $couvert) {
                $depuis ??= $o->date;
            }
        }

        return ['dette' => $dette - $verse, 'depuis' => $depuis];
    }

    /** Lien WhatsApp avec le rappel déjà écrit ; un numéro local à 8 chiffres reçoit l'indicatif 222. */
    public function rappel(int $dette, string $entreprise): ?string
    {
        $numero = ltrim(preg_replace('/\D/', '', (string) $this->phone), '0');
        if (strlen($numero) < 8) {
            return null;
        }
        $texte = __('Bonjour :nom, il vous reste :montant MRU à payer chez :entreprise. Merci.', [
            'nom' => $this->name, 'montant' => number_format($dette / 100, 2, ',', ' '), 'entreprise' => $entreprise,
        ]);

        return 'https://wa.me/'.(strlen($numero) === 8 ? '222' : '').$numero.'?text='.rawurlencode($texte);
    }
}
