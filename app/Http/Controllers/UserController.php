<?php

namespace App\Http\Controllers;

use App\Mail\AccountDetails;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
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
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'company' => 'nullable|string|max:120',
        ]);

        $password = Str::password(12, symbols: false);
        $user = User::create($data + ['role' => $role, 'password' => $password]);

        return $this->deliver($user, $password, ucfirst($role) . ' created.');
    }

    public function show(User $user)
    {
        abort_if($user->isAdmin(), 404);

        return view('admin.ledger', [
            'user' => $user,
            'totals' => $user->totals(),
            'entries' => $user->entries()->latest('entry_date')->latest('id')->paginate(25),
            'payments' => $user->payments()->latest('paid_on')->latest('id')->get(),
        ]);
    }

    public function resend(User $user)
    {
        abort_if($user->isAdmin(), 404);

        $password = Str::password(12, symbols: false);
        $user->update(['password' => $password, 'must_change_password' => true]);

        return $this->deliver($user, $password, 'New password set.');
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->update(['active' => ! $user->active]);

        return back()->with('ok', $user->active ? 'Account enabled.' : 'Account disabled.');
    }

    private function deliver(User $user, string $password, string $message)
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
