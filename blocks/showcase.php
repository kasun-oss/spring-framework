<?php
return ['fields'=>['intro'=>'text'], 'render'=>static fn(array $v): string => <<<HTML
<section class="hero">
<div>
<div class="eyebrow"><i></i> SPRIG v0.2.0 <span>/</span> PHP 8.2+</div>
<h1>Framework<br><em>showcase</em></h1>
<p>{$v['intro']}</p>
<div class="buttons"><a class="button" href="#examples">Explore examples <span>↓</span></a>
<a class="button light" href="./guide/">Quick start <span>→</span></a></div>
</div>
<figure><img src="./sprig.svg" width="560" height="444" alt="Botanical illustration of a green sprig">
<figcaption>Fig. 01 &nbsp; — &nbsp; Sprig</figcaption></figure>
</section>
HTML];
