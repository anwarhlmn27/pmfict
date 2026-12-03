<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Support\HtmlSanitizer;
use App\Support\PublicFileStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    /**
     * Menyimpan berita & agenda baru ke tabel news.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_badge' => ['required', 'string', 'max:50'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'published_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $thumbnailPath = HtmlSanitizer::sanitizeUrl($validated['thumbnail'] ?? null, 'img/foto/Meet1.jpeg');

        if ($request->hasFile('thumbnail_file')) {
            $thumbnailPath = PublicFileStorage::storeReadable($request->file('thumbnail_file'), 'news', $validated['title'], 'jpg');
        }

        $content = HtmlSanitizer::sanitizeHtml($validated['content']);
        $excerpt = ! empty($validated['excerpt']) ? strip_tags($validated['excerpt']) : Str::limit(strip_tags($content), 160);

        News::create([
            'user_id' => $request->user()?->id,
            'title' => $validated['title'],
            'slug' => News::uniqueSlug($validated['title']),
            'category_badge' => $validated['category_badge'],
            'excerpt' => $excerpt,
            'content' => $content,
            'thumbnail' => $thumbnailPath,
            'published_at' => $validated['published_at'] ?? now(),
            'is_published' => $request->boolean('is_published', true),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Berita & agenda berhasil ditambahkan.')
            ->with('active_tab', 'berita');
    }

    /**
     * Memperbarui data berita & agenda pada tabel news.
     */
    public function update(Request $request, News $news): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_badge' => ['required', 'string', 'max:50'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['required', 'string'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'published_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        $thumbnailPath = ! empty($validated['thumbnail'])
            ? HtmlSanitizer::sanitizeUrl($validated['thumbnail'], $news->thumbnail ?: 'img/foto/Meet1.jpeg')
            : $news->thumbnail;

        if ($request->hasFile('thumbnail_file')) {
            PublicFileStorage::deleteIfStored($news->thumbnail, 'storage/news/');
            $thumbnailPath = PublicFileStorage::storeReadable($request->file('thumbnail_file'), 'news', $validated['title'], 'jpg');
        }

        $content = HtmlSanitizer::sanitizeHtml($validated['content']);
        $excerpt = ! empty($validated['excerpt']) ? strip_tags($validated['excerpt']) : Str::limit(strip_tags($content), 160);

        $slug = $news->title !== $validated['title']
            ? News::uniqueSlug($validated['title'], $news->id)
            : $news->slug;

        $news->update([
            'title' => $validated['title'],
            'slug' => $slug,
            'category_badge' => $validated['category_badge'],
            'excerpt' => $excerpt,
            'content' => $content,
            'thumbnail' => $thumbnailPath,
            'published_at' => $validated['published_at'] ?? $news->published_at ?? now(),
            'is_published' => $request->boolean('is_published'),
        ]);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Berita & agenda berhasil diperbarui.')
            ->with('active_tab', 'berita');
    }

    /**
     * Menghapus berita & agenda dari tabel news.
     */
    public function destroy(News $news): RedirectResponse
    {
        PublicFileStorage::deleteIfStored($news->thumbnail, 'storage/news/');

        $news->delete();

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Berita & agenda berhasil dihapus.')
            ->with('active_tab', 'berita');
    }
}
