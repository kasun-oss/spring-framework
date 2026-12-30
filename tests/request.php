<?php
// CLI-only request harness, each invocation starts with fresh PHP state.
if (PHP_SAPI !== 'cli') exit;
$_SERVER['REQUEST_METHOD'] = $argv[1];
$_SERVER['REQUEST_URI'] = $argv[2];
parse_str(parse_url($argv[2], PHP_URL_QUERY) ?? '', $_GET);
http_response_code(200);
register_shutdown_function(static function () use ($argv) {
    if (http_response_code() !== (int)$argv[3]) {
        fwrite(STDERR, "Unexpected status for ".$argv[2].": ".http_response_code()."\n");
        exit(1);
    }
});
require __DIR__ . '/../core/preview.php';
