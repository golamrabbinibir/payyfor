<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    /** What each of the three sign-in pages says, keyed by the role it lets in. */
    public const PAGES = [
        'admin' => ['badge' => 'Admin', 'intro' => 'For the team: use your email and password.'],
        'client' => ['badge' => 'Customer', 'intro' => 'For customers: use your email and password.'],
        'vendor' => ['badge' => 'Supplier', 'intro' => 'Your sales, card funding and ACH funding, with what is paid and due in USDT.'],
    ];

    public function show(string $as)
    {
        return view('auth.login', ['as' => $as, 'page' => self::PAGES[$as]]);
    }

    public function login(Request $request, string $as)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = $as . '|' . Str::lower($data['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in 15 minutes.']);
        }

        // The role is part of the check: each page only lets in its own kind of account.
        if (! Auth::attempt($data + ['active' => true, 'role' => $as], $request->boolean('remember'))) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['email' => 'Email or password is not correct.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    /** A customer opening their own account. The role is fixed here, never taken from the form. */
    public function register(Request $request)
    {
        // A field people never see. Only form-filling robots type in it.
        abort_if($request->filled('website'), 422);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'required|string|max:30',
            'company' => 'nullable|string|max:120',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['email.unique' => 'There is already an account with this email. Sign in, or use "Forgot password".']);

        // They chose the password themselves, so there is nothing to force them to change.
        $user = User::create($data + ['role' => 'client', 'must_change_password' => false, 'note' => 'Signed up on the website']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('ok', 'Your account is ready.');
    }

    public function logout(Request $request)
    {
        $back = $request->user()->loginUrl();
        // Signing out also stops notifications to this phone.
        if ($hash = $request->session()->get('push_hash')) {
            \Illuminate\Support\Facades\DB::table('push_subscriptions')->where('endpoint_hash', $hash)->where('user_id', $request->user()->id)->delete();
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($back);
    }

    public function forgot(string $as)
    {
        return view('auth.forgot', ['as' => $as, 'page' => self::PAGES[$as]]);
    }

    public function sendReset(Request $request, string $as)
    {
        $data = $request->validate(['email' => 'required|email']);
        try {
            Password::sendResetLink($data + ['role' => $as, 'active' => true]);
        } catch (Throwable $e) {
            report($e);
        }

        // Same answer either way, so the page does not reveal who has an account.
        return back()->with('ok', 'If that email has an account here, a reset link has been sent to it.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $done = null;
        $status = Password::reset($data, function (User $user, string $password) use (&$done) {
            $user->forceFill([
                'password' => Hash::make($password),
                'must_change_password' => false,
                'remember_token' => Str::random(60),
            ])->save();
            \App\Support\Push::forget($user->id);
            $done = $user;
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This reset link is not valid any more. Ask for a new one.']);
        }

        return redirect($done->loginUrl())->with('ok', 'Password changed. Sign in with the new one.');
    }

    /** New accounts set their password here first; everyone else changes it inside the profile. */
    public function editPassword(Request $request)
    {
        return view('auth.password');
    }

    public function editProfile()
    {
        return view('auth.profile');
    }

    public function updateProfile(Request $request)
    {
        $request->user()->update($request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:120',
        ]));

        return redirect()->route('profile.edit')->with('ok', 'Profile saved.');
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $first = $user->must_change_password;

        // On the first sign-in they have only just typed the temporary password, so it is not asked for again.
        // It still may not be kept as their own password.
        $rules = ['required', 'confirmed', PasswordRule::min(8), function ($attribute, $value, $fail) use ($user) {
            if (Hash::check($value, $user->password)) {
                $fail('Choose a password that is different from your current one.');
            }
        }];

        $data = $request->validate($first
            ? ['password' => $rules]
            : ['current_password' => 'required|current_password', 'password' => $rules]);

        $request->user()->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);
        $request->session()->regenerate();

        return redirect()->route($first ? 'home' : 'profile.edit')->with('ok', 'Password changed.');
    }
}
