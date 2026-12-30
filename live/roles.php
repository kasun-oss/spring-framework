<?php
require_once __DIR__.'/../security/policy.php';
return static function(array $query):array {
    $role=$query['role']??'member';
    $action=$query['action']??'audit';
    if (array_diff_key($query,['role'=>1,'action'=>1]) || !is_string($role) || !is_string($action)
        || !isset(Sprig\Security\GRANTS[$role]) || !in_array($action,Sprig\Security\GRANTS['admin'],true)) {
        throw new DomainException();
    }
    return ['title'=>'Role permissions','blocks'=>[
        ['demo',['name'=>'roles']],
        ['permissions',['role'=>$role,'action'=>$action,
            'result'=>Sprig\Security\allowed($role,$action)?'Allowed':'Denied']],
    ]];
};
