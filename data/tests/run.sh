#!/bin/sh
# Builds a throwaway database and checks the schema, the views, the
# delete trigger, CHECK constraints, and the read-only pragma.
# Source for PRAGMA query_only: https://www.sqlite.org/pragma.html#pragma_query_only
set -eu

ROOT="$(CDPATH= cd -- "$(dirname "$0")/../.." && pwd)"
DB="$(mktemp -t madrid-archive.XXXXXX)"
trap 'rm -f "$DB"' EXIT

sqlite3 "$DB" < "$ROOT/data/schema.sql"
sqlite3 "$DB" < "$ROOT/data/seed.sql"

sql() {
  sqlite3 "$DB" "PRAGMA foreign_keys = ON; $1"
}

expect() {
  label="$1"
  want="$2"
  got="$(sql "$3")"
  if [ "$got" != "$want" ]; then
    echo "FAIL $label: wanted [$want] got [$got]"
    exit 1
  fi
  echo "PASS $label"
}

expect "photo count" "21" "SELECT COUNT(*) FROM photos;"
expect "tagged" "7" "SELECT photo_count FROM photos_per_tag WHERE tag_name = 'TODO tag';"
expect "place 1" "21" "SELECT photo_count FROM photos_per_place WHERE place_name = 'TODO place';"
expect "place 2" "0" "SELECT photo_count FROM photos_per_place WHERE place_name = 'TODO place 2';"
expect "missing alt" "21" "SELECT COUNT(*) FROM photos_missing_alt;"
expect "no tags" "14" "SELECT COUNT(*) FROM photos_with_no_tags;"
expect "top rank" "TODO place" "SELECT place_name FROM place_photo_ranks WHERE place_rank = 1;"
expect "running count" "21" "SELECT MAX(running_count_in_place) FROM photos_running_count;"
expect "most tagged" "1" "SELECT tag_count FROM most_tagged_photos LIMIT 1;"

sql "INSERT INTO photos (filename, title, alt_text, caption, place_id, series_id) VALUES ('trigger-test.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 1, 1);"
sql "DELETE FROM photos WHERE filename = 'trigger-test.jpg';"
expect "audit row" "1" "SELECT COUNT(*) FROM photos_audit WHERE filename = 'trigger-test.jpg';"
expect "photo removed" "0" "SELECT COUNT(*) FROM photos WHERE filename = 'trigger-test.jpg';"

if sql "INSERT INTO photos (filename, title, alt_text, caption, place_id, series_id) VALUES ('bad.jpg', '', 'x', 'y', 1, 1);" >/dev/null 2>&1; then
  echo "FAIL empty title was accepted"
  exit 1
fi
echo "PASS empty title rejected"

if sql "INSERT INTO photos (filename, title, alt_text, caption, place_id, series_id) VALUES ('bad.jpg', 'TODO title', 'TODO alt text', 'TODO caption', 99, 1);" >/dev/null 2>&1; then
  echo "FAIL unknown place was accepted"
  exit 1
fi
echo "PASS unknown place rejected"

if sqlite3 "$DB" "PRAGMA foreign_keys = ON; PRAGMA query_only = ON; DELETE FROM photos WHERE id = 1;" >/dev/null 2>&1; then
  echo "FAIL query_only allowed a delete"
  exit 1
fi
expect "row kept" "1" "SELECT COUNT(*) FROM photos WHERE id = 1;"
echo "PASS query_only blocked the delete"

echo "SQL tests passed"
