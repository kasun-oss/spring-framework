<?php
declare(strict_types=1);
namespace Sprig\Security;
use function Sprig\escape;
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sprig · Private workspace</title>
<link rel="stylesheet" href="/app/workspace.css">
<main><header>SPRIG &nbsp; / &nbsp; PRIVATE WORKSPACE</header>
<?php if (!$user['uid']): ?>
<h1>Sign in</h1>
<?php if ($status===401): ?><p role="alert">Sign-in failed. Check your details or wait 15 minutes after repeated attempts.</p><?php endif ?>
<?php form('login') ?>
<label>Username<input name="login" autocomplete="username" required></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required></label>
<label>Authenticator code<input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" required></label>
<button>Sign in</button></form>
<?php else: ?>
<h1><?=escape($user['login'])?></h1>
<nav><a href="/app/">Workspace</a>
<?php if (allowed($user['role'],'audit')): ?>
<a href="?action=audit">Activity</a>
<a href="?action=alerts">Security alerts (<?=$db->scalar('SELECT count(*) FROM audit WHERE alert=1')?>)</a>
<?php endif ?>
<?php form('logout') ?><button>Sign out</button></form></nav>
<?php $page=$_GET['action']??'home';
if ($page==='alerts'||$page==='audit'): ?>
<h2><?=$page==='audit'?'Recent activity':'Security alerts'?></h2>
<p>Latest 100 events · UTC</p>
<?php foreach ($db->find('audit',$page==='alerts'?['alert'=>1]:[],100) as $r): ?>
<p><?=escape(gmdate('Y-m-d H:i:s',$r['stamp']).' · '.$r['actor'].' · '.$r['event'].' · '.$r['detail'])?></p>
<?php endforeach; else: ?>
<h2>My private files</h2>
<?php form('upload') ?><label>PNG or JPEG up to 1 MiB<input name="image" type="file" accept="image/png,image/jpeg" required></label><button>Upload</button></form>
<?php foreach ($db->find('uploads',['owner'=>$user['uid']]) as $row): ?>
<p><a href="?action=download&amp;id=<?=$row['id']?>">Download #<?=$row['id']?> · <?=escape($row['mime'])?></a></p>
<?php endforeach ?>
<?php if (allowed($user['role'],'revoke')): ?>
<h2>End all sessions for an account</h2>
<?php foreach ($db->find('users',[],100) as $row): form('revoke') ?>
<input type="hidden" name="id" value="<?=$row['id']?>">
<button>Sign out <?=escape($row['login'])?> everywhere</button></form>
<?php endforeach; endif; endif; endif ?>
</main></html>
