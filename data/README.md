# Photo archive database

SQLite schema for the Madrid archive. It is a study schema with placeholder rows, not a catalogue of finished captions.

The curated captions already on [photos.html](../photos.html) are not copied into this database. Titles, alt text, places, the series name, and the tag are `TODO` until Jade writes them.

## What this demonstrates

- Third normal form: places, tags, and series are their own tables. `photo_tags` is the link between photos and tags.
- Primary keys, foreign keys, `NOT NULL`, and `CHECK` constraints.
- A delete trigger that copies the old row into `photos_audit`.
- Saved views for counts, missing alt text, a `NOT IN` subquery, and window functions (`RANK`, `COUNT` with `PARTITION BY`).

`photos_audit` is a snapshot. It is not in third normal form, because it keeps a copy of the values after the photo row has been deleted. That is the point of an audit log.

## How the pieces fit

```
data/schema.sql
  places, series, tags, photos, photo_tags
  trigger photos_audit_on_delete
  views (counts, missing alt, subquery, windows)
        |
        v
data/seed.sql  ->  placeholder rows (TODO text, real filenames)
        |
        +--> data/archive.db     read by query.html through sql.js
        |
        +--> archive-api/var/archive.db
               created when the PHP app starts (not committed)
```

## One-line reason for each object

| Object | Why it exists |
| --- | --- |
| `places` | One place name, many photos. |
| `series` | A group such as the plate book, stored once. |
| `tags` | A tag name, stored once. |
| `photos` | One web image. Filename only, no folder path. |
| `photo_tags` | Joins photos to tags without repeating names. |
| `photos_audit` | Keeps the old photo values when a row is deleted. |
| `photos_audit_on_delete` | Writes that snapshot automatically. |
| `idx_photos_place_id` | Speeds up photos by place. |
| `idx_photos_series_id` | Speeds up photos by series. |
| `idx_photo_tags_tag_id` | Speeds up photos by tag. |
| `idx_photos_audit_photo_id` | Speeds up lookup of a deleted photo's log. |
| `photos_per_tag` | `JOIN` + `COUNT`: how many photos use each tag. |
| `photos_per_place` | `GROUP BY`: how many photos are in each place. |
| `photos_missing_alt` | Lists empty alt text and alt text that still starts with TODO. |
| `most_tagged_photos` | Orders photos by how many tags they have. |
| `photos_with_no_tags` | Subquery (`NOT IN`): photos with no tags. |
| `place_photo_ranks` | Window function: `RANK()` places by photo count. |
| `photos_running_count` | Window function: running count per place (`PARTITION BY`). |

## Diagram

```mermaid
erDiagram
  places ||--o{ photos : "filed under"
  series ||--o{ photos : groups
  photos ||--o{ photo_tags : has
  tags ||--o{ photo_tags : applied
  photos ||--o{ photos_audit : "copied on delete"
```

`photos_audit` has no foreign key. The photo row is already gone when the log is written. SQLite's trigger page recommends `AFTER` triggers, and `OLD.column` is how a `DELETE` trigger reads the row that just went: <https://www.sqlite.org/lang_createtrigger.html>.

## How to run it

From the repo root, with the `sqlite3` command installed:

```sh
./data/tests/run.sh
```

That script builds a temporary database from `schema.sql` and `seed.sql`, then checks the views, the trigger, the `CHECK` rules, and `PRAGMA query_only`.

Rebuild the file used by the browser query page:

```sh
rm -f data/archive.db
sqlite3 data/archive.db < data/schema.sql
sqlite3 data/archive.db < data/seed.sql
```

Foreign keys are off in SQLite unless the connection turns them on. Both SQL files start with `PRAGMA foreign_keys = ON`. The PHP app sets the same pragma on every connection. Source: <https://www.sqlite.org/foreignkeys.html>.

## How to test the trigger by hand

```sh
sqlite3 data/archive.db
```

```sql
PRAGMA foreign_keys = ON;
INSERT INTO photos (filename, title, alt_text, caption, place_id, series_id)
VALUES ('trigger-test.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1);
DELETE FROM photos WHERE filename = 'trigger-test.jpg';
SELECT filename, title, deleted_at FROM photos_audit;
```

Delete that test row from `photos_audit` afterwards, or rebuild `data/archive.db`, so the committed database stays on the seed only.

## Sources

- <https://www.sqlite.org/stricttables.html>
- <https://www.sqlite.org/foreignkeys.html>
- <https://www.sqlite.org/lang_createtrigger.html>
- <https://www.sqlite.org/lang_createview.html>
- <https://www.sqlite.org/windowfunctions.html>
- <https://www.sqlite.org/lang_expr.html>
- <https://www.sqlite.org/pragma.html#pragma_query_only>
- <https://www.sqlite.org/lang_datefunc.html>

## What I would improve next

- Replace every TODO title, alt text, place, and tag with text Jade writes.
- Add a real date column only after those dates are known. None are invented here.
- Drop and recreate `data/archive.db` from the SQL files whenever the seed changes, so the browser copy cannot drift.

## Not done

- This folder does not run the website. The PHP app and the browser page are separate.
- No camera metadata, GPS, or location names are stored. The place values are placeholders.
