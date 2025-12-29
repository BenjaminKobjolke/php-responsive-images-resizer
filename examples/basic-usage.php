<?php

/**
 * Basic usage examples for ResponsiveImages\ImageResizer
 */

require_once __DIR__ . '/../vendor/autoload.php';

use ResponsiveImages\ImageResizer;
use ResponsiveImages\Config;

// Method 1: Using the static factory (recommended)
$resizer = ImageResizer::create([
    'source_path' => '/var/www/images',
    'cache_path' => '/var/www/cache/images',
    'quality' => 85,
]);

// Method 2: Using Config object directly
$config = new Config([
    'source_path' => '/var/www/images',
    'cache_path' => '/var/www/cache/images',
    'quality' => 90,
    'output_format' => IMAGETYPE_JPEG,
    'allow_upscaling' => false,
    'allowed_widths' => [320, 640, 1024, 1920],
]);
$resizer = new ImageResizer($config);

// Basic resize (width only, maintains aspect ratio)
$cachedPath = $resizer->resize('photos/landscape.jpg', 800);
echo "Resized image saved to: {$cachedPath}\n";

// Resize with specific height
$cachedPath = $resizer->resize('photos/portrait.jpg', 400, 400);
echo "Cropped image saved to: {$cachedPath}\n";

// Resize with custom quality
$cachedPath = $resizer->resize('photos/hero.jpg', 1920, null, 95);
echo "High quality image saved to: {$cachedPath}\n";

// Get cache key for URL generation
$cacheKey = $resizer->getCacheKey('photos/hero.jpg', 1920);
echo "Cache key: {$cacheKey}\n";

// Clear cache for a specific image
$cleared = $resizer->clearCache('photos/old-image.jpg');
echo "Cleared {$cleared} cached files\n";

// Clear all cached images
$totalCleared = $resizer->clearAllCache();
echo "Cleared {$totalCleared} total cached files\n";

// Example: Generate srcset URLs
$widths = [320, 640, 1024, 1920];
$srcset = [];
foreach ($widths as $w) {
    $srcset[] = "/resize.php?image=photos/hero.jpg&w={$w} {$w}w";
}
echo "srcset: " . implode(', ', $srcset) . "\n";
