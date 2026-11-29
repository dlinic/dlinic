<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileUploadService
{
    /**
     * Upload the given file to the specified disk and folder.
     *
     * @param UploadedFile $file
     * @param string $folder
     * @param string $disk
     * @return string path to stored file
     */
    public function upload(UploadedFile $file, string $folder = 'uploads', string $disk = 'public'): string
    {
        $path = 'dlinic/' . trim($folder, '/');
        $stored = $file->store($path, $disk);

        if (! is_string($stored) || $stored === '') {
            throw new \RuntimeException('Failed to store uploaded file.');
        }

        return $stored;
    }

    /**
     * Upload a sensitive file to the private local disk.
     *
     * @param UploadedFile $file
     * @param string $folder
     * @return string path to stored private file
     */
    public function uploadPrivate(UploadedFile $file, string $folder): string
    {
        return $this->upload($file, $folder, 'local');
    }

    /**
     * Delete a file from storage.
     *
     * @param string|null $path
     * @param string $disk
     * @return bool
     */
    public function delete(?string $path, string $disk = 'public'): bool
    {
        if (! $this->isSafeRelativePath($path)) {
            return false;
        }

        return Storage::disk($disk)->delete($path);
    }

    /**
     * Delete a sensitive file from private storage, cleaning up any legacy public copy.
     *
     * @param string|null $path
     * @return bool
     */
    public function deletePrivate(?string $path): bool
    {
        if (! $this->isSafeRelativePath($path)) {
            return false;
        }

        $deleted = false;
        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path) && Storage::disk($disk)->delete($path)) {
                $deleted = true;
            }
        }

        return $deleted;
    }

    /**
     * Verify that a stored relative path cannot traverse directories or reference external URLs.
     */
    public function isSafeRelativePath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, "\0")
            || str_contains($path, '..')
            || str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')) {
            return false;
        }

        return true;
    }

}
