<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activites;
use Illuminate\Foundation\Auth\RegistersUsers;
use App\Mail\RegistrationMail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest');
    }

    /** L'activité se choisit d'abord sur la page d'accueil. */
    public function showRegistrationForm(Request $request)
    {
        $activite = $request->old('activity', $request->query('activite'));

        return Activites::existe($activite)
            ? view('auth.register', ['activite' => $activite])
            : redirect()->to(route('accueil').'#activites');
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'activity' => ['required', Rule::in(array_keys(Activites::LISTE))],
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
    }

    protected function create(array $data)
    {
        $user = new User([
            'username' => $data['username'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'] ?? null,
            'password' => Hash::make($data['password']),
            'confirmation_token' => Str::random(60),
            'activity' => $data['activity'],
            // Le rôle vient de l'activité, jamais du formulaire.
            'role' => Activites::LISTE[$data['activity']][4],
        ]);
        $user->forceFill(['referrer_id' => User::where('role', 'comptable')->where('referral_code', session('invitation', ''))->value('id')])->save();

        return $user;
    }

    public function register(Request $request)
    {
        $this->validator($request->all())->validate();

        $user = $this->create($request->all());

        try {
            Mail::to($user->email)->send(new RegistrationMail([
                'username' => $user->username,
                'confirmation_url' => route('confirmation', ['token' => $user->confirmation_token]),
            ]));
        } catch (\Throwable $e) {
            // Sans e-mail, le compte serait inutilisable : on l'annule.
            report($e);
            $user->delete();

            return redirect()->back()->withInput($request->except('password', 'password_confirmation'))
                ->with('error', __("L'e-mail de confirmation n'a pas pu être envoyé. Réessayez plus tard."));
        }

        return redirect()->route('login')->with('success', __('Inscription réussie. Confirmez votre adresse avec le lien envoyé par e-mail.'));
    }

    public function confirmEmail($token)
    {
        $user = User::where('confirmation_token', $token)->first();

        if (! $user) {
            return redirect()->route('login')->with('error', __('Lien de confirmation invalide ou déjà utilisé.'));
        }

        // forceFill : "is_confirmed" n'est volontairement pas modifiable en masse.
        $user->forceFill(['is_confirmed' => true, 'confirmation_token' => null])->save();

        return redirect()->route('login')->with('success', __('Adresse confirmée. Vous pouvez vous connecter.'));
    }
}
