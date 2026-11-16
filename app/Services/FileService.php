<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FileService
 * ───────────
 * خدمة عامة للتعامل مع رفع وتحميل وحذف الملفات في كافة أجزاء النظام.
 */
class FileService
{
    /**
     * رفع ملف إلى مسار ووحدة تخزين محددة
     *
     * @param UploadedFile $file الملف المرفوع
     * @param string $directory المسار الداخلي (مثل 'lab_reports/1')
     * @param string $disk القرص المستخدم (الافتراضي 'public')
     * @return array مصفوفة ببيانات الملف المرفوع
     */
    public function upload(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): array
    {
        $extension = $file->getClientOriginalExtension();
        $originalName = $file->getClientOriginalName();
        $safeName = Str::random(24) . ($extension ? '.' . $extension : '');

        $path = $file->storeAs($directory, $safeName, $disk);
        if (! is_string($path) || $path === '') {
            throw new \RuntimeException('Unable to store uploaded file.');
        }

        return [
            'file_path'       => $path,
            'file_name'       => $originalName,
            'file_type'       => $extension ?: ($file->guessExtension() ?? 'bin'),
            'mime_type'       => $file->getMimeType(),
            'file_size'       => $file->getSize(),
            'file_size_human' => $this->formatFileSize($file->getSize() ?: 0),
            'url'             => Storage::disk($disk)->url($path),
            'disk'            => $disk,
        ];
    }

    /**
     * تحميل ملف من وحدة التخزين
     *
     * @param string $filePath المسار المخزن للملف
     * @param string|null $downloadName الاسم المقترح عند التحميل
     * @param string $disk القرص المستخدم
     * @return StreamedResponse
     */
    public function download(string $filePath, ?string $downloadName = null, string $disk = 'local'): StreamedResponse
    {
        $targetDisk = Storage::disk($disk)->exists($filePath) ? $disk : (Storage::disk('public')->exists($filePath) ? 'public' : $disk);

        if (!Storage::disk($targetDisk)->exists($filePath)) {
            abort(404, 'الملف المطلوب غير موجود في وحدة التخزين.');
        }

        return Storage::disk($targetDisk)->download($filePath, $downloadName);
    }

    /**
     * حذف ملف من وحدة التخزين
     *
     * @param string|null $filePath
     * @param string $disk
     * @return bool
     */
    public function delete(?string $filePath, string $disk = 'local'): bool
    {
        if (! $filePath) {
            return false;
        }

        if (Storage::disk($disk)->exists($filePath)) {
            return Storage::disk($disk)->delete($filePath);
        }

        if (Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->delete($filePath);
        }

        return false;
    }

    /**
     * جلب الرابط العام للملف
     *
     * @param string|null $filePath
     * @param string $disk
     * @return string|null
     */
    public function url(?string $filePath, string $disk = 'public'): ?string
    {
        if (!$filePath) {
            return null;
        }

        return Storage::disk($disk)->url($filePath);
    }

    /**
     * تحويل الحجم بالبايت إلى صيغة مقروءة (KB, MB, GB)
     *
     * @param int $bytes
     * @param int $precision
     * @return string
     */
    public function formatFileSize(int $bytes, int $precision = 1): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min((int) $pow, count($units) - 1);
        $bytes /= (1024 ** $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
