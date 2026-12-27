<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'mouhasibe_companies';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'admin_user_id',
        'comptable_user_id',
        'company_name',
        'company_address',
        'activity',
        'seeks_accountant',
    ];

    protected $casts = ['seeks_accountant' => 'boolean'];

    /**
     * Define the relationship with the admin user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    /**
     * Define the relationship with the comptable user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function comptable()
    {
        return $this->belongsTo(User::class, 'comptable_user_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function articles()
    {
        return $this->hasMany(Article::class);
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    public function operations()
    {
        return $this->hasMany(Operation::class);
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    public function avis()
    {
        return $this->hasMany(Avis::class);
    }

    public function closings()
    {
        return $this->hasMany(CashClosing::class);
    }

    public function workRequests()
    {
        return $this->hasMany(WorkRequest::class);
    }

    /** Donne l'accès au comptable et clôt les autres demandes en attente. */
    public function affecter(User $comptable): void
    {
        $this->update(['comptable_user_id' => $comptable->id, 'seeks_accountant' => false]);
        $this->workRequests()->where('status', 'pending')->update(['status' => 'closed']);
    }

    public function comptes()
    {
        return $this->hasMany(Compte::class);
    }

    public function journals()
    {
        return $this->hasMany(Journal::class);
    }
}
