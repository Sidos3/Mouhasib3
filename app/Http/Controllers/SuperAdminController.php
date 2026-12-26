<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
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

        return view('superadmin.dashboard.index', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'roles' => self::ROLES,
            'parRole' => User::selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role'),
            'entreprises' => Company::count(),
        ]);
    }
}
