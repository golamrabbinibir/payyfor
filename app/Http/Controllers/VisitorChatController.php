<?php

namespace App\Http\Controllers;

use App\Models\VisitorChat;
use App\Models\VisitorMessage;
use App\Support\Site;
use Illuminate\Http\Request;

/** Website live chat. A visitor only ever reaches the conversation remembered in their own session. */
class VisitorChatController extends Controller
{
    public function read(Request $request)
    {
        $chat = $this->own($request);

        return response()->json([
            'messages' => $chat ? $this->thread($chat, (int) $request->query('after'), false) : [],
        ]);
    }

    public function send(Request $request)
    {
        $chat = $this->own($request);
        $data = $request->validate(['body' => 'required|string|max:2000']);
        $new = ! $chat;
        if ($new) {
            // No name or email is asked for; the number tells the team's chats apart.
            $chat = VisitorChat::create(['name' => 'Visitor']);
            $chat->update(['name' => 'Visitor #' . $chat->id]);
            $request->session()->put('visitor_chat', $chat->id);
        }
        $chat->messages()->create(['body' => $data['body']]);
        if ($new) {
            $chat->messages()->create(['body' => Site::text('site_chat_reply'), 'from_team' => true]);
        }

        return response()->json(['ok' => true]);
    }

    /* Admin side, under the same Live chat permission as customer chats. */

    public function messages(Request $request, VisitorChat $chat)
    {
        $chat->messages()->where('from_team', false)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['messages' => $this->thread($chat, (int) $request->query('after'), true)]);
    }

    public function reply(Request $request, VisitorChat $chat)
    {
        $data = $request->validate(['body' => 'required|string|max:2000']);
        $chat->messages()->create(['body' => $data['body'], 'from_team' => true]);

        return response()->json(['ok' => true]);
    }

    public function destroy(VisitorChat $chat)
    {
        $chat->delete();

        return redirect()->route('admin.chat.index')->with('ok', 'Chat deleted.');
    }

    private function own(Request $request): ?VisitorChat
    {
        return ($id = $request->session()->get('visitor_chat')) ? VisitorChat::find($id) : null;
    }

    private function thread(VisitorChat $chat, int $after, bool $team)
    {
        return $chat->messages()->where('id', '>', $after)->latest('id')->limit(100)->get()->reverse()->values()
            ->map(fn (VisitorMessage $m) => [
                'id' => $m->id,
                'body' => $m->body,
                'mine' => $m->from_team === $team,
                'time' => $m->created_at->timezone('Asia/Dhaka')->format('d M, g:i A'),
            ]);
    }
}
