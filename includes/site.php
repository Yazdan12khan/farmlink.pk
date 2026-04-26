<?php
/**
 * Small helpers for building absolute site URLs in web requests.
 * Works when the app is hosted in a subdirectory (e.g. /farmlink.pk/).
 */
function fl_request_scheme(): string
{
    if (PHP_SAPI === 'cli') {
        return 'http';
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
    return $https ? 'https' : 'http';
}

/**
 * Public URL path to the app root, with a leading slash, no trailing slash.
 * Example: "/farmlink.pk" when hosted at http://localhost/farmlink.pk/
 *
 * This is derived from the filesystem path of /includes (relative to DOCUMENT_ROOT)
 * so it works for pages in /, /owner/, and /superadmin/ consistently.
 */
function fl_public_base_path(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    if (PHP_SAPI === 'cli') {
        $cached = '';
        return $cached;
    }

    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $appIncludes = realpath(__DIR__); // .../project/includes
    if ($docRoot === '' || $appIncludes === false) {
        $cached = '';
        return $cached;
    }

    $docRootReal = realpath($docRoot);
    if ($docRootReal === false) {
        $cached = '';
        return $cached;
    }

    $docRootReal = rtrim(str_replace('\\', '/', $docRootReal), '/');
    $appRoot = rtrim(str_replace('\\', '/', dirname($appIncludes)), '/');
    if (!str_starts_with($appRoot, $docRootReal)) {
        $cached = '';
        return $cached;
    }

    $rel = trim(substr($appRoot, strlen($docRootReal)), '/');
    if ($rel === '' || $rel === false) {
        $cached = '';
        return $cached;
    }
    $cached = '/' . str_replace(DIRECTORY_SEPARATOR, '/', $rel);
    return $cached;
}

function fl_site_url(string $path = ''): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = fl_public_base_path();
    $path = ltrim($path, '/');
    if ($path === '') {
        return fl_request_scheme() . '://' . $host . $base;
    }
    return fl_request_scheme() . '://' . $host . $base . '/' . $path;
}
