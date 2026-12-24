<?php

namespace App\Http\Controllers;

use App\Support\Brand;
use Illuminate\Http\Request;

/** Owner only: logos and icons. */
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
