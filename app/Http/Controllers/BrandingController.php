<?php

namespace App\Http\Controllers;

use App\Models\SiteBranding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BrandingController extends Controller
{
    public function show(Request $request): BinaryFileResponse
    {
        $response = response()->file(SiteBranding::forRequest($request)->logoFile(), [
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setAutoEtag();
        $response->isNotModified($request);

        return $response;
    }

    public function edit(Request $request): View
    {
        return view('admin.settings', ['branding' => SiteBranding::forRequest($request)]);
    }

    public function updateIdentity(Request $request): RedirectResponse
    {
        $settings = $request->validate([
            'display_name' => ['required', 'string', 'max:60'],
            'show_logo' => ['required', 'boolean'],
        ]);
        SiteBranding::forRequest($request)->update($settings);

        return back()->with('success', 'Nama dan tampilan aplikasi diperbarui.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024', 'dimensions:max_width=1600,max_height=1600'],
        ]);

        $path = $data['logo']->store('branding', 'local');

        if (! $path) {
            return back()->withErrors(['logo' => 'Logo gagal disimpan. Silakan coba lagi.']);
        }

        try {
            $old = $this->replace($path);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('success', 'Logo aplikasi diperbarui.');
    }

    public function reset(): RedirectResponse
    {
        $old = $this->replace(null);

        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('success', 'Logo bawaan dipulihkan.');
    }

    private function replace(?string $path): ?string
    {
        return DB::transaction(function () use ($path) {
            $branding = SiteBranding::query()->lockForUpdate()->findOrFail(SiteBranding::ID);
            $old = $branding->logo_path;
            $branding->update(['logo_path' => $path]);

            return $old;
        }, 3);
    }
}
