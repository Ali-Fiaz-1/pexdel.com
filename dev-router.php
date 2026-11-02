<?php
// Local dev router for PHP's built-in server (mimics public_html/.htaccess).
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = $_SERVER['DOCUMENT_ROOT'] . $path;
if ($path !== '/' && is_file($file) && !preg_match('~(^/\.|\.php$)~', $path)) {
    return false; // serve static asset as-is
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
