# Browser JavaScript

Two pages. Neither one sends data to a third party.

## Archive gallery (`archive.html`)

Search, place, and tag filters. The choices are stored in the URL hash (`#q=&tag=&place=`), using `history.replaceState` so each keystroke does not add a history entry. Back and forward still read the hash.

The page calls `/api/photos` and `/api/meta`. If that fails, it loads `data/photos.json` and says so on the page. Filtering of the loaded list happens in `js/archive/filter.js`. The PHP API applies the same filters when you call it directly. That server path is covered by `php archive-api/tests/api-test.php`.

The lightbox is a native `<dialog>` opened with `showModal()` (focus trap and Escape), plus Previous, Next, and arrow keys. Source: <https://developer.mozilla.org/en-US/docs/Web/HTML/Element/dialog>.

Images use `loading="lazy"`. Source: <https://developer.mozilla.org/en-US/docs/Web/HTML/Element/img#loading>.

## Query page (`query.html`)

sql.js 1.17.0, the official wasm build, is stored in `js/vendor/` with its MIT licence. `locateFile` points at `sql-wasm.wasm`. Source: <https://sql.js.org/documentation/>.

`PRAGMA query_only = ON` makes SQLite reject writes. Source: <https://www.sqlite.org/pragma.html#pragma_query_only>. `js/query/guard.js` rejects anything that is not one `SELECT` before it reaches SQLite, so the error can be a plain sentence.

## How to test

```sh
node --test js/archive/filter.test.js js/query/guard.test.js
```

Gallery, with no PHP (the static fallback):

```sh
python3 -m http.server 8765
```

Open <http://localhost:8765/archive.html>. The note should say it is showing the static copy. Search for `madrid_001` and you should see one photo. Choose the tag `TODO tag` and the hash should contain `tag=1`.

Gallery and editor, with PHP:

```sh
cp archive-api/.env.example archive-api/.env
php archive-api/scripts/build-images.php
php -S localhost:8000 archive-api/router.php
```

Open <http://localhost:8000/archive.html> (the note should say it loaded from PHP), <http://localhost:8000/admin.html>, and <http://localhost:8000/query.html>.

## What I would improve next

- Real titles and alt text, then regenerate `data/photos.json` if the static copy should match.
- Set `js/config.js` `apiBase` only after a PHP host exists, and add that origin to `connect-src`.
- The query guard blocks some harmless words (for example a string that contains `delete`). `PRAGMA query_only` is the lock that matters.
