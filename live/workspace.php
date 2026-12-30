<?php
return static function (array $query):array {
    if ($query) throw new DomainException();
    $dir=getenv('SPRIG_DATA');
    $ready=$dir && getenv('SPRIG_ORIGIN') && is_file(__DIR__.'/../vendor/autoload.php')
        && is_file($dir.'/app.sqlite') && is_file($dir.'/master.key');
    return ['title'=>'Private workspace','blocks'=>[
        ['demo',['name'=>'workspace']],
        ['workspace',['ready'=>$ready?'yes':'no']],
    ]];
};
