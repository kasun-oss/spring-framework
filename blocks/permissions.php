<?php
return ['fields'=>['role'=>'text','action'=>'text','result'=>'text'],'render'=>static function(array $v):string {
    $select=static function(string $name,array $values)use($v):string {
        $html='<label>'.ucfirst($name).'<select name="'.$name.'">';
        foreach($values as $value){
            $selected=$v[$name]===$value?' selected':'';
            $html.='<option value="'.Sprig\escape($value).'"'.$selected.'>'.Sprig\escape(ucfirst($value)).'</option>';
        }
        return $html.'</select></label>';
    };
    $roles=$select('role',array_keys(Sprig\Security\GRANTS));
    $actions=$select('action',Sprig\Security\GRANTS['admin']);
    $state=$v['result']==='Denied'?'warn':'';
    return <<<HTML
    <form class="panel" action="./" method="get"><div class="controls">$roles$actions<button>Check access</button></div>
    <output class="$state">Role policy <strong>{$v['result']}</strong></output>
    <p>Record ownership is checked separately. Downloads are limited to your own files.</p></form>
    HTML;
}];
