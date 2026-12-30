<?php
declare(strict_types=1);
namespace Sprig\Security;
use function Sprig\escape;

ini_set('display_errors','0');
ini_set('zend.exception_ignore_args','1');
header_remove('X-Powered-By');
header('Cache-Control: private, no-store');
header('Content-Type: text/html; charset=UTF-8');
set_exception_handler(static function(\Throwable $e){
    error_log('Sprig: '.get_class($e).' at '.basename($e->getFile()).' line '.$e->getLine());
    http_response_code(500);
    echo 'Service unavailable';
});
require_once __DIR__.'/../core/site.php';
foreach (\Sprig\HEADERS as $key=>$value) header("$key: $value");
$dir=getenv('SPRIG_DATA');
if (!$dir || !getenv('SPRIG_ORIGIN')) { http_response_code(404); exit; }
require __DIR__.'/bootstrap.php';
require __DIR__.'/actions.php';
try {
    $cookie=origin($_SERVER,getenv('SPRIG_ORIGIN'));
} catch (\DomainException) { http_response_code(403); exit('Origin rejected'); }
$db=new Store($dir);
try {
    $sessionCookie=$_COOKIE[$cookie]??'';
    requireValid(is_string($sessionCookie));
    $response=$db->atomic(fn()=>dispatch($db,$sessionCookie,$_SERVER['REQUEST_METHOD'],$_GET,$_POST));
} catch (\DomainException) { http_response_code(422); exit('Invalid submission'); }
$status=$response[0];
http_response_code($status);
if (isset($response[2])) setcookie($cookie,$response[2],['path'=>'/','httponly'=>true,'secure'=>$cookie==='__Host-Sprig',
    'samesite'=>'Strict','expires'=>$response[2]===''?1:0]);
if ($status===303) { header('Location: /app/',true,303); exit; }
if ($status===405) header('Allow: '.ACTIONS[$_GET['action']??'home'][0]);
if (!isset($response[1])) exit('Request rejected');
if (isset($response[3])) {
    header('Content-Disposition: attachment; filename="image.'.($response[3]['mime']==='image/png'?'png':'jpg').'"');
    header('Content-Type: application/octet-stream');
    exit(base64_decode($response[3]['content'],true));
}
$user=$response[1];
function form(string $action): void {
    global $user;
    echo '<form method="post" action="?action='.escape($action).'"'.($action==='upload'?' enctype="multipart/form-data"':'').'>';
    echo '<input type="hidden" name="csrf" value="'.escape($user['csrf']).'">';
}
require __DIR__.'/view.php';
