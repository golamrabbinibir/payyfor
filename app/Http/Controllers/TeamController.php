<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Owner only: the people who help run the business, and what each may open. */
class TeamController extends UserController
{
    public function members()
    {
        return view('admin.team', [
            'members' => User::where('role', 'admin')->whereNotNull('permissions')->orderBy('name')->get(),
            'parts' => Permissions::ALL,
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
        ] + $this->rules());

        $password = Str::password(12, symbols: false);
        $member = new User(['name' => $data['name'], 'email' => $data['email'], 'role' => 'admin', 'password' => $password]);
        // Always a list, never null: null would make this person an owner.
        $member->permissions = array_values($data['permissions'] ?? []);
        $member->save();

        return $this->deliver($member, $password, 'Team member added.');
    }

    public function update(Request $request, User $member)
    {
        $this->guardMember($member);
        $data = $request->validate($this->rules());
        $member->permissions = array_values($data['permissions'] ?? []);
        $member->save();

        return back()->with('ok', "Access saved for {$member->name}.");
    }

    /**
     * Fixes a name or email. A changed email means whoever got the old mail
     * must be shut out: new password, signed-in sessions ended.
     */
    public function details(Request $request, User $member)
    {
        $this->guardMember($member);
        $data = $request->validateWithBag('member' . $member->id, [
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($member->id)],
        ]);
        $moved = strcasecmp($data['email'], $member->email) !== 0;
        $member->fill($data);

        if (! $moved) {
            $member->save();

            return back()->with('ok', 'Saved.');
        }

        $password = Str::password(12, symbols: false);
        $member->password = $password;
        $member->must_change_password = true;
        $member->setRememberToken(Str::random(60));
        $member->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $member->id)->delete();
        }

        return $this->deliver($member, $password, 'Email changed.');
    }

    public function status(User $member)
    {
        $this->guardMember($member);
        $member->update(['active' => ! $member->active]);

        return back()->with('ok', $member->active ? 'Account enabled.' : 'Account disabled.');
    }

    public function password(User $member)
    {
        $this->guardMember($member);
        $password = Str::password(12, symbols: false);
        $member->update(['password' => $password, 'must_change_password' => true]);

        return $this->deliver($member, $password, 'New password set.');
    }

    private function rules(): array
    {
        return ['permissions' => 'nullable|array', 'permissions.*' => Rule::in(array_keys(Permissions::ALL))];
    }

    private function guardMember(User $member): void
    {
        abort_unless($member->isAdmin() && ! $member->isOwner(), 404);
    }
}
