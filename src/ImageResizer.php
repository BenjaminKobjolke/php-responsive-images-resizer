<?php

declare(strict_types=1);

namespace ResponsiveImages;

use Gumlet\ImageResize;
use ResponsiveImages\Exception\ImageNotFoundException;
use ResponsiveImages\Exception\InvalidConfigException;
use ResponsiveImages\Exception\ResizeException;

class ImageResizer
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
        $this->ensureCacheDirectory();
    }

    /**
     * Create an instance from an array of options.
     */
    public static function create(array $options): self
    {
        return new self(new Config($options));
    }

    /**
     * Resize an image and return the cached file path.
     *
     * @param string $imagePath Path relative to source directory
     * @param int $width Target width
     * @param int|null $height Target height (maintains aspect ratio if null)
     * @param int|null $quality Output quality (uses config default if null)
     * @return string Path to the cached resized image
     * @throws ImageNotFoundException If the source image doesn't exist
     * @throws InvalidConfigException If the width is not allowed
     * @throws ResizeException If resizing fails
     */
    public function resize(string $imagePath, int $width, ?int $height = null, ?int $quality = null): string
    {
        $this->validateWidth($width);

        $sourcePath = $this->resolveSourcePath($imagePath);
        $cachedPath = $this->getCachedPath($imagePath, $width, $height, $quality);

        if ($this->isCacheValid($cachedPath, $sourcePath)) {
            return $cachedPath;
        }

        return $this->generateResizedImage($sourcePath, $cachedPath, $width, $height, $quality);
    }

    /**
     * Resize and output an image directly to the browser.
     *
     * @param string $imagePath Path relative to source directory
     * @param int $width Target width
     * @param int|null $height Target height
     * @param int|null $quality Output quality
     */
    public function serve(string $imagePath, int $width, ?int $height = null, ?int $quality = null): void
    {
        $cachedPath = $this->resize($imagePath, $width, $height, $quality);

        $this->outputHeaders($cachedPath);
        readfile($cachedPath);
    }

    /**
     * Get the cache key for an image configuration.
     */
    public function getCacheKey(string $imagePath, int $width, ?int $height = null, ?int $quality = null): string
    {
        $quality = $quality ?? $this->config->getQuality();
        return md5($imagePath . '_' . $width . '_' . ($height ?? 'auto') . '_' . $quality);
    }

    /**
     * Clear cached versions of a specific image.
     *
     * @param string $imagePath Path relative to source directory
     * @return int Number of cache files deleted
     */
    public function clearCache(string $imagePath): int
    {
        $baseKey = md5($imagePath . '_');
        $pattern = $this->config->getCachePath() . '/*';
        $files = glob($pattern);
        $count = 0;

        foreach ($files as $file) {
            $filename = basename($file);
            if (strpos($filename, substr($baseKey, 0, 8)) === 0) {
                if (unlink($file)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Clear all cached images.
     *
     * @return int Number of cache files deleted
     */
    public function clearAllCache(): int
    {
        $files = glob($this->config->getCachePath() . '/*');
        $count = 0;

        foreach ($files as $file) {
            if (is_file($file) && unlink($file)) {
                $count++;
            }
        }

        return $count;
    }

    private function resolveSourcePath(string $imagePath): string
    {
        $imagePath = ltrim($imagePath, '/\\');

        if (strpos($imagePath, '..') !== false || strpos($imagePath, '\\') !== false) {
            throw new InvalidConfigException('Invalid image path: directory traversal not allowed');
        }

        $fullPath = $this->config->getSourcePath() . '/' . $imagePath;

        if (!file_exists($fullPath)) {
            throw new ImageNotFoundException("Image not found: {$imagePath}");
        }

        return $fullPath;
    }

    private function getCachedPath(string $imagePath, int $width, ?int $height, ?int $quality): string
    {
        $cacheKey = $this->getCacheKey($imagePath, $width, $height, $quality);
        $extension = $this->getExtensionForFormat($this->config->getOutputFormat());

        return $this->config->getCachePath() . '/' . $cacheKey . '.' . $extension;
    }

    private function isCacheValid(string $cachedPath, string $sourcePath): bool
    {
        return file_exists($cachedPath) && filemtime($cachedPath) >= filemtime($sourcePath);
    }

    private function generateResizedImage(
        string $sourcePath,
        string $cachedPath,
        int $width,
        ?int $height,
        ?int $quality
    ): string {
        try {
            $image = new ImageResize($sourcePath);

            $originalWidth = $image->getSourceWidth();
            $originalHeight = $image->getSourceHeight();

            if (!$this->config->allowsUpscaling()) {
                $wouldUpscaleWidth = $width >= $originalWidth;
                $wouldUpscaleHeight = $height !== null && $height >= $originalHeight;

                if ($wouldUpscaleWidth && $wouldUpscaleHeight) {
                    // Don't resize, just convert format
                } elseif (!$wouldUpscaleWidth) {
                    if ($height !== null && !$wouldUpscaleHeight) {
                        $image->resize($width, $height);
                    } else {
                        $image->resizeToWidth($width);
                    }
                }
            } else {
                if ($height !== null) {
                    $image->resize($width, $height);
                } else {
                    $image->resizeToWidth($width);
                }
            }

            $outputQuality = $quality ?? $this->config->getQuality();
            $image->save($cachedPath, $this->config->getOutputFormat(), $outputQuality);

            return $cachedPath;
        } catch (ImageNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new ResizeException('Failed to resize image: ' . $e->getMessage(), 0, $e);
        }
    }

    private function validateWidth(int $width): void
    {
        if ($width <= 0) {
            throw new InvalidConfigException('Width must be a positive integer');
        }

        if (!$this->config->isWidthAllowed($width)) {
            throw new InvalidConfigException("Width {$width} is not in the allowed widths list");
        }
    }

    private function ensureCacheDirectory(): void
    {
        $cachePath = $this->config->getCachePath();

        if (!is_dir($cachePath)) {
            if (!mkdir($cachePath, 0755, true)) {
                throw new InvalidConfigException("Cannot create cache directory: {$cachePath}");
            }
        }
    }

    private function outputHeaders(string $cachedPath): void
    {
        $mimeTypes = [
            IMAGETYPE_WEBP => 'image/webp',
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_GIF => 'image/gif',
        ];

        $format = $this->config->getOutputFormat();
        $mimeType = $mimeTypes[$format] ?? 'image/webp';

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($cachedPath));
        header('Cache-Control: public, max-age=31536000, immutable');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($cachedPath)) . ' GMT');
    }

    private function getExtensionForFormat(int $format): string
    {
        return match ($format) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            default => 'webp',
        };
    }
}
