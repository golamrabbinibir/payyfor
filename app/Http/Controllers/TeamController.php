<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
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
            'phone' => 'nullable|string|max:30',
        ] + $this->rules());

        $password = Str::password(12, symbols: false);
        $member = new User(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'role' => 'admin', 'password' => $password]);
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
