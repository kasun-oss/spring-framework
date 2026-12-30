<?php
return ['fields'=>['ready'=>'text'], 'render'=>static function(array $v):string {
    $action=$v['ready']==='yes'?'<a class="button" href="../app/">Open sign-in →</a>':'<a class="button" href="../guide/">Set up locally →</a>';
    return <<<HTML
<section class="panel">
<h2>Try the private workspace</h2>
<ol>
<li>Set up your own account using the security guide. There are no shared demo passwords.</li>
<li>Enter your username, password and six-digit authenticator code.</li>
<li>Upload a small PNG or JPEG. Only your account can download it.</li>
<li>As an administrator, check the activity log and revoke a test session.</li>
</ol>
<p>The sign-in page only works on installations with private storage and an origin configured.</p>
<div class="buttons">$action
<a href="https://github.com/kasun-oss/spring-framework/blob/main/docs/SECURITY.md">Security guide ↗</a></div>
</section>
HTML;
}];
