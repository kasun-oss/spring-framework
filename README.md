# Sprig 0.2.0 · PHP websites with a static default
Sprig is the framework name. Its GitHub repository is called spring-framework. Use PHP 8.2 or later.

| Your goal | Start here |
| --- | --- |
| Run the sample website | Follow the quick start below |
| Add a page or reusable block | [Website guide](docs/BUILDING.md) |
| Enable login, roles, uploads and auditing | [Private application guide](docs/SECURITY.md) |
| Add a protected action | [Developer walkthrough](docs/BUILDING.md#add-a-protected-action) |
| Set up monitoring, backups and recovery | [Operations](docs/SECURITY.md#operations) |
| Work with an AI coding assistant | [Project conventions](AGENTS.md) and `php sprig map` |

## Quick start

```sh
git clone https://github.com/kasun-oss/spring-framework.git
cd spring-framework
php sprig test
php sprig serve 8091
```

Open [the local demo](http://127.0.0.1:8091/). Stop the server with Ctrl+C. The private workspace stays disabled until configured. Nothing in this repository connects to an existing hotel installation.

## Quick preview

Double-click Preview.html after extraction. This is a standalone snapshot of the sample with a browser-side estimate. It needs no web server and does not update when editing PHP. For actual PHP use the instructions below.

The package already includes public/. For MAMP, map the site document root to the extracted Sprig/public directory and select PHP 8.2 or later. Start Apache and visit the configured MAMP URL. Never serve the whole project. For local development with PHP CLI you can instead run php sprig serve 8091 and visit http://127.0.0.1:8091/ while that terminal is running. The default port is 8080. Open folder URLs with a trailing slash.


A starter for agency sites, landing pages, portfolios and small read-only tools. The Fieldwork sample is fictional. PHP 8.2+ is the target. Tested with PHP 8.5.7. Requires PHP CLI with standard extensions and passthru for serving. Static and read-only sites need no Composer packages, JavaScript tooling, account or database.

## Start

From the extracted Sprig directory run `php sprig serve` and open http://127.0.0.1:8080/. Stop with Ctrl+C. If passthru is disabled, run `php sprig build` then `php -S 127.0.0.1:8080 -t public core/preview.php`. Use the preview server only for development.

In a second terminal run `sh tests/smoke.sh` on macOS/Linux with curl. Run `php sprig build` after edits, then refresh. The server builds on startup. It has no file watcher.

## Make your first site

Run `php sprig new services`, edit pages/services.php, then rebuild and visit /services/. Add a link in layout.php if you want it in the menu. The generator refuses to overwrite existing source.
A complete page looks like this.

```php
<?php
return [
    'title' => 'Services',
    'blocks' => [
        ['story', ['heading'=>'Garden design', 'body'=>'From survey to planting.']],
        ['meter', ['area'=>'20', 'total'=>'LKR 16,000']],
    ],
];
```

The meter submits to the live example. Replace the second row with any compatible block, or remove it. The list works like a small ACF Flexible Content layout stored in Git. Pages are trusted PHP. Never let visitors upload or edit them.

Run `php sprig map` before an AI-assisted change. Give the assistant AGENTS.md and the map, then the files named for the target route. Example prompt — “Add a services page using existing blocks, link it in the header, run tests and report the byte change.” No generated index to maintain.

## Runtime

- Build discovers pages and live handlers by filename. One URL segment, lowercase ASCII with optional digits and hyphens, trailing slash required for live routes. Static HTML and CSS can be served directly by Apache. Only the live route table is loaded for PHP dispatch. Static page code runs at build time only.
- A live handler takes a query array and returns a page. See live/quote.php. It must work with an empty query for validation and mapping. Never put secrets in URLs. No state changes via GET.
- Each block declares exact fields. text is HTML-escaped. path accepts root or single-segment local links. Both are for HTML contexts only. Block and layout authors are trusted. The framework cannot make arbitrary developer PHP safe.
- The 50 KiB limit in sprig measures uncompressed markup plus the full shared stylesheet for the default request. It excludes headers, images, network time and other assets. Change the threshold to suit your project. No JS is shipped.
- Run `php sprig test` for local checks. Run `php sprig build` before deployment. Builds replace the entire generated public/ tree, including manual additions. Keep uploads elsewhere. Build one release at a time away from the active server. A failed stage may leave a .build-* directory for inspection.

## Apache deployment checklist

1. Build in a fresh release directory. Deploy public/, core/, blocks/, live/ and layout.php together. Set the domain document root to **public/** only. Keep all other files outside it. A subfolder works too when mapped to public/. Use trailing slashes. Never expose the project root. Include the generated .htaccess.
2. Apache 2.4 needs mod_headers, DirectoryIndex and permission for the generated overrides. Ensure PHP execution is configured for index.php. On other servers configure equivalent headers and routing explicitly. Use index.html followed by index.php as directory indexes. Return 404 for missing paths. No URL rewriting is needed. Disable directory listings. Avoid caching live responses.
3. Use a patched PHP release, HTTPS, display_errors off, private error logs, read-only deployed files and server request limits. Deny direct access to dotfiles and routes.inc.php. Verify headers on static and live pages, CSS loading, 404s, bad input and method rejection in staging. Switch releases only after checks. No hosting configuration has been tested here.
4. If using private applications, follow the [application deployment checklist](docs/SECURITY.md#deploy) before enabling access. Sprig has not had an independent security audit.

The included tests reference the demo blocks and calculator. Adapt them when you replace those features.
