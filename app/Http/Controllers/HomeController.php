<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $route = $request->user()->dashboardRoute();

        return $route ? redirect()->route($route) : view('home');
    }

    public function superAdminDashboard()
    {
        return view('superadmin.dashboard.index');
    }
}
