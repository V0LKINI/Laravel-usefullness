<?php

namespace App\Helpers;

class FileHelper
{
    /**
     * Проверить, является ли файл видео
     */
    public static function isFileVideo(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        $videoMimeTypes = [
            'video/mp4',
            'video/x-msvideo',
            'video/x-flv',
            'video/x-matroska',
            'video/ogg',
            'video/webm',
            'video/quicktime',
            'video/x-ms-wmv',
        ];

        return in_array($mimeType, $videoMimeTypes);
    }

    /**
     * Проверить, является ли файл изображением
     */
    public static function isFileImage(string $filePath): bool
    {
        if (!file_exists($filePath)) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        $imageMimeTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/bmp',
            'image/tiff',
            'image/svg+xml',
        ];

        return in_array($mimeType, $imageMimeTypes);
    }
}
