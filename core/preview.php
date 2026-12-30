<?php
namespace Sprig;
require_once __DIR__ . '/site.php';
$uri = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
if ($uri==='/app/') { require ROOT.'/security/web.php'; return; }
if ($uri==='/app/workspace.css' && in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)) {
    header('Content-Type: text/css');
    readfile(ROOT.'/public/app/workspace.css');
    return;
}
if (in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) {
    if ($uri === "/sprig.svg") { header("Content-Type: image/svg+xml"); readfile(ROOT."/public/sprig.svg"); return; }
    if ($uri === '/site.css') { header('Content-Type: text/css; charset=UTF-8'); readfile(ROOT . '/public/site.css'); return; }
    if (preg_match('~^/(?:[a-z][a-z0-9-]*/)?$~D', $uri)
        && is_file($file = ROOT . '/public' . $uri . 'index.html')) {
        foreach (HEADERS as $key => $value) header("$key: $value");
        header_remove('X-Powered-By');
        header('Content-Type: text/html; charset=UTF-8');
        readfile($file);
        return;
    }
}
require __DIR__ . '/request.php';
