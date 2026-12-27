<?php

namespace App\Models;

use App\Notifications\CustomVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'username',  'email', 'password', 'phone_number', 'confirmation_token', 'role', 'activity',
        'is_available', 'city', 'experience', 'bio',
    ];


    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'confirmation_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_confirmed' => 'boolean',
        'is_available' => 'boolean',
        'experience' => 'integer',
    ];

    // Overriding the notification method for email verification
    public function sendEmailVerificationNotification()
    {
        $this->notify(new CustomVerifyEmail);
    }

    public function company()
    {
        return $this->hasOne(Company::class, 'admin_user_id');
    }

    public function ownedCompanies()
    {
        return $this->hasMany(Company::class, 'admin_user_id');
    }

    public function managedCompanies()
    {
        return $this->hasMany(Company::class, 'comptable_user_id');
    }

    /** Avis reçus par le comptable. */
    public function avis()
    {
        return $this->hasMany(Avis::class, 'comptable_user_id');
    }

    /** Personnes inscrites grâce au lien du comptable. */
    public function filleuls()
    {
        return $this->hasMany(User::class, 'referrer_id');
    }

    /** Lien d'invitation, créé à la première demande. */
    public function lienInvitation(): string
    {
        if (! $this->referral_code) {
            $this->forceFill(['referral_code' => Str::lower(Str::random(12))])->save();
        }

        return route('invitation', $this->referral_code);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'fournisseur_user_id');
    }

    /** Route du tableau de bord selon le rôle, ou null si le rôle n'est pas encore choisi. */
    public function dashboardRoute(): ?string
    {
        return [
            'admin' => 'espace',
            'comptable' => 'comptable.dashboard',
            'vendeur' => 'caisse.index',
            'fournisseur' => 'supplier.dashboard',
            'superadmin' => 'superadmin.dashboard',
        ][$this->role] ?? null;
    }

    /** Offres de travail auxquelles le comptable n'a pas encore répondu. */
    public function offresEnAttente(): int
    {
        return WorkRequest::where('comptable_user_id', $this->id)->where('status', 'pending')->where('sender', 'entreprise')->count();
    }

    /** Entreprises dont l'utilisateur est propriétaire, comptable ou vendeur. */
    public function accessibleCompanies()
    {
        return Company::where(function ($query) {
            $query->where('admin_user_id', $this->id)
                ->orWhere('comptable_user_id', $this->id);
            if ($this->role === 'vendeur') {
                $query->orWhere('id', $this->employer_company_id);
            }
        })->orderBy('company_name');
    }
}
