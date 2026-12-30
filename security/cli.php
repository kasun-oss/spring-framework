<?php
declare(strict_types=1);
namespace Sprig\Security;
require __DIR__.'/bootstrap.php';
require __DIR__.'/maintenance.php';
$cmd=$argv[2]??'';
$dir=(string)getenv('SPRIG_DATA');
if ($cmd==='restore') {
    restore($dir,$argv[3]??'',file_get_contents($argv[4]??''));
    echo "Restored and verified. All sessions cleared.\n";
    return;
}
$db=new Store($dir,$cmd==='init');
switch ($cmd) {
    case 'init':
        $db->atomic(fn()=>$db->log('CLI','initialized'));
        echo "Storage initialized. Securely save master.key separately.\n";
        break;
    case 'user':
    case 'reset':
        $login=$argv[3]??'';
        $role=$cmd==='reset'?'member':($argv[4]??'member');
        $tty=stream_isatty(STDIN);
        if ($tty) {
            fwrite(STDERR,"Password (14–72 bytes): ");
            exec('stty -echo',$ignore,$status);
            requireValid($status===0);
        }
        try { $password=rtrim((string)fgets(STDIN),"\r\n"); }
        finally { if ($tty) { exec('stty echo'); fwrite(STDERR,"\n"); } }
        $secret=account($db,$login,$role,$password,$cmd==='reset');
        echo "Private authenticator setup key for $login (TOTP, 6 digits, 30 seconds): $secret\n";
        break;
    case 'baseline':
        requireValid(($argv[3]??'')==='--trusted','Review the release first, then use baseline --trusted');
        $tag=manifest($db);
        $db->atomic(fn()=>$db->log('CLI','baseline approved',$tag,true));
        if (file_put_contents($db->dir.'/baseline',$tag,LOCK_EX)!==strlen($tag)) throw new RuntimeException('Cannot record baseline');
        echo "Trusted release recorded.\n";
        break;
    case 'check':
    case 'backup':
    case 'schedule':
        try {
            $db->atomic(fn()=>$db->verify());
            verifyFiles($db);
            requireValid($db->scalar('PRAGMA quick_check')==='ok','Database check failed');
            echo "Audit, file and database checks passed.\n";
            if ($cmd==='backup'||($cmd==='schedule' && !glob($db->dir.'/backup-'.gmdate('Ymd').'-*.enc'))) {
                echo 'Encrypted backup: '.backup($db)."\n";
                $db->atomic(fn()=>$db->log('CLI','backup verified'));
            }
        } catch (\Throwable $e) {
            $db->atomic(fn()=>$db->log('CLI','maintenance failed',$cmd,true));
            throw $e;
        }
        break;
    default: throw new \InvalidArgumentException('Choose init, user, reset, baseline, check, backup, schedule or restore');
}
