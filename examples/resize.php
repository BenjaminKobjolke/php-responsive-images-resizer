<?php

/**
 * Example resize endpoint
 *
 * Usage: resize.php?image=photos/example.jpg&w=800&h=600
 *
 * Copy this file to your public directory and adjust the paths.
 * Consider adding authentication/rate limiting for production use.
 */

require_once __DIR__ . '/../vendor/autoload.php';

use ResponsiveImages\ImageResizer;
use ResponsiveImages\Exception\ImageNotFoundException;
use ResponsiveImages\Exception\InvalidConfigException;
use ResponsiveImages\Exception\ResizeException;

// Configuration - adjust paths for your setup
$resizer = ImageResizer::create([
    'source_path' => __DIR__ . '/images',
    'cache_path' => __DIR__ . '/cache',
    'quality' => 85,
    'output_format' => IMAGETYPE_WEBP,
    'allow_upscaling' => false,
    // Security: only allow specific widths to prevent cache flooding
    'allowed_widths' => [320, 640, 768, 1024, 1280, 1920],
]);

// Get parameters
$imagePath = $_GET['image'] ?? '';
$width = (int) ($_GET['w'] ?? 0);
$height = isset($_GET['h']) ? (int) $_GET['h'] : null;
$quality = isset($_GET['q']) ? (int) $_GET['q'] : null;

// Validate input
if (empty($imagePath)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing required parameter: image']);
    exit;
}

if ($width <= 0) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing or invalid parameter: w (width)']);
    exit;
}

// Validate file extension
$extension = strtolower(pathinfo($imagePath, PATHINFO_EXTENSION));
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
if (!in_array($extension, $allowedExtensions, true)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid file type']);
    exit;
}

// Serve the resized image
try {
    $resizer->serve($imagePath, $width, $height, $quality);
} catch (ImageNotFoundException $e) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Image not found']);
} catch (InvalidConfigException $e) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => $e->getMessage()]);
} catch (ResizeException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Failed to process image']);
    error_log('ImageResizer error: ' . $e->getMessage());
}
