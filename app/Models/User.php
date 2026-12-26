<?php

namespace App\Models;

use App\Notifications\CustomVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'username',  'email', 'password', 'phone_number', 'confirmation_token', 'role',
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
        'is_supplier' => 'boolean',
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

    public function products()
    {
        return $this->hasMany(Product::class, 'fournisseur_user_id');
    }

    /** Tableau de bord de l'entreprise, ou null si l'utilisateur n'en a pas. */
    public function companyDashboard(): ?string
    {
        return ['admin' => 'admin.dashboard', 'comptable' => 'comptable.dashboard'][$this->role] ?? null;
    }

    /** Retient le dernier espace ouvert, pour y revenir à la prochaine connexion. */
    public function rememberSpace(string $espace): void
    {
        if ($this->last_space !== $espace) {
            $this->forceFill(['last_space' => $espace])->save();
        }
    }

    /** Entreprises dont l'utilisateur est propriétaire ou comptable. */
    public function accessibleCompanies()
    {
        return Company::where(function ($query) {
            $query->where('admin_user_id', $this->id)
                ->orWhere('comptable_user_id', $this->id);
        })->orderBy('company_name');
    }
}
