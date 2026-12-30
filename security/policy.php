<?php
declare(strict_types=1);
namespace Sprig\Security;

use DomainException;

function requireValid(bool $ok, string $message='Invalid input'): void {
    if (!$ok) throw new DomainException($message);
}

// Only these columns may be read or filtered by Store::find().
const TABLES=[
    'users'=>['id','login','role'],
    'audit'=>['id','stamp','actor','event','detail','alert'],
    'uploads'=>['id','owner','mime'],
];

const GRANTS=[
    'admin'=>['home','upload','download','audit','alerts','revoke','logout'],
    'member'=>['home','upload','download','logout'],
];

function allowed(string $role,string $action): bool {
    return in_array($action,GRANTS[$role]??[],true);
}

function fields(array $input,array $rules): array {
    requireValid(!array_diff_key($input,$rules));
    foreach ($rules as $name=>$pattern) {
        $value=$input[$name]??null;
        requireValid(is_string($value) && strlen($value)<=4096 && preg_match($pattern,$value)===1);
    }
    return $input;
}

const LOGIN='/^[a-z][a-z0-9_-]{2,39}$/D';
const ID='/^[1-9][0-9]{0,17}$/D';
const PASSWORD='/^[^\x00\r\n]{14,72}$/D';
