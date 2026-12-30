<?php
use function Sprig\Security\fields;
require_once __DIR__.'/../security/policy.php';
return static function (array $query): array {
    $name=$query['username']??'fern_12';
    if (array_diff_key($query,['username'=>1]) || !is_string($name) || strlen($name)>100 || !preg_match('//u',$name)) {
        throw new DomainException();
    }
    try {
        fields(['username'=>$name],['username'=>Sprig\Security\LOGIN]);
        $result='Valid username';
    } catch (DomainException) {
        $result='Invalid username';
    }
    return ['title'=>'Input validation','blocks'=>[
        ['demo',['name'=>'validate']],
        ['tester',['name'=>'username','value'=>$name,'label'=>'Username','result'=>$result,
            'note'=>'Use 3–40 lowercase letters, numbers, hyphens or underscores. Start with a letter.']],
    ]];
};
