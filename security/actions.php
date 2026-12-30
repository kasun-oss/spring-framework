<?php
declare(strict_types=1);
namespace Sprig\Security;

// Method and schema are checked centrally. No rule = no dispatch.
const ACTIONS=[
    'login'=>['POST',['login'=>LOGIN,'password'=>PASSWORD,'otp'=>'/^[0-9]{6}$/D']],
    'home'=>['GET',[]], 'logout'=>['POST',[]],
    'audit'=>['GET',[]], 'alerts'=>['GET',[]],
    'upload'=>['POST',[]], 'download'=>['GET',['id'=>ID]],
    'revoke'=>['POST',['id'=>ID]],
];

function upload(Store $db,array $user): void {
    $f=$_FILES['image']??[];
    requireValid(array_keys($_FILES)===['image'] && ($f['error']??null)===UPLOAD_ERR_OK
        && is_uploaded_file($f['tmp_name']) && $f['size']>0 && $f['size']<=1048576);
    $path=$f['tmp_name'];
    $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
    $meta=@getimagesize($path);
    requireValid(in_array($mime,['image/png','image/jpeg'],true) && ($meta['mime']??null)===$mime
        && $meta[0]>0 && $meta[1]>0 && $meta[0]*$meta[1]<=12000000);
    requireValid($db->scalar('SELECT coalesce(sum(length(content)),0) FROM uploads')+4*ceil($f['size']/3)<=20971520,
        'Upload storage full');
    $db->run('INSERT INTO uploads(owner,mime,content) VALUES(?,?,?)',$user['uid'],$mime,base64_encode(file_get_contents($path)));
    $db->log($user['login'],'upload',$mime);
}

function dispatch(Store $db, string $raw, string $method, array $query, #[\SensitiveParameter] array $body): array {
    $action=$query['action']??'home';
    requireValid(is_string($action) && isset(ACTIONS[$action]));
    [$verb,$rules]=ACTIONS[$action];
    if ($method!==$verb) return [405];
    unset($query['action']);
    $session=sessionRow($db,$raw);
    if ($method==='POST') {
        if (!$session || !is_string($body['csrf']??null) || !hash_equals($session['csrf'],$body['csrf'])) return [403];
        unset($body['csrf']);
        requireValid(!$query && ($action==='upload' || !$_FILES));
        $input=fields($body,$rules);
    } else {
        $input=fields($query,$rules);
    }
    if (!$session || !$session['uid']) {
        if ($action==='login') {
            $id=authenticate($db,$input,$_SERVER['REMOTE_ADDR']);
            if (!$id) return [401,$session];
            $db->run('DELETE FROM sessions WHERE token=?',$session['token']);
            return [303,null,issueSession($db,$id)[0]];
        }
        if ($action!=='home') return [403];
        if (!$session) [$raw,$session]=issueSession($db,null);
        return [200,$session,$raw];
    }
    if (!allowed($session['role'],$action)) {
        $db->log($session['login'],'access denied',$action,true);
        return [403];
    }
    switch ($action) {
        case 'logout':
            $db->run('DELETE FROM sessions WHERE token=?',$session['token']);
            $db->log($session['login'],'signed out');
            return [303,null,''];
        case 'revoke':
            requireValid((bool)$db->find('users',['id'=>$input['id']]));
            $db->run('DELETE FROM sessions WHERE uid=?',$input['id']);
            $db->log($session['login'],'sessions revoked',$input['id'],true);
            return [303];
        case 'upload':
            upload($db,$session);
            return [303];
        case 'download':
            $file=$db->run('SELECT mime,content FROM uploads WHERE id=? AND owner=?',$input['id'],$session['uid'])->fetch();
            if (!$file) return [404];
            $db->log($session['login'],'download',$input['id']);
            return [200,$session,null,$file];
        case 'home':
        case 'audit':
        case 'alerts':
            return [200,$session];
        default: return [403];
    }
}
