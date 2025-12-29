<?php

declare(strict_types=1);

namespace ResponsiveImages;

use ResponsiveImages\Exception\InvalidConfigException;

final class Config
{
    private string $sourcePath;
    private string $cachePath;
    private int $quality;
    private int $outputFormat;
    private bool $allowUpscaling;
    private array $allowedWidths;

    public function __construct(array $options)
    {
        if (empty($options['source_path'])) {
            throw new InvalidConfigException('source_path is required');
        }

        $this->sourcePath = rtrim($options['source_path'], '/\\');
        $this->cachePath = rtrim($options['cache_path'] ?? $this->sourcePath . '/cache', '/\\');
        $this->quality = $options['quality'] ?? 80;
        $this->outputFormat = $options['output_format'] ?? IMAGETYPE_WEBP;
        $this->allowUpscaling = $options['allow_upscaling'] ?? false;
        $this->allowedWidths = $options['allowed_widths'] ?? [];

        $this->validate();
    }

    private function validate(): void
    {
        if ($this->quality < 1 || $this->quality > 100) {
            throw new InvalidConfigException('quality must be between 1 and 100');
        }

        $validFormats = [IMAGETYPE_WEBP, IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
        if (!in_array($this->outputFormat, $validFormats, true)) {
            throw new InvalidConfigException('output_format must be a valid IMAGETYPE_* constant');
        }

        foreach ($this->allowedWidths as $width) {
            if (!is_int($width) || $width <= 0) {
                throw new InvalidConfigException('allowed_widths must contain positive integers');
            }
        }
    }

    public function getSourcePath(): string
    {
        return $this->sourcePath;
    }

    public function getCachePath(): string
    {
        return $this->cachePath;
    }

    public function getQuality(): int
    {
        return $this->quality;
    }

    public function getOutputFormat(): int
    {
        return $this->outputFormat;
    }

    public function allowsUpscaling(): bool
    {
        return $this->allowUpscaling;
    }

    public function getAllowedWidths(): array
    {
        return $this->allowedWidths;
    }

    public function isWidthAllowed(int $width): bool
    {
        if (empty($this->allowedWidths)) {
            return true;
        }

        return in_array($width, $this->allowedWidths, true);
    }
}
