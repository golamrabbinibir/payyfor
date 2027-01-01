<?php

namespace App\Http\Controllers;

use App\Mail\AccountDetails;
use App\Models\BankAccount;
use App\Models\PaymentProof;
use App\Models\User;
use App\Support\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class UserController extends Controller
{
    public function index(string $role)
    {
        return view('admin.users', [
            'role' => $role,
            'users' => User::where('role', $role)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $role)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => [$role === 'vendor' ? 'nullable' : 'required', 'email', 'max:190', 'unique:users,email'],
            'note' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:120',
        ]);

        $password = Str::password(12, symbols: false);
        $login = filled($data['email'] ?? null);
        if (! $login) {
            $data['email'] = 'vendor-' . Str::lower(Str::random(16)) . '@no-login.invalid';
        }
        $user = User::create($data + ['role' => $role, 'password' => $password]);
        $response = $login
            ? $this->deliver($user, $password, ucfirst(User::roleWord($role)) . ' created.')
            : back()->with('ok', ucfirst(User::roleWord($role)) . ' added. No email was given, so there is no login.');

        // The "Add a new vendor" popup inside the top-up form stays on the page.
        if ($request->expectsJson()) {
            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'message' => session('ok') ?? session('error'),
            ]);
        }

        return $response;
    }

    public function show(User $user)
    {
        abort_if($user->isAdmin(), 404);

        $client = $user->role === 'client';

        return view('admin.ledger', [
            'bills' => Billing::bills($user),
            'made' => \App\Models\ClientBill::where('client_id', $user->id)->latest('id')->get(),
            'checking' => $client ? PaymentProof::pending()->where('client_id', $user->id)->get()->pluck('entry_ids')->flatten()->all() : [],
            'banks' => BankAccount::orderBy('bank_name')->get(),
            'user' => $user,
            'totals' => $user->totals(),
            'entries' => $user->entries()->latest('entry_date')->latest('id')->paginate(25),
            'payments' => $user->ledgerPayments()->latest('paid_on')->latest('id')->get(),
        ]);
    }

    public function resend(User $user)
    {
        abort_if($user->isAdmin() || ! $user->hasLogin(), 404);

        $password = Str::password(12, symbols: false);
        $user->update(['password' => $password, 'must_change_password' => true]);
        \App\Support\Push::forget($user->id);

        return $this->deliver($user, $password, 'New password set.');
    }

    /**
     * Owner only: whoever can change the email can take over the login, and a
     * supplier's login shows full card numbers.
     */
    public function details(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);
        abort_unless($request->user()->isOwner(), 403);

        $data = $request->validateWithBag('details', [
            'name' => 'required|string|max:120',
            // A supplier added without a login may stay without one.
            'email' => [$user->role === 'vendor' && ! $user->hasLogin() ? 'nullable' : 'required', 'email', 'max:190',
                Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:120',
        ]);
        if (blank($data['email'] ?? null)) {
            unset($data['email']);
        }
        $moved = isset($data['email']) && strcasecmp($data['email'], $user->email) !== 0;
        $user->fill($data);

        if (! $moved) {
            $user->save();

            return back()->with('ok', 'Saved.');
        }

        return $this->deliver($user, $this->lockOut($user), 'Email changed.');
    }

    /** A new password and no signed-in sessions, so whoever had the old login is out. */
    protected function lockOut(User $user): string
    {
        $password = Str::password(12, symbols: false);
        $user->password = $password;
        $user->must_change_password = true;
        $user->setRememberToken(Str::random(60));
        $user->save();
        \App\Support\Push::forget($user->id);
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return $password;
    }

    /** Owner only: the rate decides how much we owe the supplier. */
    public function rateAccess(Request $request, User $user)
    {
        abort_unless($user->role === 'vendor', 404);
        abort_unless($request->user()->isOwner(), 403);
        $user->forceFill(['can_rate' => ! $user->can_rate])->save();

        return back()->with('ok', $user->can_rate ? "{$user->name} can now set the USDT rate." : "{$user->name} can no longer set the USDT rate.");
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->update(['active' => ! $user->active]);

        return back()->with('ok', $user->active ? 'Account enabled.' : 'Account disabled.');
    }

    protected function deliver(User $user, string $password, string $message)
    {
        try {
            Mail::to($user->email)->send(new AccountDetails($user, $password));
        } catch (Throwable $e) {
            report($e);

            // Shown once so the admin can pass it on; the user must still change it.
            return back()->with('error', "$message The email could not be sent. Temporary password for {$user->email}: $password");
        }

        // On a local PC no real email goes out, so show the password on screen.
        if (app()->isLocal() && config('mail.default') === 'log') {
            return back()->with('ok', "$message Local mode, no email sent. Temporary password for {$user->email}: $password");
        }

        return back()->with('ok', "$message Login details sent to {$user->email}.");
    }
}
