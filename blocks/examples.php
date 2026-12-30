<?php
return ['fields'=>[], 'render'=>static function(array $v):string {
    $icons=[
        'M3 7l9-5 9 5-9 5zM3 12l9 5 9-5M3 17l9 5 9-5',
        'M8 7l-5 5 5 5M16 7l5 5-5 5M14 3l-4 18',
        'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2M7 12l3 3 7-7',
        'M9 4H5v16h4M15 4h4v16h-4M9 12h6M12 9v6',
        'M12 2l9 4v5q0 7-9 11-9-4-9-11V6zM8 12l3 3 5-6',
        'M5 10h14q2 0 2 2v7q0 2-2 2H5q-2 0-2-2v-7q0-2 2-2M7 10V7a5 5 0 0 1 10 0v3M12 14v3'
    ];
    $items=[
        ['studio','Static pages','See how reusable PHP blocks become a ready-to-serve HTML page.'],
        ['quote','Live calculator','Change the garden area and calculate a design fee on the server.'],
        ['validate','Input validation','Try different usernames and see which rules they pass.'],
        ['escape','Output escaping','Compare plain text with the HTML Sprig safely generates.'],
        ['roles','Role permissions','Check which actions an administrator or member can perform.'],
        ['workspace','Private workspace','Explore two-factor sign-in, personal files and activity logs.'],
    ];
    $out='<section id="examples"><div class="section-head"><h2>Interactive examples</h2><span>06 DEMOS</span></div><div class="grid">';
    foreach ($items as $i=>[$slug,$title,$description]) {
        $out.=<<<HTML
        <a class="card" href="./$slug/"><div class="top"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="{$icons[$i]}"/></svg><span>↗</span></div>
        <h3>$title</h3><p>$description</p></a>
        HTML;
    }
    return $out.'</div></section>';
}];
