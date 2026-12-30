<?php
declare(strict_types=1);
namespace Sprig\Security;

use PDO, RuntimeException, DomainException;

function requireValid(bool $ok, string $message='Invalid input'): void {
    if (!$ok) throw new DomainException($message);
}

function seal(string $data, string $key): string {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return $nonce.sodium_crypto_secretbox($data, $nonce, $key);
}

function unseal(string $data, string $key): string {
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    requireValid(strlen($data) >= $n + SODIUM_CRYPTO_SECRETBOX_MACBYTES);
    $result = sodium_crypto_secretbox_open(substr($data,$n), substr($data,0,$n), $key);
    if ($result === false) throw new RuntimeException('Authentication failed');
    return $result;
}

final class Store {
    private PDO $db;
    private string $master;
    public readonly string $dir;

    public function __construct(string $dir, bool $init=false) {
        umask(0077);
        requireValid(str_starts_with($dir,'/') && !is_link($dir),'Set SPRIG_DATA to an absolute private path');
        if ($init && !is_dir($dir)) mkdir($dir,0700,true);
        $real = realpath($dir);
        requireValid($real !== false && !str_starts_with($real.'/',realpath(__DIR__.'/..').'/')
            && !(fileperms($real)&0077),'Use a private directory outside the project with mode 0700');
        if (PHP_SAPI!=='cli') {
            $web=realpath($_SERVER['DOCUMENT_ROOT']??'');
            requireValid($web!==false && !str_starts_with($real.'/',rtrim($web,'/').'/'),'Data must be outside the document root');
        }
        $this->dir=$real;
        $key="$real/master.key";
        $file="$real/app.sqlite";
        if ($init) {
            requireValid(!file_exists($file) && !file_exists($key),'Already initialized');
            $fp=fopen($key,'xb');
            if (!$fp || fwrite($fp,random_bytes(32))!==32) throw new RuntimeException('Key creation failed');
            fclose($fp);
        }
        requireValid(is_file($key) && !is_link($key) && !(fileperms($key)&0077)
            && ($init || is_file($file)) && !is_link($file),'Check private storage');
        $this->master=file_get_contents($key);
        requireValid(strlen($this->master)===32);
        $this->db=new PDO('sqlite:'.$file,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $this->db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
        if ($init) $this->db->exec(file_get_contents(__DIR__.'/schema.sql'));
        requireValid($this->scalar('PRAGMA user_version')===1,'Wrong schema');
    }

    public function key(string $purpose): string {
        return hash_hkdf('sha256',$this->master,32,'sprig-v1/'.$purpose);
    }

    // SQL templates must be application constants. Bind all values separately.
    public function run(string $sql, mixed ...$args): \PDOStatement {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function scalar(string $sql, mixed ...$args): mixed {
        return $this->run($sql,...$args)->fetchColumn();
    }

    public function find(string $table, array $where, int $limit=50): array {
        $columns=TABLES[$table]??[];
        requireValid($columns && !array_diff(array_keys($where),$columns) && $limit>0 && $limit<=100);
        $parts=[];
        foreach ($where as $k=>$v) {
            requireValid(is_scalar($v));
            $parts[]="$k = ?";
        }
        $filter=$parts?' WHERE '.implode(' AND ',$parts):'';
        return $this->run('SELECT '.implode(',',$columns)." FROM $table$filter ORDER BY id DESC LIMIT $limit",
            ...array_values($where))->fetchAll();
    }

    public function atomic(callable $fn): mixed {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $value=$fn();
            $this->db->exec('COMMIT');
            return $value;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    private function tag(array $row, string $prior): string {
        return hash_hmac('sha256',$prior.json_encode($row,JSON_THROW_ON_ERROR),$this->key('audit'));
    }

    // Always call inside atomic() so the action, tag and head commit together.
    public function log(string $actor,string $event,string $detail='',bool $alert=false): void {
        $last=$this->run('SELECT id,tag FROM audit ORDER BY id DESC LIMIT 1')->fetch();
        $head=$this->scalar('SELECT tag FROM head WHERE id=1');
        if ($head!==($last['tag']??'')) throw new RuntimeException('Audit continuity lost');
        $row=[($last['id']??0)+1,time(),$actor,$event,$detail,(int)$alert];
        $tag=$this->tag($row,$head);
        $this->run('INSERT INTO audit VALUES(?,?,?,?,?,?,?)',...array_merge($row,[$tag]));
        $this->run('UPDATE head SET tag=? WHERE id=1',$tag);
    }

    public function verify(): void {
        $prior='';
        foreach ($this->run('SELECT * FROM audit ORDER BY id') as $row) {
            $tag=array_pop($row);
            if (!hash_equals($this->tag(array_values($row),$prior),$tag)) throw new RuntimeException('Audit record changed');
            $prior=$tag;
        }
        if (!$prior || $prior!==$this->scalar('SELECT tag FROM head WHERE id=1')
            || $this->scalar("SELECT count(*) FROM sqlite_master WHERE type='trigger' AND name IN ('audit_update','audit_delete')")!==2)
            throw new RuntimeException('Audit chain incomplete');
    }
}
