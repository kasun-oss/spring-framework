<?php
declare(strict_types=1);
namespace Sprig;
ini_set('display_errors', '0');
require_once __DIR__ . '/site.php';
header_remove('X-Powered-By');
foreach (HEADERS as $key => $value) header("$key: $value");
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
set_exception_handler(static function (\Throwable $error): void {
    error_log((string)$error);
    http_response_code(500);
    echo 'Internal server error';
});
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Method not allowed');
}
$path = $sprigRoute ?? explode('?', $_SERVER['REQUEST_URI'], 2)[0];
$routes = require ROOT . '/public/routes.inc.php';
if (!isset($routes[$path])) {
    http_response_code(404);
    exit('Page not found');
}
$handler = require ROOT . '/live/' . slug($routes[$path]) . '.php';
try {
    $page = $handler($_GET);
} catch (\DomainException) {
    http_response_code(400);
    exit('Invalid input');
}
echo render($page, $path);
