# Responsive Images Resizer

A framework-agnostic PHP library for responsive image resizing with automatic caching and WebP output.

## Features

- Automatic WebP conversion for optimal compression
- Intelligent caching with automatic invalidation when source changes
- Configurable quality and output formats (WebP, JPEG, PNG, GIF)
- Security features (directory traversal prevention, width whitelisting)
- Prevents upscaling by default
- Simple API for both programmatic and HTTP endpoint usage
- Zero framework dependencies

## Requirements

- PHP 8.1+
- GD extension
- gumlet/php-image-resize

## Installation

```bash
composer require responsive-images/resizer
```

## Quick Start

```php
use ResponsiveImages\ImageResizer;

$resizer = ImageResizer::create([
    'source_path' => '/path/to/images',
    'cache_path' => '/path/to/cache',
]);

// Get path to resized image
$path = $resizer->resize('photo.jpg', 800);

// Or serve directly with headers
$resizer->serve('photo.jpg', 800);
```

## Configuration Options

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `source_path` | string | **required** | Absolute path to source images directory |
| `cache_path` | string | `{source_path}/cache` | Absolute path to cache directory |
| `quality` | int | `80` | Output quality (1-100) |
| `output_format` | int | `IMAGETYPE_WEBP` | PHP image type constant |
| `allow_upscaling` | bool | `false` | Allow images to be scaled larger than original |
| `allowed_widths` | array | `[]` (all allowed) | Whitelist of allowed widths for security |

## API Reference

### ImageResizer

```php
// Static factory method
ImageResizer::create(array $options): ImageResizer

// Resize and get cached path
$resizer->resize(
    string $imagePath,
    int $width,
    ?int $height = null,
    ?int $quality = null
): string

// Resize and output directly
$resizer->serve(
    string $imagePath,
    int $width,
    ?int $height = null,
    ?int $quality = null
): void

// Get cache key for URL generation
$resizer->getCacheKey(
    string $imagePath,
    int $width,
    ?int $height = null,
    ?int $quality = null
): string

// Clear cache for specific image
$resizer->clearCache(string $imagePath): int

// Clear all cached images
$resizer->clearAllCache(): int
```

## HTTP Endpoint Example

See `examples/resize.php` for a complete endpoint implementation that you can copy and adapt:

```php
$resizer = ImageResizer::create([
    'source_path' => __DIR__ . '/images',
    'cache_path' => __DIR__ . '/cache',
    'allowed_widths' => [320, 640, 768, 1024, 1280, 1920],
]);

$resizer->serve($_GET['image'], (int) $_GET['w']);
```

## Security Considerations

- **Use `allowed_widths`**: Prevent cache flooding attacks by whitelisting specific widths
- **Directory traversal**: The library automatically prevents `..` and `\` in paths
- **Rate limiting**: Consider adding rate limiting for public endpoints
- **CDN**: Use a CDN in production to reduce server load

## Integration Examples

### Laravel

```php
// In a Service Provider
$this->app->singleton(ImageResizer::class, function () {
    return ImageResizer::create([
        'source_path' => storage_path('app/images'),
        'cache_path' => storage_path('app/cache/images'),
    ]);
});
```

### Symfony

```yaml
# config/services.yaml
services:
    ResponsiveImages\ImageResizer:
        factory: ['ResponsiveImages\ImageResizer', 'create']
        arguments:
            - source_path: '%kernel.project_dir%/public/images'
              cache_path: '%kernel.project_dir%/var/cache/images'
```

### HTML srcset

```php
$widths = [320, 640, 1024, 1920];
$srcset = array_map(
    fn($w) => "/resize?image=hero.jpg&w={$w} {$w}w",
    $widths
);
```

```html
<img
  src="/images/hero.jpg"
  srcset="<?= implode(', ', $srcset) ?>"
  sizes="(max-width: 768px) 100vw, 50vw"
  alt="Hero image"
>
```

## License

MIT License - see LICENSE file.
