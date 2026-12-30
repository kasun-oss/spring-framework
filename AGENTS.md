# Working in Sprig

1. Run `php sprig map`. The JSON gives the current URL → file → ordered blocks, field types and byte counts. Live routes show the default query only.
2. Change copy and section order in pages/*.php. A filename is one lowercase slug. home.php owns /. Use `php sprig new about` for /about/.
3. Reuse blocks before adding one. Each block returns fields and a pure render closure. Values arrive HTML-escaped. Use text only in HTML text or quoted plain attributes. Use path for internal href. Never concatenate raw request data into markup. No arbitrary HTML, inline CSS, inline scripts or event attributes.
4. Use live/*.php for read-only calculations. Validate all query keys and values, throw DomainException on bad input and return the same page shape. Keep default calls deterministic and side-effect free. The CLI executes them.
5. Keep shared markup in layout.php and CSS in assets/site.css. Do not edit generated public/. Avoid core changes for site features.
6. Run `php sprig test && php sprig build`. Update demo-specific tests when replacing the sample pages. Report changes in bytes. Keep HTML + CSS under 50 KiB per default page.

## Private application
- Read docs/SECURITY.md before working on /app/. Routes live in security/actions.php, grants and filter allowlists in security/policy.php. Never put writes into live/.
- Exceptions in transactions roll back changes including alerts. Return a denial after logging for an expected security event. Keep passwords, codes, cookies and file contents out of audit details.
- Install locked dependencies, run php sprig test and php sprig build, then run python3 tests/security.py. Never target real accounts or a production database in tests.
