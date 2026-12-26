<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        return match ($request->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'comptable' => redirect()->route('comptable.dashboard'),
            'superadmin' => redirect()->route('superadmin.dashboard'),
            default => view('home'),
        };
    }

    public function superAdminDashboard()
    {
        return view('superadmin.dashboard.index');
    }
}
