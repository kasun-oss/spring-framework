<?php
return [
    'fields'=>['area'=>'text','total'=>'text'],
    'render'=>static fn(array $v): string => <<<HTML
    <form class="panel" action="./" method="get">
      <label for="area">Garden area in square metres</label>
      <div><input required id="area" type="number" min="1" max="500" name="area" value="{$v['area']}">
      <button>Calculate ↗</button></div>
      <output>Estimated fee <strong>{$v['total']}</strong></output>
    </form>
    HTML,
];
