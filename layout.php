<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> · Sprig</title>
<link rel="stylesheet" href="<?= $base ?>site.css">
</head>
<body id="top">
<header><div class="wrap bar">
<a class="brand" href="<?= $base ?>"><svg width="34" height="36" viewBox="0 0 36 38" aria-hidden="true"><path fill="currentColor" d="M16 35v-8Q1 26 1 10q16 0 17 15Q18 3 35 2q0 18-15 20v6q3-8 14-8-1 13-14 12v3z"/></svg>Sprig</a>
<nav aria-label="Main">
<a href="<?= $base ?>" <?= $path==='/'?'aria-current="page"':'' ?>>Overview</a>
<a href="<?= $base ?>#examples">Examples</a>
<a href="<?= $base ?>guide/" <?= $path==='/guide/'?'aria-current="page"':'' ?>>Docs</a>
</nav>
<a class="github" aria-label="GitHub repository" href="https://github.com/kasun-oss/spring-framework"><svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .6a11.7 11.7 0 0 0-3.7 22.8c.6.1.8-.3.8-.6v-2.2c-3.3.7-4-1.4-4-1.4-.5-1.3-1.3-1.7-1.3-1.7-1.1-.8.1-.8.1-.8 1.2.1 1.8 1.2 1.8 1.2 1 1.8 2.7 1.3 3.4 1 .1-.7.4-1.2.7-1.5-2.6-.3-5.4-1.3-5.4-5.8 0-1.3.5-2.4 1.3-3.2-.2-.3-.6-1.5.1-3.2 0 0 1-.3 3.3 1.3a11.6 11.6 0 0 1 6 0c2.2-1.6 3.2-1.3 3.2-1.3.7 1.7.3 2.9.2 3.2.8.8 1.3 1.9 1.3 3.2 0 4.5-2.8 5.5-5.4 5.8.4.3.8 1.1.8 2.2v3.2c0 .3.2.7.8.6A11.7 11.7 0 0 0 12 .6"/></svg>GitHub <span>↗</span></a>
</div></header>
<main class="wrap <?= $path==="/"?"":"lab" ?>"><?= $content ?></main>
<footer class="wrap"><span>Sprig &nbsp; / &nbsp; PHP framework</span><a href="#top">Back to top ↑</a></footer>
</body></html>
