<?php
return [
    'fields'=>['heading'=>'text','body'=>'text'],
    'render'=>static fn(array $v): string =>
        "<article><h1>{$v['heading']}</h1><p>{$v['body']}</p></article>",
];
