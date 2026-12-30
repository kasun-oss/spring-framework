<?php
return static function (array $query): array {
    $value=$query['text']??'<strong>Fresh & green</strong>';
    if (array_diff_key($query,['text'=>1]) || !is_string($value) || strlen($value)>400 || !preg_match('//u',$value)) {
        throw new DomainException();
    }
    return ['title'=>'Output escaping','blocks'=>[
        ['demo',['name'=>'escape']],
        ['tester',['name'=>'text','value'=>$value,'label'=>'Sample text','result'=>$value,
            'note'=>Sprig\escape($value)]],
    ]];
};
