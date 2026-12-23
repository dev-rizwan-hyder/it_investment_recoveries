<?php

namespace App\Support;

class ThumbnailHelper
{
    /**
     * Convert a Base64 data URI image into a cached JPEG file under public/ and return its URL.
     */
    public static function toCachedUrl(string $dataUri, int $maxDim = 480, string $subDir = 'thumbs'): string
    {
        if (empty($dataUri) || !str_starts_with($dataUri, 'data:image/')) {
            return $dataUri;
        }

        $subDir = trim(str_replace('\\', '/', $subDir), '/');
        $thumbFile = sha1($dataUri) . "_{$maxDim}.jpg";
        $thumbDir = public_path($subDir);
        $thumbPath = $thumbDir . DIRECTORY_SEPARATOR . $thumbFile;

        if (is_file($thumbPath)) {
            return asset("{$subDir}/{$thumbFile}");
        }

        try {
            $parts = explode(',', $dataUri, 2);
            if (count($parts) < 2) {
                return $dataUri;
            }

            $rawData = base64_decode($parts[1]);
            if (!$rawData || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
                return $dataUri;
            }

            $img = @imagecreatefromstring($rawData);
            if (!$img) {
                return $dataUri;
            }

            $width = imagesx($img);
            $height = imagesy($img);

            if ($width > $maxDim || $height > $maxDim) {
                if ($width >= $height) {
                    $newWidth = $maxDim;
                    $newHeight = max(1, (int) round(($height / $width) * $maxDim));
                } else {
                    $newHeight = $maxDim;
                    $newWidth = max(1, (int) round(($width / $height) * $maxDim));
                }

                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($img);
                $img = $resized;
            }

            if (!is_dir($thumbDir)) {
                @mkdir($thumbDir, 0755, true);
            }

            if (is_dir($thumbDir) && @imagejpeg($img, $thumbPath, 75)) {
                imagedestroy($img);
                return asset("{$subDir}/{$thumbFile}");
            }

            imagedestroy($img);
        } catch (\Throwable $e) {
            // Fallback to original data URI
        }

        return $dataUri;
    }

    /**
     * Map an array or JSON string of photo paths/data URIs to cached thumbnail URLs.
     */
    public static function mapCachedUrls($photos, int $maxDim = 480, string $subDir = 'thumbs'): array
    {
        if (is_string($photos)) {
            $decoded = json_decode($photos, true);
            $photos = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($photos) || empty($photos)) {
            return [];
        }

        $result = [];
        foreach ($photos as $photo) {
            if (is_string($photo) && $photo !== '') {
                $result[] = self::toCachedUrl($photo, $maxDim, $subDir);
            }
        }

        return $result;
    }

    /**
     * Store an uploaded file directly on disk under public/{folder}, compressing/resizing large images to JPEG.
     */
    public static function storeUploadedPhoto(\Illuminate\Http\UploadedFile $photo, string $folder, string $prefix = '', int $maxDim = 1280): string
    {
        $folder = trim(str_replace('\\', '/', $folder), '/');
        $destinationPath = public_path($folder);
        if (!is_dir($destinationPath)) {
            @mkdir($destinationPath, 0755, true);
        }

        $safePrefix = $prefix !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '_', $prefix) . '_' : '';
        $mime = strtolower((string) ($photo->getMimeType() ?: $photo->getClientMimeType()));
        $isRasterImage = in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true);

        if ($isRasterImage && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            try {
                $rawData = @file_get_contents($photo->getRealPath());
                $img = $rawData ? @imagecreatefromstring($rawData) : false;
                if ($img) {
                    $width = imagesx($img);
                    $height = imagesy($img);

                    if ($width > $maxDim || $height > $maxDim) {
                        if ($width >= $height) {
                            $newWidth = $maxDim;
                            $newHeight = max(1, (int) round(($height / $width) * $maxDim));
                        } else {
                            $newHeight = $maxDim;
                            $newWidth = max(1, (int) round(($width / $height) * $maxDim));
                        }
                        $resized = imagecreatetruecolor($newWidth, $newHeight);
                        imagealphablending($resized, false);
                        imagesavealpha($resized, true);
                        imagecopyresampled($resized, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                        imagedestroy($img);
                        $img = $resized;
                    }

                    $filename = $safePrefix . uniqid('', true) . '.jpg';
                    if (@imagejpeg($img, $destinationPath . DIRECTORY_SEPARATOR . $filename, 78)) {
                        imagedestroy($img);
                        return $folder . '/' . $filename;
                    }
                    imagedestroy($img);
                }
            } catch (\Throwable $e) {
                // Fall back to moving original file
            }
        }

        $ext = strtolower((string) ($photo->getClientOriginalExtension() ?: 'bin'));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'csv', 'xlsx', 'xls', 'doc', 'docx', 'txt', 'zip', 'rar', '7z'];
        $safeExt = in_array($ext, $allowedExts, true) ? $ext : 'bin';
        $filename = $safePrefix . uniqid('', true) . '.' . $safeExt;
        $photo->move($destinationPath, $filename);
        return $folder . '/' . $filename;
    }

    /**
     * Return display metadata (type, icon, colors, label, filename, url) for any stored photo/file path or data URI.
     */
    public static function attachmentMeta(string $rawPath): array
    {
        $rawPath = trim($rawPath);
        $isDataUri = str_starts_with($rawPath, 'data:');

        if ($isDataUri || preg_match('/^https?:\/\//i', $rawPath) === 1) {
            $url = $rawPath;
        } elseif (str_starts_with($rawPath, '/')) {
            $url = $rawPath;
        } else {
            $url = asset($rawPath);
        }

        if ($isDataUri) {
            $mime = strtolower(substr($rawPath, 5, max(0, (int) strpos($rawPath, ';') - 5)));
            $isImage = str_starts_with($mime, 'image/');
            $isZip = str_contains($mime, 'zip');
            $isPdf = str_contains($mime, 'pdf');
            if ($isZip) {
                return ['url' => $url, 'isImage' => false, 'isZip' => true, 'isPdf' => false, 'icon' => 'fa-file-archive', 'color' => 'text-amber-500', 'bg' => 'bg-amber-50', 'label' => 'ZIP Archive', 'filename' => 'archive.zip'];
            }
            if ($isPdf) {
                return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => true, 'icon' => 'fa-file-pdf', 'color' => 'text-red-500', 'bg' => 'bg-red-50', 'label' => 'PDF', 'filename' => 'document.pdf'];
            }
            if ($isImage) {
                return ['url' => $url, 'isImage' => true, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-image', 'color' => 'text-emerald-500', 'bg' => 'bg-slate-50', 'label' => 'Image', 'filename' => 'image.jpg'];
            }
            if (str_contains($mime, 'csv') || str_contains($mime, 'excel') || str_contains($mime, 'spreadsheet')) {
                return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-excel', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50', 'label' => 'Spreadsheet', 'filename' => 'document.xlsx'];
            }
            if (str_contains($mime, 'word') || str_contains($mime, 'document')) {
                return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-word', 'color' => 'text-blue-600', 'bg' => 'bg-blue-50', 'label' => 'Word', 'filename' => 'document.docx'];
            }
            return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-alt', 'color' => 'text-indigo-500', 'bg' => 'bg-indigo-50', 'label' => 'Attachment', 'filename' => 'attachment'];
        }

        $clean = strtok($rawPath, '?#') ?: $rawPath;
        $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        $filename = basename($clean) ?: 'attachment';

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'ico', 'heic', 'avif'], true)) {
            return ['url' => $url, 'isImage' => true, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-image', 'color' => 'text-emerald-500', 'bg' => 'bg-slate-50', 'label' => 'Image', 'filename' => $filename];
        }
        if ($ext === 'zip') {
            return ['url' => $url, 'isImage' => false, 'isZip' => true, 'isPdf' => false, 'icon' => 'fa-file-archive', 'color' => 'text-amber-500', 'bg' => 'bg-amber-50', 'label' => 'ZIP Archive', 'filename' => $filename];
        }
        if (in_array($ext, ['rar', '7z', 'tar', 'gz'], true)) {
            return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-archive', 'color' => 'text-amber-500', 'bg' => 'bg-amber-50', 'label' => strtoupper($ext), 'filename' => $filename];
        }
        if ($ext === 'pdf') {
            return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => true, 'icon' => 'fa-file-pdf', 'color' => 'text-red-500', 'bg' => 'bg-red-50', 'label' => 'PDF', 'filename' => $filename];
        }
        if (in_array($ext, ['doc', 'docx'], true)) {
            return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-word', 'color' => 'text-blue-600', 'bg' => 'bg-blue-50', 'label' => 'Word', 'filename' => $filename];
        }
        if (in_array($ext, ['xls', 'xlsx', 'csv'], true)) {
            return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-excel', 'color' => 'text-emerald-600', 'bg' => 'bg-emerald-50', 'label' => strtoupper($ext), 'filename' => $filename];
        }
        return ['url' => $url, 'isImage' => false, 'isZip' => false, 'isPdf' => false, 'icon' => 'fa-file-alt', 'color' => 'text-slate-500', 'bg' => 'bg-slate-50', 'label' => $ext ? strtoupper($ext) : 'File', 'filename' => $filename];
    }
}
