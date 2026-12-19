<?php

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class ImageUploadService
{
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public const MAX_SIZE_ARTICLE_BYTES = 8 * 1024 * 1024;  // 8MB
    public const MAX_SIZE_PRODUCT_BYTES = 5 * 1024 * 1024;  // 5MB
    public const MAX_DIMENSION = 4000;                     // 4000px max width or height

    /**
     * Target directory mapping relative to FCPATH.
     */
    private const DIRECTORIES = [
        'article'          => 'assets/images/wiki/',
        'product'          => 'assets/images/products/',
        'product_category' => 'assets/images/product_category/',
    ];

    /**
     * Validates and saves an uploaded image file securely.
     *
     * @param UploadedFile|null $file The uploaded file
     * @param string $context 'article', 'product', or 'product_category'
     * @return array{success: bool, error?: string, filename?: string, relative_path?: string, url?: string, width?: int, height?: int, size?: int}
     */
    public function handleUpload(?UploadedFile $file, string $context = 'article'): array
    {
        if (! isset(self::DIRECTORIES[$context])) {
            return ['success' => false, 'error' => 'Invalid upload context.'];
        }

        if (! $file || ! $this->isUploadedFileValid($file)) {
            $err = $file ? $file->getErrorString() : 'No image file was provided.';
            return ['success' => false, 'error' => 'Upload error: ' . $err];
        }

        // 1. Extension check
        $origName = $file->getClientName();
        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return [
                'success' => false,
                'error'   => "Unsupported image format (.{$ext}). Allowed: JPG, PNG, WEBP.",
            ];
        }

        // 2. Reject dangerous file extensions anywhere in original name
        $lowerName = strtolower($origName);
        if (preg_match('/\.(php|phtml|phar|cgi|pl|py|sh|bat|cmd|exe|js|html|htm|svg)\b/i', $lowerName)) {
            return [
                'success' => false,
                'error'   => 'Security violation: Suspicious file extension detected.',
            ];
        }

        // 3. File size check
        $maxSize = ($context === 'article') ? self::MAX_SIZE_ARTICLE_BYTES : self::MAX_SIZE_PRODUCT_BYTES;
        $fileSize = $file->getSize();
        if ($fileSize > $maxSize) {
            $mbLimit = number_format($maxSize / (1024 * 1024), 0);
            return [
                'success' => false,
                'error'   => "Image is too large. Maximum allowed size is {$mbLimit}MB.",
            ];
        }

        $tmpPath = $file->getTempName();
        if (! is_file($tmpPath)) {
            return ['success' => false, 'error' => 'Uploaded temporary file could not be read.'];
        }

        // 4. Server-side MIME validation using FileInfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (! in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            return [
                'success' => false,
                'error'   => 'Invalid image file. File content does not match an allowed image type.',
            ];
        }

        // 5. Binary integrity & dimension check via getimagesize()
        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return [
                'success' => false,
                'error'   => 'Invalid image data. The file appears to be corrupted or not a valid image.',
            ];
        }

        [$width, $height, $imageType] = $imageInfo;
        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            return [
                'success' => false,
                'error'   => 'Image dimensions exceed allowed limits (maximum 4000x4000 pixels).',
            ];
        }

        // 6. Ensure target directory exists and is writable
        $relDir = self::DIRECTORIES[$context];
        $targetDir = FCPATH . $relDir;
        if (! is_dir($targetDir)) {
            if (! mkdir($targetDir, 0755, true) && ! is_dir($targetDir)) {
                return ['success' => false, 'error' => 'Server error: Target image directory could not be created.'];
            }
        }

        // Create index.html or protect directory from script execution if missing
        $indexHtml = $targetDir . 'index.html';
        if (! file_exists($indexHtml)) {
            @file_put_contents($indexHtml, '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body>Directory access forbidden.</body></html>');
        }

        // 7. Generate safe stored filename (sanitized name + unique hash to prevent overwrite & path injection)
        $cleanBase = pathinfo($origName, PATHINFO_FILENAME);
        $cleanBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $cleanBase);
        $cleanBase = substr(trim($cleanBase, '_'), 0, 40) ?: 'img';
        $uniqueSuffix = bin2hex(random_bytes(6));
        $safeFileName = "{$cleanBase}_{$uniqueSuffix}.{$ext}";

        // Move uploaded file safely
        try {
            if (PHP_SAPI === 'cli' && ! is_uploaded_file($tmpPath)) {
                $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeFileName;
                if (! @copy($tmpPath, $destPath)) {
                    throw new \RuntimeException('Failed to copy test file to destination.');
                }
            } else {
                $file->move($targetDir, $safeFileName, true);
            }
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error'   => 'Failed to save uploaded image: ' . $e->getMessage(),
            ];
        }

        $publicUrl = base_url($relDir . rawurlencode($safeFileName));

        return [
            'success'       => true,
            'filename'      => $safeFileName,
            'relative_path' => $relDir . $safeFileName,
            'url'           => $publicUrl,
            'width'         => $width,
            'height'        => $height,
            'size'          => $fileSize,
        ];
    }

    /**
     * Safely replaces an existing image, checking if old file is referenced elsewhere.
     *
     * @param string $oldFilename The old image filename
     * @param string $context 'product' or 'product_category'
     * @param int $currentRecordId Current record ID being updated
     */
    public function safeCleanupOldImage(string $oldFilename, string $context, int $currentRecordId): void
    {
        $oldFilename = trim($oldFilename);
        if ($oldFilename === '' || in_array(strtolower($oldFilename), ['default.png', 'features.jpg', 'null', ''], true)) {
            return;
        }

        // Prevent path traversal
        if (str_contains($oldFilename, '..') || str_contains($oldFilename, '/') || str_contains($oldFilename, '\\')) {
            return;
        }

        // Strictly preserve all legacy site assets. Only clean up uniquely suffixed CMS uploads
        if (! preg_match('/_[a-f0-9]{12}\.[a-z0-9]+$/i', $oldFilename)) {
            return;
        }

        $db = \Config\Database::connect();

        if ($context === 'product') {
            // Check if any OTHER product uses this image
            $otherProducts = $db->table('products')
                ->where('image', $oldFilename)
                ->where('id !=', $currentRecordId)
                ->countAllResults();

            // Check if pro_image references it
            $proImgRefs = $db->table('pro_image')
                ->where('pro_img', $oldFilename)
                ->countAllResults();

            if ($otherProducts === 0 && $proImgRefs === 0) {
                $filePath = FCPATH . 'assets/images/products/' . $oldFilename;
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        } elseif ($context === 'product_category') {
            $otherCats = $db->table('product_categories')
                ->where('features_img', $oldFilename)
                ->where('id !=', $currentRecordId)
                ->countAllResults();

            if ($otherCats === 0) {
                $filePath = FCPATH . 'assets/images/product_category/' . $oldFilename;
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }
    }

    /**
     * Resolves a product's public image URL safely with fallbacks and rawurlencode.
     */
    public static function resolveProductImageUrl(?string $filename, ?string $productName = null): string
    {
        $filename = trim((string) $filename);
        if ($filename !== '' && strtolower($filename) !== 'null' && ! str_contains($filename, '..')) {
            $path = FCPATH . 'assets/images/products/' . $filename;
            if (is_file($path)) {
                return base_url('assets/images/products/' . rawurlencode($filename));
            }
        }

        if ($productName !== null && trim($productName) !== '') {
            $cleanName = trim($productName);
            foreach (['webp', 'png', 'jpg'] as $ext) {
                $cand = $cleanName . '.' . $ext;
                if (is_file(FCPATH . 'assets/images/products/' . $cand)) {
                    return base_url('assets/images/products/' . rawurlencode($cand));
                }
            }
        }

        return base_url('assets/images/products/default.png');
    }

    /**
     * Resolves a product category's public image URL safely.
     */
    public static function resolveCategoryImageUrl(?string $featuresImg, ?string $categoryName = null): string
    {
        $featuresImg = trim((string) $featuresImg);
        if ($featuresImg !== '' && strtolower($featuresImg) !== 'null' && ! str_contains($featuresImg, '..')) {
            $path = FCPATH . 'assets/images/product_category/' . $featuresImg;
            if (is_file($path)) {
                return base_url('assets/images/product_category/' . rawurlencode($featuresImg));
            }
        }

        return base_url('assets/images/product_category/features.jpg');
    }

    private function isUploadedFileValid(?UploadedFile $file): bool
    {
        if (! $file) {
            return false;
        }
        if ($file->isValid()) {
            return true;
        }

        return ((defined('ENVIRONMENT') && ENVIRONMENT === 'testing') || PHP_SAPI === 'cli')
            && $file->getError() === UPLOAD_ERR_OK
            && is_file($file->getTempName());
    }
}
