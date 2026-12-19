<?php
$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$uriPath = str_replace('\\', '/', $uriPath);
$prefix = '/SmartNotes';

if ($uriPath !== $prefix && strpos($uriPath, $prefix . '/') !== 0) {
    http_response_code(404);
    exit;
}

$path = substr($uriPath, strlen($prefix)) ?: '/';
if (preg_match('~(?:^|/)\.[^/]*(?:/|$)|(?:^|/)[^/]*\.(?:sql|md)(?:/|$)|(?:^|/)uploads(?:/|$)|(?:^|/)dev-router\.php$~i', $path)
    || preg_match('~(?:^|/)\.\.(?:/|$)~', $path)) {
    http_response_code(404);
    exit;
}

$root = realpath(__DIR__);
$target = realpath($root . DIRECTORY_SEPARATOR . ltrim($path, '/'));
if (!$target || ($target !== $root && strpos($target, $root . DIRECTORY_SEPARATOR) !== 0)) {
    http_response_code(404);
    exit;
}

if (is_file($target) || (is_dir($target) && is_file($target . DIRECTORY_SEPARATOR . 'index.php'))) {
    return false;
}

http_response_code(404);
