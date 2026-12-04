<?php
declare(strict_types=1);

$requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$requested = is_string($requested) ? $requested : '/';
$staticExtensions = ['avif', 'css', 'eot', 'gif', 'ico', 'jpeg', 'jpg', 'js', 'map', 'mjs', 'pdf', 'png', 'svg', 'ttf', 'txt', 'webp', 'woff', 'woff2', 'xml'];
$isStaticRequest = in_array(strtolower(pathinfo($requested, PATHINFO_EXTENSION)), $staticExtensions, true);
$file = $isStaticRequest
    ? realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($requested, '/')))
    : false;
$publicRoot = realpath(__DIR__);
$storageRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'public');
$isStorageRequest = str_starts_with($requested, '/storage/');
$isPublicFile = $file !== false
    && $publicRoot !== false
    && str_starts_with($file, $publicRoot . DIRECTORY_SEPARATOR);
$isStorageFile = $isStorageRequest
    && $file !== false
    && $storageRoot !== false
    && str_starts_with($file, $storageRoot . DIRECTORY_SEPARATOR);

if (($isPublicFile || $isStorageFile) && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
