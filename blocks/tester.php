<?php
return ['fields'=>array_fill_keys(['name','value','label','result','note'],'text'),
'render'=>static function(array $v):string {
    $state=$v['name']==='username' && $v['result']==='Invalid username'?'warn':'';
    $label=$v['name']==='text'?'Rendered text':'Validation result';
    $note=$v['name']==='text'?'<h3>HTML source</h3><pre>'.$v['note'].'</pre>':'<p>'.$v['note'].'</p>';
    return <<<HTML
    <form class="panel" action="./" method="get"><label for="sample">{$v['label']}</label>
    <div><input id="sample" name="{$v['name']}" value="{$v['value']}" maxlength="100" required><button>Run example</button></div>
    <output class="$state">$label <strong>{$v['result']}</strong></output>$note</form>
    HTML;
}];
