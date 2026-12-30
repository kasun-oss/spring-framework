# Private applications in Sprig 0.2.0

[Start](../README.md) · [Build a feature](BUILDING.md)

The optional example at `/app/` provides two roles, password plus authenticator sign-in, a private image store, session controls and an administrator activity log. It is a starting point for a small application. Static pages and `live/` remain public.

## First run on macOS or Linux

1. In the project directory, install Composer 2 and a supported PHP 8.2+ with PDO SQLite, Fileinfo and Sodium. Use the same PHP version for command line and server. Run these commands as the account that will own the private data.

```sh
composer install --no-dev --no-plugins --no-scripts
composer check-platform-reqs
composer audit --locked
php sprig test
php sprig build
python3 tests/security.py
```

2. Pick an absolute directory **outside the project and all served folders**. Use a separate directory for every installation. Set the following variables in the same terminal. Set them again in new shells. The URL has no trailing slash.

```sh
export SPRIG_DATA="$HOME/.sprig-demo"
export SPRIG_ORIGIN="http://127.0.0.1:8091"
php sprig security init
php sprig security user alice admin
```

3. Enter a unique password of 14–72 bytes when prompted. Choose **Enter setup key** in an authenticator application. Add the printed key as a time-based account, SHA-1, six digits, 30 seconds. Hand each user their own secret through a trusted channel. Never publish terminal output, log the setup key or send it to a QR-code website.
4. Privately copy `master.key` to independent, protected recovery storage. Keep it separate from encrypted archives. Losing it makes existing authenticator secrets and backups unusable.
5. Start the server and open [the private workspace](http://127.0.0.1:8091/app/).

```sh
php sprig security baseline --trusted
php sprig serve 8091
```

Sign in with the username, password and current code. The original demo stays at `/`. Opening `localhost` when configured for `127.0.0.1` will fail. If you rebuild or change the release, review the changes and renew the baseline.

## Manage staff

Run administrative commands from the project directory with the correct SPRIG_DATA. No public account-registration or reset endpoint exists.

| Task | Steps |
| --- | --- |
| Create a member | `php sprig security user sam member`, then enrol the authenticator |
| Create an administrator | `php sprig security user leslie admin` |
| Lost device or password | Verify identity first. Run `php sprig security reset sam`. Set a new password and enrol the new key. All sessions for that user end. Their role remains unchanged. |
| Revoke access on current devices | As an admin open Workspace and choose **Sign out [name] everywhere**. The user can still sign in again with valid credentials. |
| Investigate suspicious activity | Open **Security alerts** and **Activity**. Check the time, username and IP where recorded. For suspected compromise revoke sessions and reset credentials. |
| Store a private image | Choose a PNG or JPEG, press **Upload**, then use the download link. Even administrators cannot download other users’ images through this interface. |

The example shows the last 100 activity or alert entries in UTC, 100 accounts and 50 personal uploads. The alerts counter covers all recorded alerts. Alerts are in-app only. There is no email integration or automatic incident response.

## Controls and limits

| Area | Default behaviour |
| --- | --- |
| Access | Only declared actions and explicit role grants run. Sign-in and the anonymous login screen are exceptions. |
| MFA | Password hashes use PHP's password API. Authenticator secrets are encrypted. The current 30-second step and one adjacent step each way are accepted. A used or older step cannot sign in again. |
| Login throttling | Five failed credential checks for a username or 30 from one IP within 15 minutes. A successful login clears that username's failures. Five failures also create an alert. Malformed submissions are rejected before credential checks. |
| Sessions | Random opaque ID in an HttpOnly, SameSite=Strict cookie. HTTPS adds Secure and the __Host- prefix. Sign-in rotates the ID. Expiry after 30 idle minutes or eight hours total. |
| Requests | Exact configured host and scheme. POST requires the matching Origin, same-origin fetch metadata when supplied and a session CSRF field. GET must never modify business data. |
| Data | Bound query parameters, explicit field schemas and allowlisted table filters. Use the escaping helpers when writing custom views. |
| Uploads | PHP upload check, detected type and image metadata, 1 MiB per file, 12 megapixels and 20 MiB total encoded storage. Bytes are stored in SQLite and served as attachments. No malware scanner or metadata removal. |
| Audit | HMAC chain with a database head and update/delete guards. The checks can reveal modifications. A complete rollback of database and head, or compromise of both application and keys, needs independent monitoring. |
| Monitoring | The trusted baseline covers the runtime source, templates, assets, dependency tree, generated public tree and Composer metadata. It excludes private data, tests, documentation and host configuration. |

## Deploy

1. Use a dedicated hostname, HTTPS and an isolated OS user. Set the web document root to **public/** and mount the workspace at `/app/`. Keep `security/`, `vendor/`, PHP sources and data outside the web root. Do not deploy the entire repository into public_html.
2. Run the install, checks and build above in a fresh release directory. Deploy dependencies from composer.lock. Give the PHP service read-only access to code and write access only to the private data and required PHP temporary directories.
3. Set SPRIG_DATA in the PHP service environment to the private absolute path with directory mode 0700 and key mode 0600. Set SPRIG_ORIGIN to the exact external URL, e.g. `https://staff.example.org`. Ordinary .env files are not loaded. CLI exports do not configure Apache or PHP-FPM. The server must provide HTTPS=on and a trustworthy REMOTE_ADDR. Forwarded client headers are ignored. Test any reverse proxy at the server boundary before rollout.
4. Initialise **once** for a fresh installation. Preserve the private directory during upgrades. Never run init to repair an existing database. Configure HTTPS redirection, request limits, upstream rate limiting, private error logs, PHP display_errors off and no public caching of PHP responses. Enable HSTS at the HTTPS server once HTTPS is permanent.
5. Confirm the public site, login, revocation, upload isolation, headers, backups and restore in staging. Review the release before recording a baseline. Set up the schedule below. Do not run the development server in production.

## Operations

Use the same PHP binary and service account as the installation. The scheduler needs a Unix cron job or equivalent. Adjust paths in this example. No job is installed on your computer automatically.

```cron
*/15 * * * * cd /srv/sprig && SPRIG_DATA=/srv/private/sprig /usr/bin/php -d memory_limit=256M sprig security schedule
```

Each run verifies the audit log, database and file baseline. The first successful run each UTC day creates an encrypted database snapshot, including users and private images. Run a single scheduler per installation. Monitor its exit code and stderr independently. If checks fail, the scheduled backup stops and an in-app alert is attempted if the database remains writable. Do not automatically accept a new baseline.

| Command | Use |
| --- | --- |
| `php sprig security check` | Run verification now |
| `php sprig security backup` | Check and force a fresh encrypted snapshot |
| `php sprig security baseline --trusted` | Approve the reviewed files after install or deployment |

Copy verified `backup-*.enc` files off-server. Plan retention and monitor disk space. There is no automatic deletion. Backups use a transient private SQLite snapshot before encryption. The built-in tool targets small databases up to 32 MiB. Arrange external backups before reaching that limit. Keep code releases and configuration separately.

### Restore drill

Run from a trusted copy of the matching release. Use a **new** directory and the original master key. The existing database is never overwritten.

```sh
export SPRIG_DATA=/srv/private/sprig-recovery
php -d memory_limit=256M sprig security restore /safe/backup-example.enc /keys/master.key
php sprig security baseline --trusted
php sprig security check
```

Replace the example paths. Recovery checks archive authentication, SQLite and the audit chain and clears sessions. Verify the data and test login in isolation before changing the web service configuration. Restoring an old snapshot restores old credentials too. Review staff changes and reset affected accounts before reopening. Keep the original data until recovery is confirmed.

### Troubleshooting

- **404 at /app/** — Check both environment variables in the web service and deploy the security directory.
- **403 on sign-in** — Open a fresh sign-in page at the configured origin. Check HTTPS, hostname and port. Avoid changing origin protections to bypass the error.
- **401** — Check the password and device clock. Wait for a fresh authenticator code or the 15-minute limit to clear.
- **422** — Check input names, file type, size, storage allowance and PHP form limits.
- **Failed verification** — Preserve evidence and compare against a known-good deployment. Investigate before re-establishing trust.
