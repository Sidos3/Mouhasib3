<?php


namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Mail\ResetPasswordEmail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.passwords.email');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            try {
                $url = route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]);
                Mail::to($user->email)->send(new ResetPasswordEmail($url));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Même réponse dans tous les cas, pour ne pas révéler quelles adresses existent.
        return redirect()->back()->with('success', __('Si cette adresse est inscrite, un lien de réinitialisation vient d\'être envoyé.'));
    }
}
