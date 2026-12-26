<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;


class ServiceController extends Controller
{
    /** Choix du rôle, une seule fois. */
    public function index(Request $request)
    {
        return $request->user()->role === 'user' ? view('Services.index') : redirect()->route('home');
    }

    /** Seul l'administrateur (ou un compte sans rôle, qui le devient) crée une entreprise. */
    public function ServiceAdmin(Request $request)
    {
        return in_array($request->user()->role, ['user', 'admin']) ? view('Services.AdminService') : redirect()->route('home');
    }
}
