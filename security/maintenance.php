<?php
declare(strict_types=1);
namespace Sprig\Security;
use RuntimeException;

function manifest(Store $db): string {
    $files=[];
    $base=dirname(__DIR__);
    foreach (['core','blocks','live','pages','assets','security','public','vendor','layout.php','sprig','composer.json','composer.lock'] as $part) {
        $path="$base/$part";
        if (is_link($path) || !file_exists($path)) throw new RuntimeException("Missing or linked: $part");
        $paths=is_dir($path)?new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path,\FilesystemIterator::SKIP_DOTS)):[$path];
        foreach ($paths as $file) {
            $file=(string)$file;
            if (!is_file($file)||is_link($file)) throw new RuntimeException('Unexpected filesystem entry');
            $files[substr($file,strlen($base)+1)]=hash_file('sha256',$file);
        }
    }
    ksort($files);
    return hash_hmac('sha256',json_encode($files,JSON_THROW_ON_ERROR),$db->key('manifest'));
}

function verifyFiles(Store $db): void {
    $path=$db->dir.'/baseline';
    if (!is_file($path) || !hash_equals(file_get_contents($path),manifest($db)))
        throw new RuntimeException('File integrity check failed');
}

function saveFile(string $file,string $bytes): void {
    $fp=fopen($file,'xb');
    if (!$fp || fwrite($fp,$bytes)!==strlen($bytes) || !fclose($fp)) throw new RuntimeException('Write failed');
}

function backup(Store $db): string {
    $tmp=$db->dir.'/'.bin2hex(random_bytes(12)).'.sqlite';
    $out=$db->dir.'/backup-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.enc';
    try {
        $db->run('VACUUM INTO ?',$tmp);
        if (filesize($tmp)>32*1024*1024) throw new RuntimeException('Backup exceeds 32 MiB. Use an external backup system.');
        $plain=file_get_contents($tmp);
        $cipher=seal($plain,$db->key('backup'));
        saveFile($out.'.part',$cipher);
        unset($cipher);
        if (!hash_equals($plain,unseal(file_get_contents($out.'.part'),$db->key('backup'))))
            throw new RuntimeException('Backup verification failed');
        rename($out.'.part',$out);
        return $out;
    } finally {
        if (file_exists($tmp)) unlink($tmp);
        if (file_exists($out.'.part')) unlink($out.'.part');
    }
}

// Recovery only into a fresh directory. Never overwrite a running database.
function restore(string $dir,string $archive,string $key): void {
    umask(0077);
    requireValid(!file_exists($dir) && str_starts_with($dir,'/') && is_dir(dirname($dir))
        && !str_starts_with(realpath(dirname($dir)).'/',dirname(__DIR__).'/'),'Use a new private path outside the project');
    requireValid(strlen($key)===32 && filesize($archive)<=33554500);
    $data=unseal(file_get_contents($archive),hash_hkdf('sha256',$key,32,'sprig-v1/backup'));
    mkdir($dir,0700);
    saveFile("$dir/master.key",$key);
    saveFile("$dir/app.sqlite",$data);
    $db=new Store($dir);
    requireValid($db->scalar('PRAGMA integrity_check')==='ok');
    $db->atomic(function()use($db){
        $db->verify();
        $db->run('DELETE FROM sessions');
        $db->log('CLI','backup restored','',true);
    });
}
