<?php
/**
 * MLI Soft - Refined PHP Router
 * Only intercepts missing media files to support persistent storage.
 * All other files (CSS, JS, PHP) are handled by the built-in server.
 */

$request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// 1. Fallback for persistent media files in assets/img/
$mediaBase = getenv('MLI_MEDIA_PATH');

if ($mediaBase && strpos($request, '/assets/img/') === 0) {
    // Normalize request path for file system comparison
    $normalizedRequest = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $request);
    $localFile = __DIR__ . $normalizedRequest;

    // ONLY intercept if the file DOES NOT exist in the app root
    if (!is_file($localFile)) {
        $persistentFile = $mediaBase . $normalizedRequest;

        if (is_file($persistentFile)) {
            $extension = strtolower(pathinfo($persistentFile, PATHINFO_EXTENSION));
            $mimes = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
                'svg'  => 'image/svg+xml',
                'ico'  => 'image/x-icon'
            ];
            
            $contentType = isset($mimes[$extension]) ? $mimes[$extension] : 'application/octet-stream';
            header("Content-Type: $contentType");
            readfile($persistentFile);
            return true;
        }
    }
}

// 2. Return false for everything else (let the built-in server handle files & PHP scripts)
return false;
