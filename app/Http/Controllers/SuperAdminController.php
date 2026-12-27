<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Support\Graphique;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    /** Libellés traduits à l'affichage. */
    public const ROLES = [
        'admin' => 'Administrateur',
        'comptable' => 'Comptable',
        'fournisseur' => 'Fournisseur',
        'user' => 'Sans rôle',
        'superadmin' => 'Super administrateur',
        'vendeur' => 'Vendeur',
    ];

    /** Tous les comptes de l'application. Les écritures des entreprises restent privées. */
    public function dashboard(Request $request)
    {
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $role = array_key_exists((string) $request->string('role'), self::ROLES) ? (string) $request->string('role') : '';

        $users = User::query()
            ->with(['ownedCompanies', 'managedCompanies'])
            ->withCount('products')
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->when($q !== '', fn ($query) => $query->where(function ($query) use ($q) {
                foreach (['username', 'email', 'phone_number'] as $colonne) {
                    $query->orWhere($colonne, 'like', "%$q%");
                }
            }))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        $mois = Graphique::mois(now()->subMonthsNoOverflow(11)->toDateString(), now()->toDateString());
        $parRole = User::selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');
        $total = $parRole->sum();
        $confirmes = User::where('is_confirmed', true)->count();

        return view('superadmin.dashboard.index', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'roles' => self::ROLES,
            'total' => $total,
            'confirmes' => $confirmes,
            'tauxConfirmes' => $total ? (int) floor($confirmes / $total * 100) : null,
            'nouveaux' => User::where('created_at', '>=', now()->subDays(30))->count(),
            // Ordre fixe : chaque rôle garde toujours la même couleur.
            'partsRoles' => collect(self::ROLES)->map(fn ($nom, $cle) => ['label' => __($nom), 'valeur' => (int) ($parRole[$cle] ?? 0)])->values()->all(),
            'mois' => $mois,
            'inscriptions' => User::where('created_at', '>=', $mois->first())->toBase()
                ->selectRaw('DATE(created_at) as jour, count(*) as n')->groupBy('jour')->get()
                ->groupBy(fn ($l) => substr($l->jour, 0, 7))->map(fn ($l) => (int) $l->sum('n'))->all(),
            'entreprises' => Company::count(),
        ]);
    }
}
