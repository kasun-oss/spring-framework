<?php
return [
    'fields'=>['label'=>'text','heading'=>'text','body'=>'text','link'=>'path','action'=>'text'],
    'render'=>static fn(array $v): string => <<<HTML
    <section class="hero">
      <div><small>{$v['label']}</small><h1>{$v['heading']}</h1>
      <p>{$v['body']}</p><a class="button" href="{$v['link']}">{$v['action']} ↗</a></div>
      <div class="print" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i><b>01 / Monsoon</b></div>
    </section>
    HTML,
];
