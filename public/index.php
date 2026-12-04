<?php
declare(strict_types=1);

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? $requestPath : '/';

$usesLaravel = preg_match(
    '#^/(?:admin(?:/|$)|livewire-[^/]+(?:/|$)|preview/(?:page|post)(?:/|$)|donate(?:/pledge)?/?$)#',
    $requestPath,
) === 1;

if ($usesLaravel) {
    require dirname(__DIR__).'/bootstrap/handle-laravel-request.php';

    return;
}

require __DIR__.'/legacy-index.php';