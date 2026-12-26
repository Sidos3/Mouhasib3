<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Entreprise active, définie par le middleware "company". */
    protected function company(Request $request): Company
    {
        return $request->attributes->get('company');
    }

    /** Période demandée ; l'année en cours par défaut. */
    protected function periode(Request $request): array
    {
        $data = $request->validate([
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $du = $data['du'] ?? now()->startOfYear()->toDateString();
        $au = $data['au'] ?? now()->endOfYear()->toDateString();

        return $du <= $au ? [$du, $au] : [$au, $du];
    }
}
