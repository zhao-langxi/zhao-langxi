-- Placeholder seed. Filenames match files already in photos/madrid/.
-- Titles, alt text, captions, places, the series name, and the tag
-- are TODO on purpose. Do not treat them as real descriptions.
-- Jade writes the real metadata later.

PRAGMA foreign_keys = ON;

INSERT INTO places (id, name) VALUES
  (1, 'TODO place'),
  (2, 'TODO place 2');

INSERT INTO series (id, slug, title) VALUES
  (1, 'todo-series', 'TODO series');

INSERT INTO tags (id, name) VALUES
  (1, 'TODO tag');

-- Every photo is in the placeholder series and the first placeholder place.
-- The second place is empty so the place ranking has a 0 beside a 21.
INSERT INTO photos (id, filename, title, alt_text, caption, place_id, series_id) VALUES
  (1, 'madrid_001.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (2, 'madrid_004.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (3, 'madrid_025.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (4, 'madrid_028.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (5, 'madrid_033.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (6, 'madrid_044.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (7, 'madrid_052.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (8, 'madrid_067.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (9, 'madrid_099.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (10, 'madrid_108.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (11, 'madrid_116.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (12, 'madrid_148.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (13, 'madrid_156.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (14, 'madrid_180.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (15, 'madrid_212.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (16, 'madrid_228.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (17, 'madrid_249.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (18, 'madrid_265.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (19, 'madrid_278.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (20, 'madrid_297.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1),
  (21, 'madrid_318.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1);

-- The first seven photos carry the placeholder tag.
-- The other fourteen have no tags, so the subquery has rows to return.
INSERT INTO photo_tags (photo_id, tag_id) VALUES
  (1, 1),
  (2, 1),
  (3, 1),
  (4, 1),
  (5, 1),
  (6, 1),
  (7, 1);
