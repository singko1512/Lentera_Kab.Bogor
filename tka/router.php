<?php
/**
 * Dispatcher untuk melayani folder /tka ketika aplikasi dijalankan
 * melalui public/index.php (mis. php artisan serve atau DocumentRoot public/).
 */
(static function (): void {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $requestPath = parse_url($requestUri, PHP_URL_PATH);
    if (!is_string($requestPath)) {
        return;
    }

    if ($requestPath !== '/tka' && !str_starts_with($requestPath, '/tka/')) {
        return;
    }

    $tkaRoot = realpath(__DIR__);
    if ($tkaRoot === false) {
        return;
    }

    // Pastikan direktori root /tka memiliki trailing slash agar relative path aset bekerja
    if ($requestPath === '/tka') {
        $query = parse_url($requestUri, PHP_URL_QUERY);
        header('Location: /tka/' . ($query ? '?' . $query : ''), true, 302);
        exit;
    }

    $relPath = rawurldecode(substr($requestPath, 5)); // setelah '/tka/'
    if ($relPath === '' || str_ends_with($relPath, '/')) {
        $relPath .= 'index.php';
    }

    // Tolak path traversal & file/folder sensitif
    $normalizedRel = str_replace('\\', '/', $relPath);
    $segments = array_values(array_filter(explode('/', $normalizedRel), static fn ($s) => $s !== ''));
    foreach ($segments as $segment) {
        if ($segment === '..' || $segment === '.' || str_starts_with($segment, '.env') || $segment === '.htaccess') {
            http_response_code(403);
            exit('Forbidden');
        }
    }

    $firstSegment = strtolower($segments[0] ?? '');
    if (in_array($firstSegment, ['data', 'includes', 'node_modules', 'database.sql', 'package.json', 'package-lock.json', 'router.php'], true)) {
        http_response_code(403);
        exit('Forbidden');
    }

    $candidatePath = $tkaRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedRel);

    // Jika mengarah ke direktori (mis. /tka/admlog), arahkan ke trailing slash atau index.php
    if (is_dir($candidatePath)) {
        if (!str_ends_with($requestPath, '/')) {
            $query = parse_url($requestUri, PHP_URL_QUERY);
            header('Location: ' . $requestPath . '/' . ($query ? '?' . $query : ''), true, 302);
            exit;
        }
        $candidatePath .= DIRECTORY_SEPARATOR . 'index.php';
        $normalizedRel = rtrim($normalizedRel, '/') . '/index.php';
    }

    $targetFile = realpath($candidatePath);
    if ($targetFile === false || !is_file($targetFile) || !str_starts_with($targetFile, $tkaRoot . DIRECTORY_SEPARATOR)) {
        http_response_code(404);
        $notFoundFile = $tkaRoot . DIRECTORY_SEPARATOR . '404.php';
        if (is_file($notFoundFile)) {
            $_SERVER['SCRIPT_NAME'] = '/tka/404.php';
            chdir($tkaRoot);
            require $notFoundFile;
        } else {
            echo '404 Not Found';
        }
        exit;
    }

    $ext = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    // Terapkan aturan keamanan uploads/ sesuai tka/uploads/.htaccess
    if ($firstSegment === 'uploads' && preg_match('/^(pdf|php[0-9]*|phtml|pht|phar)$/i', $ext)) {
        http_response_code(403);
        exit('Forbidden');
    }

    if ($ext === 'php') {
        $_SERVER['SCRIPT_NAME'] = '/tka/' . ltrim($normalizedRel, '/');
        $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
        $_SERVER['SCRIPT_FILENAME'] = $targetFile;
        chdir(dirname($targetFile));
        require $targetFile;
        exit;
    }

    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    $contentType = $mimeTypes[$ext] ?? (function_exists('mime_content_type') ? (mime_content_type($targetFile) ?: 'application/octet-stream') : 'application/octet-stream');
    header('Content-Type: ' . $contentType);
    header('Content-Length: ' . filesize($targetFile));
    readfile($targetFile);
    exit;
})();
