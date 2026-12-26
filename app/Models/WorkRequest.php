<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Offre d'une entreprise à un comptable, ou candidature d'un comptable à une entreprise. */
class WorkRequest extends Model
{
    protected $fillable = ['company_id', 'comptable_user_id', 'sender', 'status', 'message'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function comptable()
    {
        return $this->belongsTo(User::class, 'comptable_user_id');
    }

    public static function envoyer(Company $company, User $comptable, string $sender, ?string $message): void
    {
        DB::transaction(function () use ($company, $comptable, $sender, $message) {
            // Le verrou sur l'entreprise évite deux envois simultanés.
            $company = Company::lockForUpdate()->findOrFail($company->id);
            $demande = self::firstOrNew(['company_id' => $company->id, 'comptable_user_id' => $comptable->id]);

            if ($company->comptable_user_id) {
                self::refus(__('Cette entreprise a déjà un comptable.'));
            }
            if ($demande->status === 'pending') {
                self::refus(__('Une demande est déjà en attente.'));
            }
            // Après un refus, seul celui qui a refusé peut relancer.
            if ($demande->status === 'refused' && $demande->sender === $sender) {
                self::refus(__('Votre demande précédente a été refusée.'));
            }

            $demande->fill(['sender' => $sender, 'status' => 'pending', 'message' => $message])->save();
        });
    }

    /** Le destinataire accepte : le comptable obtient l'accès à l'entreprise. */
    public function accepter(): void
    {
        DB::transaction(function () {
            $company = Company::lockForUpdate()->findOrFail($this->company_id);
            $this->refresh();
            if ($company->comptable_user_id || $this->status !== 'pending') {
                self::refus(__("Cette demande n'est plus disponible."));
            }

            $this->update(['status' => 'accepted']);
            $company->affecter($this->comptable);
        });
    }

    private static function refus(string $message): never
    {
        throw ValidationException::withMessages(['demande' => $message]);
    }
}
