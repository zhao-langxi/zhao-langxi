// The five buttons on query.html. The same SELECTs exist as views in data/schema.sql.

export const samples = [
  {
    label: "Photos per tag",
    sql: `SELECT t.name AS tag_name, COUNT(pt.photo_id) AS photo_count
FROM tags AS t
LEFT JOIN photo_tags AS pt ON pt.tag_id = t.id
GROUP BY t.id, t.name`,
  },
  {
    label: "Photos per place",
    sql: `SELECT pl.name AS place_name, COUNT(ph.id) AS photo_count
FROM places AS pl
LEFT JOIN photos AS ph ON ph.place_id = pl.id
GROUP BY pl.id, pl.name`,
  },
  {
    label: "Missing alt text",
    sql: `SELECT filename, alt_text
FROM photos
WHERE trim(alt_text) = ''
   OR trim(alt_text) LIKE 'TODO%'`,
  },
  {
    label: "Photos with no tags",
    sql: `SELECT id, filename, title
FROM photos
WHERE id NOT IN (SELECT photo_id FROM photo_tags)`,
  },
  {
    label: "Rank places",
    sql: `SELECT place_name, photo_count,
  RANK() OVER (ORDER BY photo_count DESC) AS place_rank
FROM (
  SELECT pl.name AS place_name, COUNT(ph.id) AS photo_count
  FROM places AS pl
  LEFT JOIN photos AS ph ON ph.place_id = pl.id
  GROUP BY pl.id, pl.name
)`,
  },
];
