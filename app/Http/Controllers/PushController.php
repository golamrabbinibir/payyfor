<?php

namespace App\Http\Controllers;

use App\Support\Push;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000', fn ($name, $value, $fail) => Push::allowed($value) || $fail('This browser is not supported.')],
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_\-]{87}=?$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_\-]{22}(==)?$/'],
        ]);
        $hash = hash('sha256', $data['endpoint']);
        // A phone belongs to whoever signed in on it last.
        DB::table('push_subscriptions')->updateOrInsert(['endpoint_hash' => $hash], [
            'user_id' => $request->user()->id, 'endpoint' => $data['endpoint'],
            'p256dh' => $data['keys']['p256dh'], 'auth' => $data['keys']['auth'],
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $request->session()->put('push_hash', $hash);

        return response()->json(['ok' => true]);
    }

    public function test(Request $request)
    {
        Push::send($request->user(), 'PayyFor', 'Notifications are on for this phone.', route('notifications'));

        return response()->json(['ok' => true]);
    }
}
