<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        return Inertia::render('Settings/Index', [
            'settings' => Setting::getAllCached(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:100'],
            'business_tagline' => ['nullable', 'string', 'max:100'],
            'business_phone' => ['nullable', 'string', 'max:30'],
            'business_address' => ['nullable', 'string', 'max:300'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['boolean'],
        ]);

        $current = Setting::getAllCached();
        $logoPath = $current['business_logo'];

        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('branding', 'public');
        }

        Setting::setMany([
            'business_name' => $validated['business_name'],
            'business_tagline' => $validated['business_tagline'] ?? '',
            'business_phone' => $validated['business_phone'] ?? '',
            'business_address' => $validated['business_address'] ?? '',
            'business_logo' => $logoPath,
        ]);

        activity('Pengaturan')
            ->causedBy($request->user())
            ->log('Memperbarui pengaturan dasar & logo usaha');

        return back()->with('success', 'Pengaturan dasar usaha berhasil diperbarui.');
    }
}
