<?php

namespace App\Http\Controllers;

use App\Support\Notices;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** A person's own picture and notifications. */
class AccountController extends Controller
{
    public function photo(Request $request)
    {
        // No SVG: it can carry scripts.
        $request->validate(['photo' => 'required|file|mimes:png,jpg,jpeg,webp|max:2048']);

        $user = $request->user();
        $file = $request->file('photo');
        $name = Str::random(40) . '.' . (['jpeg' => 'jpg'][$file->extension()] ?? $file->extension());
        $this->forget($user);
        if (! is_dir($user::photoDir())) {
            mkdir($user::photoDir(), 0755, true);
        }
        $file->move($user::photoDir(), $name);
        $user->forceFill(['photo' => $name])->save();

        return back()->with('ok', 'Photo saved.');
    }

    public function removePhoto(Request $request)
    {
        $this->forget($request->user());
        $request->user()->forceFill(['photo' => null])->save();

        return back()->with('ok', 'Photo removed.');
    }

    private function forget($user): void
    {
        if ($user->photo && is_file($path = $user::photoDir() . '/' . $user->photo)) {
            unlink($path);
        }
    }

    public function notifications(Request $request)
    {
        return view('auth.notifications', ['items' => Notices::for($request->user(), 100)]);
    }

    public function read(Request $request)
    {
        $request->user()->forceFill(['notified_at' => now()])->save();

        return back();
    }
}
