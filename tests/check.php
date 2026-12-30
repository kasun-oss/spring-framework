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
foreach ($html + ['/quote/'=>render($quote([]), '/quote/')] as $path=>$page) {
    preg_match_all('~(?:href|action)="([^"]+)"~',$page,$links);
    foreach ($links[1] as $link) {
        $base = $path === '/' ? './' : '../';
        if ($link === './') $url = $path;
        else {
            check(str_starts_with($link,$base), "Relative path $link");
            $url = '/' . substr($link,strlen($base));
        }
        check($url === '/site.css' || isset($map['routes'][$url]), "Internal link $url");
    }
}