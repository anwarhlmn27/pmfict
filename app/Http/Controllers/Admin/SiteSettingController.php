<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\PublicFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    /**
     * Memperbarui pengaturan web termasuk upload gambar flowmap Siklus PPEPP.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_email' => ['nullable', 'email', 'max:150'],
            'site_phone' => ['nullable', 'string', 'max:50'],
            'site_address' => ['nullable', 'string', 'max:255'],
            'site_maps_url' => ['nullable', 'url', 'max:255'],
            'site_visi' => ['nullable', 'string', 'max:2000'],
            'ppepp_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_ppepp_image' => ['nullable', 'boolean'],
        ]);

        foreach (['site_email', 'site_phone', 'site_address', 'site_maps_url', 'site_visi'] as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                SiteSetting::setValue($field, $validated[$field]);
            }
        }

        $currentPpeppPath = SiteSetting::getValue('ppepp_image_path');

        if ($request->boolean('remove_ppepp_image')) {
            PublicFileStorage::deleteIfStored($currentPpeppPath, 'storage/ppepp/');
            SiteSetting::setValue('ppepp_image_path', null);
        } elseif ($request->hasFile('ppepp_image')) {
            PublicFileStorage::deleteIfStored($currentPpeppPath, 'storage/ppepp/');

            $publicRelativePath = PublicFileStorage::storeReadable(
                $request->file('ppepp_image'),
                'ppepp',
                'siklus-ppepp-fict',
                'png'
            );

            SiteSetting::setValue('ppepp_image_path', $publicRelativePath);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Pengaturan web & gambar Siklus PPEPP berhasil disimpan.')
            ->with('active_tab', 'settings');
    }
}
