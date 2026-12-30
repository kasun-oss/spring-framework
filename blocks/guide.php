<?php
return ['fields'=>[], 'render'=>static fn(array $v):string => <<<'HTML'
<a class="back" href="../">← Overview</a>
<h1>Quick start</h1>
<p>Run the showcase locally with PHP 8.2 or newer. The public examples need no database or Composer packages.</p>
<section class="panel"><h2>1. Start the server</h2>
<pre>git clone https://github.com/kasun-oss/spring-framework.git
cd spring-framework
php sprig test
php sprig serve 8091</pre>
<p>Keep the terminal open and visit <code>http://127.0.0.1:8091/</code>. Stop the server with Control-C.</p></section>
<section class="panel"><h2>2. Make a page</h2>
<pre>php sprig new services
php sprig map
php sprig build</pre>
<p>Run these in a second terminal from the project folder. Edit <code>pages/services.php</code>, rebuild and open <code>/services/</code>. Use <code>live/</code> for read-only calculations.</p></section>
<section class="panel"><h2>3. Add private features</h2>
<p>Install the locked Composer dependencies and configure private storage, an exact origin and your authenticator before using the workspace.</p>
<div class="buttons"><a class="button" href="https://github.com/kasun-oss/spring-framework/blob/main/docs/SECURITY.md">Security guide ↗</a><a href="https://github.com/kasun-oss/spring-framework/blob/main/docs/BUILDING.md">Developer guide ↗</a></div>
</section>
HTML];
