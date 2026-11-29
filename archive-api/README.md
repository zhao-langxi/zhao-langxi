# Archive API (PHP 8 + SQLite)

A small JSON API for the Madrid photo archive. It reads the schema in `data/schema.sql`. Titles and alt text in the seed are placeholders.

GitHub Pages cannot run PHP. The public site uses `data/photos.json` until this app is hosted. This README does not claim a live URL.

## What this demonstrates

- PDO prepared statements for every request value.
- Validation and HTTP status codes (`400`, `401`, `403`, `404`, `405`, `413`, `415`, `429`, `503`).
- A session token required on sign-in, sign-out, and caption updates (`X-CSRF-Token`).
- Security headers, and a CORS list with no wildcard. The Pages origin is `https://zhao-langxi.github.io`.
- Password storage with `password_hash`, and a limit of 5 failed sign-ins per address per 15 minutes.
- A transaction around the caption update and the tag replace.
- A script that re-encodes JPEGs so a camera EXIF block, including GPS, is not copied into the file the API serves.

## How the pieces fit

```
Browser
  fetch /api/photos
        |
        v
archive-api/router.php          php -S localhost:8000
  CORS allow-list, headers
        |
        v
src/dispatch.php
  auth.php        session token, password_verify, rate limit
  photos.php      PDO prepared statements, one transaction
        |
        v
archive-api/var/archive.db      created on first run, not committed
  data/schema.sql + data/seed.sql + archive-api/sql/app.sql
```

`/media/...` is the re-encoded folder `public/media/`. `originals/` is never served.

## Run it locally

From the repo root:

```sh
cp archive-api/.env.example archive-api/.env
```

Edit `ADMIN_PASSWORD` in that file. Then:

```sh
php archive-api/scripts/build-images.php
php -S localhost:8000 archive-api/router.php
```

Open <http://localhost:8000/archive.html> and <http://localhost:8000/admin.html>.

The router argument is required. PHP's built-in server only treats a path as PHP when a file is there, or when a router script says so. Source: <https://www.php.net/manual/en/features.commandline.webserver.php>. That same page says this server is for development and controlled demos, not a full public web server.

`php -S localhost:8000` with no router does not serve `/api/photos`.

## Endpoints

| Method | Path | Auth | What it does |
| --- | --- | --- | --- |
| GET | `/api/health` | no | Says the API is up. |
| GET | `/api/meta` | no | Places and tags for the filters. |
| GET | `/api/session` | no | Whether you are signed in, and the form token. |
| POST | `/api/login` | token | Checks the password from `.env`. |
| POST | `/api/logout` | token | Clears the sign-in. |
| GET | `/api/photos` | no | List. Query: `q`, `place`, `tag`. |
| GET | `/api/photos/{id}` | no | One photo. |
| PATCH | `/api/photos/{id}` | sign-in + token | Updates title, alt text, caption, and tags. |
| GET | `/api/admin/missing-alt` | sign-in | Rows from the `photos_missing_alt` view. |

There is no delete endpoint. The delete trigger is tested in `data/tests/run.sh`, not from this API.

A PATCH body looks like:

```json
{"title": "TODO title", "altText": "TODO alt text", "caption": "TODO caption", "tagIds": [1]}
```

## How to test

```sh
php archive-api/tests/api-test.php
./data/tests/run.sh
```

The PHP test checks a temporary database. It rejects a non-numeric place, a quote that would be SQL injection if it were pasted into the query, a `%` that must not match every row, a missing token, a bad password, a sixth sign-in from the same address, an empty title, and an unknown tag. It also checks that re-encoding a JPEG drops a trailing `GPSLatitude` marker.

With the server running:

```sh
curl -sS http://localhost:8000/api/photos?q=%27%20OR%201%3D1%20--
curl -sS -D - -o /dev/null http://localhost:8000/archive-api/.env
```

The search should return `"photos":[]`. The `.env` request should be `404`, and that file is not in git.

## Images

```sh
php archive-api/scripts/build-images.php
```

If `archive-api/originals/` has JPEGs, those are the source and the router will not serve that folder. If it is empty, the script re-encodes `photos/madrid/`. On 29 Nov 2026, `exif_read_data` found no GPS IFD in those 21 published JPEGs. The script still writes a new file, because `imagejpeg` outputs pixels rather than copying the source bytes: <https://www.php.net/manual/en/function.imagejpeg.php>.

Generated files in `public/media/` are gitignored.

## Docker

From the repo root, after reading the image's current licence terms:

```sh
docker build -f archive-api/Dockerfile -t madrid-archive .
docker run --rm -p 8000:8000 -e ADMIN_PASSWORD='a-long-password' madrid-archive
```

The database lives in the container until you stop it. This image was not run as part of writing the file if Docker is not started. Do not treat a Dockerfile as a deployed host.

## Hosting

Pages will keep using the static JSON until a PHP host exists. I have not created an account or picked a host. Read the current pricing, privacy, and acceptable-use terms before signing up.

1. [Fly.io](https://fly.io/) can run this Dockerfile. Check their current terms.
2. [Render](https://render.com/) can run a Docker web service. Check their current terms.
3. Any machine where you can install PHP 8 and SQLite, including a small VPS, if its terms allow a public PHP process. A university server only if that server's rules allow it. Do not assume they do.

Before a public host: remove `http://localhost:8000` and `http://127.0.0.1:8000` from `CORS_ORIGINS`, serve HTTPS, and put a real web server in front of PHP. Set `ADMIN_PASSWORD` in the host's environment, not in the image.

Cross-site sign-in (Pages calling another host) needs `SameSite=None` and `Secure`. The router does that only when the request is already HTTPS and the Origin is on the allow-list. That path is not what the local test covers.

## What I would improve next

- Real captions and alt text, edited on `admin.html`, then a rebuild of `data/photos.json` if the static copy should match.
- A production web server, with the built-in server kept for local use.
- One SQL query for tags instead of a second query per page of results.
- A shared rate-limit store if more than one PHP process is running. This limit is rows in the local SQLite file.

## Sources

- <https://www.php.net/manual/en/pdo.prepared-statements.php>
- <https://www.php.net/manual/en/pdo.transactions.php>
- <https://www.php.net/manual/en/function.password-hash.php>
- <https://www.php.net/manual/en/function.password-verify.php>
- <https://www.php.net/manual/en/session.security.php>
- <https://www.php.net/manual/en/function.random-bytes.php>
- <https://www.php.net/manual/en/function.hash-equals.php>
- <https://www.php.net/manual/en/features.commandline.webserver.php>
- <https://www.php.net/manual/en/function.imagejpeg.php>
- <https://www.sqlite.org/foreignkeys.html>
- <https://www.sqlite.org/lang_datefunc.html>
- <https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS>
- <https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/X-Content-Type-Options>
