<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use App\Models\VisitorChat;
use App\Models\VisitorMessage;
use Illuminate\Http\Request;

/** Live chat between the admin and one customer or supplier. The browser polls every few seconds. */
class ChatController extends Controller
{
    /* Customer / supplier side: the thread is always the signed-in user's own. */

    public function mine(Request $request)
    {
        $user = $request->user();
        $unread = Message::where('user_id', $user->id)->where('sender_id', '!=', $user->id)->whereNull('read_at');
        if ($request->boolean('open')) {
            $unread->update(['read_at' => now()]);
        }

        return response()->json([
            'messages' => $this->thread($user, (int) $request->query('after'), fn (Message $m) => $m->sender_id === $user->id),
            'unread' => $request->boolean('open') ? 0 : $unread->count(),
        ]);
    }

    public function send(Request $request)
    {
        return $this->post($request, $request->user());
    }

    /* Admin side. */

    public function index(Request $request)
    {
        $last = Message::selectRaw('user_id, max(id) as id')->groupBy('user_id')->pluck('id', 'user_id');
        $unread = Message::unreadForAdmin()->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $previews = Message::whereIn('id', $last->values())->get()->keyBy('user_id');

        $people = User::whereIn('role', ['client', 'vendor'])->orderBy('name')->get()
            ->sortByDesc(fn (User $u) => $last[$u->id] ?? 0)->values();
        $selected = $request->query('user') ? $people->firstWhere('id', (int) $request->query('user')) : null;

        $visitors = VisitorChat::with(['messages' => fn ($q) => $q->latest('id')])
            ->withCount(['messages as unread' => fn ($q) => $q->where('from_team', false)->whereNull('read_at')])
            ->get()->sortByDesc(fn (VisitorChat $c) => $c->messages->first()?->id ?? 0)->take(50)->values();
        $visitor = $request->query('visitor') ? VisitorChat::find((int) $request->query('visitor')) : null;

        return view('admin.chat', compact('people', 'selected', 'unread', 'previews', 'visitors', 'visitor'));
    }

    public function show(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);
        Message::unreadForAdmin()->where('user_id', $user->id)->update(['read_at' => now()]);

        return response()->json([
            'messages' => $this->thread($user, (int) $request->query('after'), fn (Message $m) => $m->sender_id !== $m->user_id),
        ]);
    }

    public function reply(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);

        return $this->post($request, $user);
    }

    public function unread()
    {
        return response()->json(['unread' => Message::unreadForAdmin()->count() + VisitorMessage::unreadForAdmin()->count()]);
    }

    private function post(Request $request, User $owner)
    {
        $data = $request->validate(['body' => 'required|string|max:2000']);
        Message::create(['user_id' => $owner->id, 'sender_id' => $request->user()->id, 'body' => $data['body']]);

        return response()->json(['ok' => true]);
    }

    /** New messages after the given id; on first load, the latest 100. */
    private function thread(User $owner, int $after, callable $mine)
    {
        return Message::where('user_id', $owner->id)->where('id', '>', $after)
            ->latest('id')->limit(100)->get()->reverse()->values()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'body' => $m->body,
                'mine' => $mine($m),
                'time' => $m->created_at->timezone('Asia/Dhaka')->format('d M, g:i A'),
            ]);
    }
}
