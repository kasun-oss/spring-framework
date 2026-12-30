<?php
declare(strict_types=1);
namespace Sprig;

const ROOT = __DIR__ . '/..';
const CSP = "default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'";
const HEADERS = [
    'Content-Security-Policy' => CSP,
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'same-origin',
    'X-Frame-Options' => 'DENY',
    'Cross-Origin-Resource-Policy' => 'same-origin',
    'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
];

function escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function slug(string $name): string {
    if (!preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $name)) {
        throw new \InvalidArgumentException("Invalid name: $name");
    }
    return $name;
}

function files(string $dir): array {
    $out = [];
    foreach (glob(ROOT . "/$dir/*.php") as $file) {
        $out[slug(basename($file, '.php'))] = $file;
    }
    return $out;
}

// Each block declares its exact fields alongside its renderer.
function block(string $name, array $data, string $base = './'): string {
    $spec = require ROOT . '/blocks/' . slug($name) . '.php';
    $fields = $spec['fields'];
    if (array_diff(array_keys($data), array_keys($fields)) ||
        array_diff(array_keys($fields), array_keys($data))) {
        throw new \InvalidArgumentException("Fields do not match block $name");
    }
    foreach ($fields as $key => $type) {
        $value = $data[$key];
        if (!is_string($value) || !match ($type) {
            'text' => true,
            'path' => (bool)preg_match('~^/(?:[a-z][a-z0-9-]*/)?$~D', $value),
            default => false,
        }) {
            throw new \InvalidArgumentException("Invalid $name.$key");
        }
        if ($type === "path") $data[$key] = $base . substr($value, 1);
    }
    return $spec['render'](array_map(escape(...), $data));
}

function render(array $page, string $path = '/'): string {
    $base = $path === '/' ? './' : '../';
    if (!is_string($page['title'] ?? null) || !is_array($page['blocks'] ?? null)
        || !$page['blocks'] || !array_is_list($page['blocks'])) {
        throw new \InvalidArgumentException('Expected title and ordered blocks');
    }
    $title = escape($page['title']);
    $content = '';
    foreach ($page['blocks'] as $row) {
        if (!is_array($row) || array_keys($row) !== [0,1]) {
            throw new \InvalidArgumentException('Expected [block name, fields]');
        }
        $content .= block($row[0], $row[1], $base);
    }
    ob_start();
    try {
        require ROOT . '/layout.php';
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}
