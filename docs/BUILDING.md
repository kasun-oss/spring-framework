# Build a site with Sprig

[Quick start](../README.md) · [Accounts and deployment](SECURITY.md)

## Choose where your code belongs

| Files | Use |
| --- | --- |
| pages/*.php | Public pages compiled to HTML |
| blocks/*.php | Reusable sections with declared inputs |
| assets/site.css and layout.php | Common design and document structure |
| live/*.php | Public, read-only GET calculations |
| security/policy.php | Roles, input patterns and safe filters |
| security/actions.php | Private action methods, validation and handlers |
| security/view.php | Workspace markup and forms |
| public/ | Generated output, replaced on build |

## Add a page

From the project root, run `php sprig new services`. Replace pages/services.php with the following.

```php
<?php
return [
    'title' => 'Services',
    'blocks' => [
        ['story', ['heading' => 'Services', 'body' => 'We design gardens.']],
    ],
];
```

Run `php sprig build` and open `/services/` on the development server. Add a link in layout.php using the same relative-path convention as its existing links. The result is static HTML. Use a lower-case slug, including hyphens if needed. The name app is reserved.

## Create a reusable section

Create blocks/notice.php.

```php
<?php
return [
    'fields' => ['message' => 'text'],
    'render' => static fn(array $v): string => "<aside>{$v['message']}</aside>",
];
```

Add `['notice', ['message' => 'Open on Saturdays']],` to the page's blocks. Rebuild. The renderer validates fields and escapes text for HTML. Use the path type for internal URLs. Do not insert these values into scripts, CSS, raw HTML or arbitrary URLs.

## Add read-only behaviour

Read live/quote.php as an example. A live file returns a function that accepts query values and returns the same page structure as a static page. Reject invalid keys, arrays and out-of-range values with DomainException. Support an empty query. The build and map commands call the function, so it must have no side effects. Every live route is public.

## Add a protected action

After [setting up the application](SECURITY.md), try a private **My profile** view.

1. In security/actions.php add `'profile'=>['GET',[]],` to ACTIONS. Put `case 'profile':` immediately above the existing `case 'home':` in dispatch. This uses the normal successful view response.
2. In security/policy.php add `'profile'` to the member grant array. Leave it out of admin for this test. Administrator privileges are explicit.
3. In security/view.php add the following directly after the signed-in navigation.

```php
<?php if (allowed($user['role'],'profile')): ?>
<a href="?action=profile">My profile</a>
<?php endif ?>
<?php if (($_GET['action']??'')==='profile'): ?>
<p>Signed in as <?=escape($user['login'])?></p>
<?php endif ?>
```

4. Run `php sprig map` to inspect the declared methods, validation rules and grants. Sign in as a member. The link appears. Sign in as admin and visit `/app/?action=profile` directly. Expect 403. Add both cases to tests/security.py before deployment.

### Write actions

Use the existing revoke action as a reference. Define the POST field rules in ACTIONS, grant access in policy.php and render the form with `form('revoke')` so it includes the current CSRF token. Check record ownership or department scope in the database query even after checking the role. Set ownership from the authenticated session.

The dispatcher runs inside a SQLite transaction. Log successful changes with `$db->log($session['login'],'event name','record ID')` before returning `[303]`. Invalid input should throw a DomainException to roll back. If a request might be retried, use a unique business key or stored request ID. CSRF tokens do not prevent double submission.

### Query records

```php
$mine = $db->find('uploads', ['owner' => $session['uid']], 20);
```

The filter builder supports equality filters on allowlisted columns, recent IDs first and limits from 1 to 100. Set the scope explicitly. For custom SQL pass values as separate arguments, for example `$db->scalar('SELECT count(*) FROM uploads WHERE owner=?', $session['uid'])`. Never build SQL from request strings. Tables for a new installation are defined in security/schema.sql. Existing databases need a reviewed migration and backup.

## Verify your changes

```sh
php sprig map
php sprig test
php sprig build
python3 tests/security.py
```

The security tests require the Composer dependencies, Python 3 and a free loopback port. They use a temporary store. To check the public demo, start `php sprig serve` on the default port and run `sh tests/smoke.sh` in another terminal. Update demo tests when changing the example routes. Review the diff and exclude private data, credentials and generated dependencies before publishing.
