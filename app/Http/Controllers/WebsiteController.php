<?php

namespace App\Http\Controllers;

use App\Support\Setting;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Owner only: the words, contact details and client list of the public front page. */
class WebsiteController extends Controller
{
    public function index()
    {
        return view('admin.website', ['clients' => Site::clients()]);
    }

    public function save(Request $request)
    {
        $rules = [];
        foreach (Site::FIELDS as $key => [, , $max]) {
            $rules[$key] = "nullable|string|max:$max";
        }
        $rules['site_email'] = 'nullable|email|max:190';
        $rules['site_facebook'] = 'nullable|url:http,https|max:200';
        $rules['site_whatsapp'] = ['nullable', 'regex:/^\+?[0-9 \-]{8,20}$/'];
        $rules['site_telegram'] = ['nullable', 'regex:/^@?[A-Za-z0-9_]{4,40}$/'];
        $data = $request->validate($rules);
        foreach (array_keys(Site::FIELDS) as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        return back()->with('ok', 'Website saved.');
    }

    /** One name with or without a logo, or many logos at once (each named after its file). */
    public function addClients(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:80|required_without:logos',
            'url' => 'nullable|url:http,https|max:200',
            'logos' => 'array|max:30',
            // No SVG: it can carry scripts.
            'logos.*' => ['file', 'max:2048', fn ($field, $file, $fail) => self::pictureType($file) ?: $fail('Use a PNG, JPG, WebP, AVIF or GIF picture.')],
        ], ['name.required_without' => 'Type a name or choose a logo.']);

        $clients = Site::clients();
        $files = $request->file('logos', []);
        if (count($clients) + max(1, count($files)) > 100) {
            return back()->withErrors(['name' => 'The list holds 100 clients at most.']);
        }
        if (! is_dir(Site::logoDir())) {
            mkdir(Site::logoDir(), 0755, true);
        }
        $one = count($files) <= 1;
        foreach ($files ?: [null] as $file) {
            $stored = null;
            $name = $one ? ($data['name'] ?? null) : null;
            if ($file) {
                $name = $name ?: Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80, '');
                $stored = Str::lower(Str::random(16)) . '.' . self::pictureType($file);
                $file->move(Site::logoDir(), $stored);
            }
            $clients[] = ['id' => Str::lower(Str::random(10)), 'name' => $name, 'file' => $stored, 'url' => $one ? ($data['url'] ?? null) : null];
        }
        Site::saveClients($clients);

        return back()->with('ok', 'Added to the client list.');
    }

    /** The extension to save a logo under, judged by what is inside the file; null when it is not a picture we take. */
    private static function pictureType(UploadedFile $file): ?string
    {
        $type = ['jpeg' => 'jpg'][$file->extension()] ?? $file->extension();
        if (in_array($type, ['png', 'jpg', 'webp', 'gif', 'avif'], true)) {
            return $type;
        }
        // Older servers do not recognise AVIF, so look for its signature.
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 32);

        return substr($head, 4, 4) === 'ftyp' && preg_match('/avif|avis/', substr($head, 8)) ? 'avif' : null;
    }

    public function removeClient(string $id)
    {
        $clients = Site::clients();
        foreach ($clients as $i => $client) {
            if ($client['id'] === $id) {
                if ($client['file'] && is_file($path = Site::logoDir() . '/' . $client['file'])) {
                    unlink($path);
                }
                unset($clients[$i]);
            }
        }
        Site::saveClients($clients);

        return back()->with('ok', 'Removed from the client list.');
    }
}
