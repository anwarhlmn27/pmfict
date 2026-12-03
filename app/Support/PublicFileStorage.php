<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicFileStorage
{
    /**
     * Daftar ekstensi yang aman untuk disimpan ke disk publik.
     *
     * @var array<int, string>
     */
    private const SAFE_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'webp',
    ];

    /**
     * Menyimpan file upload dengan nama slug yang mudah dibaca dan aman,
     * serta menyalin ke public/storage jika symlink belum aktif di Windows.
     */
    public static function storeReadable(UploadedFile $file, string $directory, string $baseName, string $fallbackExtension = 'bin'): string
    {
        $cleanDirectory = trim($directory, '/\\');
        $slug = Str::limit(Str::slug($baseName), 70, '');
        if ($slug === '') {
            $slug = 'file';
        }

        $extension = self::resolveSafeExtension($file, $fallbackExtension);
        $filename = $slug.'-'.now()->format('Ymd').'-'.Str::lower(Str::random(4)).'.'.$extension;

        $storedPath = $file->storeAs($cleanDirectory, $filename, 'public');
        $publicRelativePath = 'storage/'.$storedPath;

        $sourceFullPath = Storage::disk('public')->path($storedPath);
        $targetFullPath = public_path($publicRelativePath);

        if (is_file($sourceFullPath) && ! is_link(public_path('storage'))) {
            File::ensureDirectoryExists(dirname($targetFullPath));
            File::copy($sourceFullPath, $targetFullPath);
        }

        return $publicRelativePath;
    }

    /**
     * Menghapus berkas lama pada storage disk public dan folder public/storage.
     */
    public static function deleteIfStored(?string $publicRelativePath, string $expectedPrefix = 'storage/'): void
    {
        if (! $publicRelativePath || ! str_starts_with($publicRelativePath, $expectedPrefix)) {
            return;
        }

        $relativeDiskPath = substr($publicRelativePath, strlen('storage/'));
        Storage::disk('public')->delete($relativeDiskPath);

        $publicFile = public_path($publicRelativePath);
        if (! is_link(public_path('storage')) && is_file($publicFile)) {
            File::delete($publicFile);
        }
    }

    /**
     * Menentukan ekstensi file yang aman berdasarkan MIME dan whitelist ekstensi.
     */
    private static function resolveSafeExtension(UploadedFile $file, string $fallbackExtension): string
    {
        $clientExt = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $file->getClientOriginalExtension()) ?? '');
        $guessedExt = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $file->guessExtension()) ?? '');

        if (in_array($clientExt, self::SAFE_EXTENSIONS, true)) {
            return $clientExt;
        }

        if (in_array($guessedExt, self::SAFE_EXTENSIONS, true)) {
            return $guessedExt;
        }

        return strtolower(preg_replace('/[^a-z0-9]/i', '', $fallbackExtension) ?? 'bin') ?: 'bin';
    }
}
