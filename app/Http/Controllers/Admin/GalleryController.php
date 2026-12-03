<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Support\HtmlSanitizer;
use App\Support\PublicFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    /**
     * Menyimpan foto kegiatan baru ke tabel galleries.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge' => ['required', 'string', 'max:50'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_path' => ['nullable', 'string', 'max:255', 'required_without:image_file'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $imagePath = HtmlSanitizer::sanitizeUrl($validated['image_path'] ?? null, 'img/foto/Meet1.jpeg');

        if ($request->hasFile('image_file')) {
            $imagePath = PublicFileStorage::storeReadable($request->file('image_file'), 'galleries', $validated['title'], 'jpg');
        }

        Gallery::create([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'badge' => $validated['badge'],
            'image_path' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? (Gallery::max('sort_order') + 1)),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Foto galeri kegiatan berhasil ditambahkan.')
            ->with('active_tab', 'galeri');
    }

    /**
     * Memperbarui data foto kegiatan pada tabel galleries.
     */
    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge' => ['required', 'string', 'max:50'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $imagePath = ! empty($validated['image_path'])
            ? HtmlSanitizer::sanitizeUrl($validated['image_path'], $gallery->image_path ?: 'img/foto/Meet1.jpeg')
            : $gallery->image_path;

        if ($request->hasFile('image_file')) {
            PublicFileStorage::deleteIfStored($gallery->image_path, 'storage/galleries/');
            $imagePath = PublicFileStorage::storeReadable($request->file('image_file'), 'galleries', $validated['title'], 'jpg');
        }

        $gallery->update([
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'badge' => $validated['badge'],
            'image_path' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? $gallery->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Foto galeri kegiatan berhasil diperbarui.')
            ->with('active_tab', 'galeri');
    }

    /**
     * Menghapus foto kegiatan dari tabel galleries.
     */
    public function destroy(Gallery $gallery): RedirectResponse
    {
        PublicFileStorage::deleteIfStored($gallery->image_path, 'storage/galleries/');

        $gallery->delete();

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Foto galeri kegiatan berhasil dihapus.')
            ->with('active_tab', 'galeri');
    }
}
