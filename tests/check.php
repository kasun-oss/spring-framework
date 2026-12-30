<?php
namespace Sprig;
function check(bool $pass, string $label): void {
    if (!$pass) throw new \RuntimeException($label);
    echo "OK $label\n";
}
function rejects(callable $test): bool {
    try { $test(); }
    catch (\InvalidArgumentException|\DomainException $e) { return true; }
    return false;
}
[$map,$html,$live] = plan();
check(isset($html['/']), 'Home renders');
check(plan() === [$map,$html,$live], 'Repeatable build plan');
check(escape('<"&\'>') === '&lt;&quot;&amp;&apos;&gt;', 'HTML escaping');
check(rejects(fn()=>slug('../a')), 'Invalid slug');
check(rejects(fn()=>block('story',['body'=>'x'])), 'Missing field');
check(rejects(fn()=>block('story',['heading'=>'a','body'=>'x','extra'=>'x'])), 'Extra field');
foreach (['//example.org/', 'javascript:void(0)', '/a"'] as $url) {
    check(rejects(fn()=>block('hero',['label'=>'','heading'=>'','body'=>'','link'=>$url,'action'=>''])), 'Unsafe URL rejected');
}
$quote = require 'live/quote.php';
check(str_contains(render($quote(['area'=>'50'])), '40,000'), 'Estimate');
foreach (['0','501','-1','1.5',[], '1x'] as $bad) {
    check(rejects(fn()=>$quote(['area'=>$bad])), 'Invalid area rejected');
}
$validate = require 'live/validate.php';
$roles = require 'live/roles.php';
$escape = require 'live/escape.php';
check(str_contains(render($validate(['username'=>'fern_12'])), 'Valid username'), 'Valid username');
check(str_contains(render($validate(['username'=>'9Fern'])), 'Invalid username'), 'Rejected username');
check(str_contains(render($escape(['text'=>'<b>&'])), '&lt;b&gt;&amp;'), 'Escaped preview');
check(!str_contains(render($escape(['text'=>'<b>&'])), '<b>&'), 'No raw markup');
check(rejects(fn()=>$escape(['text'=>[]])), 'Array rejected');
check(rejects(fn()=>$roles(['role'=>'unknown'])), 'Unknown role rejected');
foreach (Security\GRANTS as $role=>$grants) {
    foreach (Security\GRANTS['admin'] as $action) {
        $expected=in_array($action,$grants,true)?'Allowed':'Denied';
        check(str_contains(render($roles(compact('role','action'))),"<strong>$expected</strong>"), "$role / $action");
    }
}
foreach ($live as $path=>$name) {
    $handler=require "live/$name.php";
    $html[$path]=render($handler([]),$path);
    check(rejects(fn()=>$handler(['unexpected'=>'x'])), "Unknown input $path");
}
check(substr_count($html['/'],'class="card"')===6,'Six examples');
foreach ($html as $path=>$page) {
    preg_match_all('~(?:href|action|src)="([^"]+)"~',$page,$links);
    foreach ($links[1] as $link) {
        if (str_starts_with($link,'https://github.com/kasun-oss/spring-framework')) continue;
        [$target,$fragment]=array_pad(explode('#',$link,2),2,'');
        $base = $path === '/' ? './' : '../';
        if ($target === './' || $target==='') $url = $path;
        else {
            check(str_starts_with($target,$base), "Relative path $link");
            $url = '/' . substr($target,strlen($base));
        }
        check(in_array($url,['/app/','/site.css','/sprig.svg'],true) || isset($map['routes'][$url]), "Internal link $url");
        if ($fragment) check(str_contains($html[$url],'id="'.$fragment.'"'), "Anchor $link");
    }
}
