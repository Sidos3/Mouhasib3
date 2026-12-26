<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (! Auth::user()->is_confirmed) {
                Auth::logout();

                return redirect()->back()
                    ->withInput($request->only('username'))
                    ->withErrors(['username' => __('Confirmez votre adresse e-mail avant de vous connecter.')]);
            }

            return redirect()->intended('/home'); // Redirect to the intended page after successful login
        } else {
            return $this->sendFailedLoginResponse($request);
        }
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        $error = Lang::get('auth.failed');

        if ($request->expectsJson()) {
            return response()->json(['message' => $error], 422);
        }

        return redirect()->back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors(['username' => $error]);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
