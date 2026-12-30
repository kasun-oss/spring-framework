<?php
// Curated snippets only. Never print arbitrary project files or user-supplied PHP.
return ['fields'=>['name'=>'text'], 'render'=>static function(array $v):string {
    [$title,$copy,$file]=match($v['name']){
        'studio'=>['Static pages','Two reusable blocks make up the sample below. Sprig builds this entire page once and serves the resulting HTML without running PHP for each visitor.','pages/studio.php'],
        'quote'=>['Live calculator','Enter a garden area from 1 to 500 m². A PHP handler calculates the design fee at LKR 800 per square metre.','live/quote.php'],
        'validate'=>['Input validation','Try a username like fern_12 or 9Fern. The same field validator checks new workspace accounts. Use fictional values only.','live/validate.php'],
        'escape'=>['Output escaping','Try a short HTML fragment and compare the displayed text with its encoded source. Sample text goes into the URL, so leave out private information.','live/escape.php'],
        'roles'=>['Role permissions','Check a role against Sprig’s actual permission list. This preview does not change your permissions or execute the action.','security/policy.php'],
        'workspace'=>['Private workspace','See how protected sessions work. The public examples use sample data and never sign you in.','security/actions.php'],
    };
    $source=Sprig\escape(match($v['name']){
        'studio'=><<<'CODE'
['story', [
    'heading' => 'Fieldwork Studio',
    'body' => 'A landscape design studio in Colombo, Sri Lanka.'
]]
CODE,
        'quote'=><<<'CODE'
$area = $query['area'] ?? '25';
if (!is_string($area) || !preg_match('/^[1-9][0-9]{0,2}$/D', $area)
    || (int)$area > 500) {
    throw new DomainException();
}
$total = 'LKR ' . number_format(800 * (int)$area);
CODE,
        'validate'=><<<'CODE'
fields(['username' => $name], [
    'username' => Sprig\Security\LOGIN
]);
CODE,
        'escape'=><<<'CODE'
// Sprig escapes block fields before rendering.
$encoded = Sprig\escape($value);
CODE,
        'roles'=><<<'CODE'
function allowed(string $role, string $action): bool {
    return in_array($action, GRANTS[$role] ?? [], true);
}
CODE,
        'workspace'=><<<'CODE'
if (!allowed($session['role'], $action)) {
    $db->log($session['login'], 'access denied', $action, true);
    return [403];
}
CODE,
    });
    return <<<HTML
    <a class="back" href="../#examples">← All examples</a>
    <h1>$title</h1><p>$copy</p>
    <details><summary>View code · $file</summary><pre><code>$source</code></pre><a href="https://github.com/kasun-oss/spring-framework/blob/main/$file">Full source on GitHub ↗</a></details>
    HTML;
}];
