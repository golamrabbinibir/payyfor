{{-- One conversation. $url is where messages are read from and sent to. --}}
<div class="chatbox" data-url="{{ $url }}">
    <div class="chatlog" aria-live="polite"><p class="chatempty">No messages yet. Write the first one.</p></div>
    <form class="chatform">
        <input name="body" maxlength="2000" placeholder="Write a message" autocomplete="off" required>
        <button>Send</button>
    </form>
</div>
