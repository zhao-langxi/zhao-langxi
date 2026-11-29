-- Madrid photo archive schema (SQLite).
-- Third normal form: a photo does not repeat a place name or a tag name.
-- Place lives in places. Tag lives in tags. photo_tags is the many-to-many link.
-- photos_audit is a snapshot log, not a live relationship. It keeps the old
-- values after the photo row is gone, so it is deliberately not normalised.
--
-- Sources used for these choices:
--   STRICT tables: https://www.sqlite.org/stricttables.html
--   Foreign keys (off unless enabled per connection):
--     https://www.sqlite.org/foreignkeys.html
--   Triggers, AFTER, and OLD on DELETE:
--     https://www.sqlite.org/lang_createtrigger.html
--   Views: https://www.sqlite.org/lang_createview.html
--   Window functions (OVER, PARTITION BY, RANK):
--     https://www.sqlite.org/windowfunctions.html
--   LIKE and NOT IN: https://www.sqlite.org/lang_expr.html
--   Indexes: https://www.sqlite.org/lang_createindex.html
--   Dates inside the trigger: https://www.sqlite.org/lang_datefunc.html

-- Each connection has to turn foreign keys on. SQLite leaves them off
-- for old apps. https://www.sqlite.org/foreignkeys.html
PRAGMA foreign_keys = ON;

-- A place is its own row so many photos can share one name.
CREATE TABLE places (
  id INTEGER PRIMARY KEY,
  name TEXT NOT NULL,
  CHECK (length(trim(name)) BETWEEN 1 AND 80)
) STRICT;

-- A series groups photos (for example the plate book) without copying
-- the series title onto every photo.
CREATE TABLE series (
  id INTEGER PRIMARY KEY,
  slug TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  CHECK (length(slug) BETWEEN 1 AND 40),
  CHECK (slug NOT LIKE '%/%'),
  CHECK (length(trim(title)) BETWEEN 1 AND 80)
) STRICT;

-- A tag is its own row. Photos point at tags through photo_tags.
CREATE TABLE tags (
  id INTEGER PRIMARY KEY,
  name TEXT NOT NULL UNIQUE,
  CHECK (length(trim(name)) BETWEEN 1 AND 40)
) STRICT;

-- One row per image file the site is allowed to show.
-- filename is the web file name only. No folders, so a value cannot
-- point at a private original.
CREATE TABLE photos (
  id INTEGER PRIMARY KEY,
  filename TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  alt_text TEXT NOT NULL,
  caption TEXT NOT NULL,
  place_id INTEGER NOT NULL REFERENCES places (id),
  series_id INTEGER NOT NULL REFERENCES series (id),
  CHECK (length(filename) BETWEEN 1 AND 80),
  CHECK (filename NOT LIKE '%/%'),
  CHECK (filename NOT LIKE '%\%'),
  CHECK (filename NOT LIKE '%..%'),
  CHECK (length(trim(title)) BETWEEN 1 AND 120),
  CHECK (length(alt_text) <= 300),
  CHECK (length(caption) <= 300)
) STRICT;

-- Junction table. The pair is unique, so a tag is applied once per photo.
-- ON DELETE CASCADE removes the links when a photo is deleted.
CREATE TABLE photo_tags (
  photo_id INTEGER NOT NULL REFERENCES photos (id) ON DELETE CASCADE,
  tag_id INTEGER NOT NULL REFERENCES tags (id),
  PRIMARY KEY (photo_id, tag_id)
) STRICT;

-- Snapshot of a photo at the moment it was deleted.
-- No foreign key: the photo row is already gone.
-- AFTER DELETE is used because SQLite's trigger page says to prefer
-- AFTER, and OLD.column is valid on DELETE.
CREATE TABLE photos_audit (
  audit_id INTEGER PRIMARY KEY,
  photo_id INTEGER NOT NULL,
  deleted_at TEXT NOT NULL,
  filename TEXT NOT NULL,
  title TEXT NOT NULL,
  alt_text TEXT NOT NULL,
  caption TEXT NOT NULL,
  place_id INTEGER NOT NULL,
  series_id INTEGER NOT NULL,
  CHECK (length(deleted_at) > 0)
) STRICT;

-- Speeds up "photos in this place", "photos in this series",
-- and "photos with this tag". The primary key on photo_tags already
-- indexes photo_id. https://www.sqlite.org/lang_createindex.html
CREATE INDEX idx_photos_place_id ON photos (place_id);
CREATE INDEX idx_photos_series_id ON photos (series_id);
CREATE INDEX idx_photo_tags_tag_id ON photo_tags (tag_id);
CREATE INDEX idx_photos_audit_photo_id ON photos_audit (photo_id);

-- Copies the deleted row into photos_audit.
-- datetime('now') is UTC. https://www.sqlite.org/lang_datefunc.html
CREATE TRIGGER photos_audit_on_delete
AFTER DELETE ON photos
BEGIN
  INSERT INTO photos_audit (
    photo_id,
    deleted_at,
    filename,
    title,
    alt_text,
    caption,
    place_id,
    series_id
  ) VALUES (
    OLD.id,
    datetime('now'),
    OLD.filename,
    OLD.title,
    OLD.alt_text,
    OLD.caption,
    OLD.place_id,
    OLD.series_id
  );
END;

-- Saved query: how many photos use each tag.
-- LEFT JOIN keeps a tag that is not used yet (count 0).
CREATE VIEW photos_per_tag AS
SELECT
  t.id AS tag_id,
  t.name AS tag_name,
  COUNT(pt.photo_id) AS photo_count
FROM tags AS t
LEFT JOIN photo_tags AS pt ON pt.tag_id = t.id
GROUP BY t.id, t.name;

-- Saved query: how many photos are filed under each place.
CREATE VIEW photos_per_place AS
SELECT
  pl.id AS place_id,
  pl.name AS place_name,
  COUNT(ph.id) AS photo_count
FROM places AS pl
LEFT JOIN photos AS ph ON ph.place_id = pl.id
GROUP BY pl.id, pl.name;

-- Saved query: rows whose alt text is still empty or still a TODO.
-- SQLite LIKE is case-insensitive for ASCII letters.
-- https://www.sqlite.org/lang_expr.html
CREATE VIEW photos_missing_alt AS
SELECT
  id,
  filename,
  title,
  alt_text
FROM photos
WHERE trim(alt_text) = ''
   OR trim(alt_text) LIKE 'TODO%';

-- Saved query: photos with the most tags.
-- ORDER BY here is for people who SELECT the view directly.
CREATE VIEW most_tagged_photos AS
SELECT
  ph.id AS photo_id,
  ph.filename,
  ph.title,
  COUNT(pt.tag_id) AS tag_count
FROM photos AS ph
LEFT JOIN photo_tags AS pt ON pt.photo_id = ph.id
GROUP BY ph.id, ph.filename, ph.title
ORDER BY tag_count DESC, ph.filename;

-- Saved query: photos that have no tags.
-- NOT IN is safe because photo_tags.photo_id cannot be NULL
-- (it is part of the primary key). If that column could be NULL,
-- NOT IN would return no rows. https://www.sqlite.org/lang_expr.html
CREATE VIEW photos_with_no_tags AS
SELECT
  id,
  filename,
  title
FROM photos
WHERE id NOT IN (
  SELECT photo_id FROM photo_tags
);

-- Saved query: rank places by how many photos they have.
-- RANK() OVER (...) is a window function.
-- https://www.sqlite.org/windowfunctions.html
CREATE VIEW place_photo_ranks AS
SELECT
  place_id,
  place_name,
  photo_count,
  RANK() OVER (ORDER BY photo_count DESC) AS place_rank
FROM photos_per_place;

-- Saved query: a running count of photos inside each place.
-- PARTITION BY starts the count again for each place.
-- https://www.sqlite.org/windowfunctions.html
CREATE VIEW photos_running_count AS
SELECT
  id,
  filename,
  place_id,
  COUNT(*) OVER (
    PARTITION BY place_id
    ORDER BY id
  ) AS running_count_in_place
FROM photos;
