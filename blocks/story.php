<?php
return [
    'fields'=>['heading'=>'text','body'=>'text'],
    'render'=>static fn(array $v): string =>
        "<article class=\"panel\"><h2>{$v['heading']}</h2><p>{$v['body']}</p></article>",
];
