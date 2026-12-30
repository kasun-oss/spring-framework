<?php
declare(strict_types=1);
namespace Sprig\Security;

use PragmaRX\Google2FA\Google2FA;

function account(Store $db,string $login,string $role,#[\SensitiveParameter] string $password,bool $reset=false): string {
    fields(compact('login','password'),['login'=>LOGIN,'password'=>PASSWORD]);
    requireValid(isset(GRANTS[$role]));
    $secret=(new Google2FA)->generateSecretKey();
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $sealed=base64_encode(seal($secret,$db->key('totp:'.$login)));
    $db->atomic(function()use($db,$login,$role,$hash,$sealed,$reset){
        if ($reset) {
            requireValid((bool)$db->scalar('SELECT id FROM users WHERE login=?',$login));
            $db->run('DELETE FROM sessions WHERE uid=(SELECT id FROM users WHERE login=?)',$login);
            $db->run('UPDATE users SET password=?,secret=?,last_step=0 WHERE login=?',$hash,$sealed,$login);
        } else {
            $db->run('INSERT INTO users(login,role,password,secret) VALUES(?,?,?,?)',$login,$role,$hash,$sealed);
        }
        $db->log('CLI',$reset?'account reset':'account created',$login,true);
    });
    return $secret;
}

function authenticate(Store $db,#[\SensitiveParameter] array $input,string $ip): ?int {
    $login=$input['login'];
    $db->run('DELETE FROM failures WHERE stamp<?',time()-900);
    $attempts=$db->scalar('SELECT count(*) FROM failures WHERE login=?',$login);
    $network=$db->scalar('SELECT count(*) FROM failures WHERE ip=?',$ip);
    if ($attempts>=5 || $network>=30) return null;
    $user=$db->run('SELECT * FROM users WHERE login=?',$login)->fetch();
    // Use a real, non-account hash for the missing-user path.
    $hash=$user['password']??$db->scalar('SELECT password FROM users LIMIT 1');
    $valid=password_verify($input['password'],(string)$hash);
    if ($valid && $user) {
        $secret=unseal(base64_decode($user['secret'],true),$db->key('totp:'.$login));
        $step=(new Google2FA)->verifyKeyNewer($secret,$input['otp'],$user['last_step'],1);
        if (is_int($step) && $step>$user['last_step']) {
            $db->run('UPDATE users SET last_step=? WHERE id=?',$step,$user['id']);
            $db->run('DELETE FROM failures WHERE login=?',$login);
            $db->log($login,'signed in',$ip);
            return $user['id'];
        }
    }
    $db->run('INSERT INTO failures VALUES(?,?,?)',$ip,$login,time());
    $db->log($login,'login failed',$ip,$attempts===4 || $network===4 || $network===29);
    return null;
}

function sessionRow(Store $db,string $raw): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/D',$raw)) return null;
    $token=hash('sha256',$raw);
    $row=$db->run('SELECT s.*,u.login,u.role FROM sessions s LEFT JOIN users u ON s.uid=u.id WHERE token=? AND seen>? AND created>?',
        $token,time()-1800,time()-28800)->fetch();
    if (!$row) return null;
    $db->run('UPDATE sessions SET seen=? WHERE token=?',time(),$token);
    return $row;
}

function issueSession(Store $db,?int $uid): array {
    $raw=bin2hex(random_bytes(32));
    $db->run('DELETE FROM sessions WHERE seen<=? OR created<=?',time()-1800,time()-28800);
    $db->run('INSERT INTO sessions VALUES(?,?,?,?,?)',hash('sha256',$raw),$uid,bin2hex(random_bytes(32)),time(),time());
    return [$raw,sessionRow($db,$raw)];
}

function origin(array $server,string $configured): string {
    $tls=isset($server['HTTPS']) && in_array(strtolower($server['HTTPS']),['on','1'],true);
    $actual=($tls?'https':'http').'://'.strtolower($server['HTTP_HOST']??'');
    requireValid(preg_match('~^(?:https://[a-z0-9.-]+|http://(?:127\.0\.0\.1|localhost))(?::[0-9]{1,5})?$~D',$configured)===1
        && $actual===$configured && ($tls || in_array($server['REMOTE_ADDR'],['127.0.0.1','::1'],true)));
    if ($server['REQUEST_METHOD']==='POST') {
        requireValid(($server['HTTP_ORIGIN']??'')===$actual && ($server['HTTP_SEC_FETCH_SITE']??'same-origin')==='same-origin');
    }
    return $tls?'__Host-Sprig':'SprigLocal';
}
