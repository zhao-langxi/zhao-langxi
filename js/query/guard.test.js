import assert from "node:assert/strict";
import test from "node:test";
import { readOnlyError } from "./guard.js";
import { samples } from "./samples.js";

test("sample queries are accepted", () => {
  for (const sample of samples) {
    assert.equal(readOnlyError(sample.sql), "", sample.label);
  }
});

test("writes and extra statements are rejected", () => {
  assert.match(readOnlyError(""), /SELECT/);
  assert.match(readOnlyError("DELETE FROM photos"), /SELECT/);
  assert.match(readOnlyError("DROP TABLE photos"), /SELECT/);
  assert.match(readOnlyError("SELECT 1; DELETE FROM photos"), /one statement/);
  assert.match(readOnlyError("PRAGMA query_only = OFF"), /SELECT/);
  assert.match(readOnlyError("WITH x AS (SELECT 1) DELETE FROM photos"), /SELECT/);
});

test("a trailing semicolon and the word created_at are fine", () => {
  assert.equal(readOnlyError("SELECT filename, created_at FROM photos;"), "");
  assert.equal(
    readOnlyError("WITH counts AS (SELECT place_id, COUNT(*) AS n FROM photos GROUP BY place_id) SELECT * FROM counts"),
    ""
  );
});
