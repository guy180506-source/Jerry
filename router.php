<?php
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (in_array($path, ['/admin', '/admin/'], true)) {
    require __DIR__ . '/admin.php';
    return true;
}

if (in_array($path, ['/admin/login', '/admin/login/'], true)) {
    require __DIR__ . '/admin.php';
    return true;
}

if (preg_match('#^/games/([A-Za-z0-9][A-Za-z0-9-]{0,119})/?$#', $path, $matches)) {
    $_GET['id'] = $matches[1];
    require __DIR__ . '/game.php';
    return true;
}

if ($path === '/api.php') {
    return false;
}

if (in_array($path, ['/styles.css', '/app.js', '/game-details.js'], true)) {
    return false;
}

if (strpos($path, '/assets/') === 0) {
    $assetRoot = realpath(__DIR__ . '/assets');
    $requestedFile = realpath(__DIR__ . $path);
    $insideAssets = $assetRoot !== false
        && $requestedFile !== false
        && stripos($requestedFile, $assetRoot . DIRECTORY_SEPARATOR) === 0;
    $allowedExtension = $requestedFile !== false
        && preg_match('/\.(?:jpe?g|png|webp|gif|svg|woff2?)$/i', $requestedFile);
    if ($insideAssets && $allowedExtension && is_file($requestedFile)) {
        return false;
    }
}

if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}

http_response_code(404);
require __DIR__ . '/404.php';
return true;
