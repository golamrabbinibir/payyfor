<?php

namespace App\Http\Controllers;

use App\Mail\TestEmail;
use App\Support\Brand;
use App\Support\MailSamples;
use App\Support\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Owner only: logos, icons, the mail account and top bar messages. */
class SettingsController extends Controller
{
    public function index()
    {
        return view('admin.settings', ['kinds' => Brand::KINDS]);
    }

    public function store(Request $request, string $kind)
    {
        // No SVG: it can carry scripts.
        $rules = $kind === 'appicon'
            ? 'required|file|mimes:png|max:2048|dimensions:min_width=512,min_height=512,ratio=1'
            : 'required|file|mimes:png,jpg,jpeg,webp|max:2048|dimensions:min_width=16,min_height=16';
        $request->validate(['picture' => $rules], ['picture.dimensions' => 'That picture is the wrong size or shape.']);

        $file = $request->file('picture');
        $type = ['jpeg' => 'jpg'][$file->extension()] ?? $file->extension();
        $this->remove($kind);
        if (! is_dir(Brand::dir())) {
            mkdir(Brand::dir(), 0755, true);
        }
        $file->move(Brand::dir(), "$kind.$type");

        return back()->with('ok', Brand::KINDS[$kind][0] . ' saved.');
    }

    public function destroy(string $kind)
    {
        $this->remove($kind);

        return back()->with('ok', Brand::KINDS[$kind][0] . ' removed. The standard one is used again.');
    }

    private function remove(string $kind): void
    {
        while ($path = Brand::file($kind)) {
            unlink($path);
        }
    }

    public function mail(Request $request)
    {
        $data = $request->validate([
            'mail_from_name' => 'required|string|max:100',
            'mail_from_address' => 'required|email|max:190',
            'mail_reply_to' => 'nullable|email|max:190',
            'mail_host' => ['required', 'string', 'max:190', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'mail_port' => 'required|integer|between:1,65535',
            'mail_security' => 'required|in:tls,ssl',
            'mail_username' => 'required|string|max:190',
            'mail_password' => 'nullable|string|max:200',
        ]);

        // The password is stored encrypted and never shown again. An empty box keeps the saved one.
        $password = $request->input('mail_password');
        unset($data['mail_password']);
        foreach ($data as $key => $value) {
            Setting::put($key, $value === null ? null : (string) $value);
        }
        if (filled($password)) {
            Setting::put('mail_password', Crypt::encryptString($password));
        }

        return back()->with('ok', 'Email settings saved. Now press "Send test email to me".');
    }

    public function testMail(Request $request)
    {
        if (! Setting::get('mail_host')) {
            return back()->with('error', 'Save the email settings first.');
        }
        Setting::applyMail();

        try {
            Mail::to($request->user()->email)->send(new TestEmail);
        } catch (\Throwable $e) {
            return back()->with('error', 'The email could not be sent: ' . Str::limit($e->getMessage(), 220));
        }

        return back()->with('ok', 'Test email sent to ' . $request->user()->email . '.');
    }

    public function design()
    {
        $mails = collect(MailSamples::KINDS)->map(function (string $name, string $kind) {
            $mail = MailSamples::make($kind);
            $html = $mail->render();

            return ['name' => $name, 'subject' => $mail->envelope()->subject, 'html' => $html];
        });

        return view('admin.email-design', ['mails' => $mails]);
    }

    public function sendSample(Request $request, string $kind)
    {
        if (! Setting::get('mail_host')) {
            return back()->with('error', 'Save the email settings first.');
        }
        Setting::applyMail();

        try {
            Mail::to($request->user()->email)->send(MailSamples::make($kind));
        } catch (\Throwable $e) {
            return back()->with('error', 'The email could not be sent: ' . Str::limit($e->getMessage(), 220));
        }

        return back()->with('ok', 'Sample sent to ' . $request->user()->email . '.');
    }

    public function messages(Request $request)
    {
        $data = $request->validate(['messages' => 'array|max:5', 'messages.*' => 'nullable|string|max:90']);
        Setting::put('top_messages', json_encode(array_values(array_filter($data['messages'] ?? []))));

        return back()->with('ok', 'Messages saved.');
    }

    /** The phone app description, with the owner's icon when there is one. */
    public function manifest(string $kind)
    {
        $manifest = json_decode(file_get_contents(public_path("app-$kind.webmanifest")), true);
        if ($icon = Brand::url('appicon')) {
            [$width, $height] = getimagesize(Brand::file('appicon'));
            $manifest['icons'] = [['src' => $icon, 'sizes' => "{$width}x{$height}", 'type' => 'image/png', 'purpose' => 'any']];
        }

        return response()->json($manifest, 200, ['Content-Type' => 'application/manifest+json']);
    }
}
