# 赵郎溪 · Zhao Langxi

Personal archive door for Jade Zhao: come-to-IU notes, photography, and Spain days.

Live: [zhao-langxi.github.io/zhao-langxi](https://zhao-langxi.github.io/zhao-langxi/)

Mostly not a résumé. For roles and projects, see the portfolio: [jadexzhao.github.io/jadexzhao](https://jadexzhao.github.io/jadexzhao/).

## What’s here

- `index.html` … landing page
- `photos.html` … curated Madrid study-abroad gallery
- `archive.html` … the same 21 files, searchable. Placeholder titles and alt text.
- `query.html` … read-only SQL in the browser (sql.js)
- `admin.html` … edit those placeholders. Needs the local PHP app. On Pages it says the app is not running.
- `how-built.html` … what is static, what is local, what is still TODO
- `xiaohui.html` … INFO-I 453 brief on Hong Kong Customs’ digital human XiaoHui, with a short Madrid note
- `photos/madrid/` … web-optimised JPG + WebP
- `portfolio.pdf` … The Madrid table, an 18-page plate book from the study-abroad photographs
- `css/site.css` … Rivet-ish greys / cream / navy / crimson accents

## Archive pieces

| Piece | What it shows | How to test |
| --- | --- | --- |
| `data/` | SQLite schema, views, delete trigger | `./data/tests/run.sh` |
| `archive-api/` | PHP 8 JSON API | `php archive-api/tests/api-test.php` |
| `js/` | Filters, lightbox, read-only SQL guard | `node --test` |

Local PHP, from the repo root, after copying `archive-api/.env.example` to `archive-api/.env`:

```sh
php -S localhost:8000 archive-api/router.php
```

The router script is required. Details, the Docker build, and host options are in `archive-api/README.md`. No host has been chosen.

GitHub Pages publishes the HTML, CSS, JavaScript, `data/photos.json`, and `data/archive.db`. It does not publish `archive-api/`.

## Other doors

- [jadexzhao](https://jadexzhao.github.io/jadexzhao/) … built work
- [matchaxmoxie](https://matchaxmoxie.github.io/matchaxmoxie/) … classroom notes
- Instagram [@zhao.langxi](https://www.instagram.com/zhao.langxi/)

Deployed with GitHub Pages from `main`. The archive changes are local until they are pushed.

## Still TODO

- Real titles, alt text, places, and tags. The seed is placeholders on purpose.
- A PHP host, if the editor should work from the public site. Read that host’s current terms first.
- `js/config.js` stays an empty `apiBase` until that host exists.
