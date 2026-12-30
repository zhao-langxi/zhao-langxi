# 赵郎溪 · Zhao Langxi

Academic portfolio for Jade Zhao, focused on security, privacy, student mentoring and community computing.

Live: [zhao-langxi.github.io/zhao-langxi](https://zhao-langxi.github.io/zhao-langxi/) (changes remain local until pushed and deployed).

## Current public site

- `index.html` … academic homepage covering ASPIRE Lab, Hudson & Holland and Middle Way House
- `css/academic.css` … responsive academic layout
- `assets/academic-*` … favicon, touch icon, social preview art and OpenMoji graphics
- `robots.txt`, `sitemap.xml` … public page discovery

The GitHub Pages workflow deploys only this academic homepage and its supporting assets. It does not copy the previous photography archive, its database, the PDF, PHP files, JavaScript or personal pages. Those files are retained in the repository; changing the deployment scope does not remove existing Git history or make a public repository private.

Unmodified emoji graphics are provided by [OpenMoji](https://openmoji.org/) under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).

The research content summarises reviewed publications at a high level, not independently reproduced experiments or private research data. The public academic page has no JavaScript, analytics, external embeds or contact forms. Its media and emoji are served locally.

Local preview from the repository root:

```sh
python3 -m http.server 8000
```

## Previous archive (retained for local reference)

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

The previous Pages deployment included HTML, CSS, JavaScript, photos and archive data. Those are no longer part of the current Pages workflow. Local PHP remains available for archive work.

## Other doors

- [jadexzhao](https://jadexzhao.github.io/jadexzhao/) … built work
- [matchaxmoxie](https://matchaxmoxie.github.io/matchaxmoxie/) … classroom notes
- Instagram [@zhao.langxi](https://www.instagram.com/zhao.langxi/)

Deployed with GitHub Pages from `main`. The archive changes are local until they are pushed.

## Still TODO

- Real titles, alt text, places, and tags. The seed is placeholders on purpose.
- A PHP host, if the editor should work from the public site. Read that host’s current terms first.
- `js/config.js` stays an empty `apiBase` until that host exists.
