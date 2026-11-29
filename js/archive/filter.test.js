import assert from "node:assert/strict";
import test from "node:test";
import { buildHash, filterPhotos, isAltMissing, mediaUrl, parseHash } from "./filter.js";

const photos = [
  {
    id: 1,
    filename: "madrid_001.jpg",
    title: "TODO title",
    altText: "TODO alt text",
    caption: "TODO caption",
    place: { id: 1, name: "TODO place" },
    tags: [{ id: 1, name: "TODO tag" }],
  },
  {
    id: 8,
    filename: "madrid_067.jpg",
    title: "TODO title",
    altText: "TODO alt text",
    caption: "TODO caption",
    place: { id: 1, name: "TODO place" },
    tags: [],
  },
];

test("hash round trip keeps search, tag, and place", () => {
  const state = { q: "madrid 001", tag: "1", place: "2" };
  assert.deepEqual(parseHash(buildHash(state)), state);
});

test("empty hash means no filters", () => {
  assert.deepEqual(parseHash(""), { q: "", tag: "", place: "" });
  assert.equal(buildHash({ q: "  ", tag: "", place: "" }), "#");
});

test("tag filter keeps only photos with that tag", () => {
  const found = filterPhotos(photos, { q: "", tag: "1", place: "" });
  assert.deepEqual(found.map((photo) => photo.id), [1]);
});

test("search is case insensitive and does not treat percent as special", () => {
  const found = filterPhotos(photos, { q: "MADRID_067", tag: "", place: "" });
  assert.deepEqual(found.map((photo) => photo.filename), ["madrid_067.jpg"]);
  const none = filterPhotos(photos, { q: "%", tag: "", place: "" });
  assert.equal(none.length, 0);
});

test("TODO alt text is missing, a real sentence is not", () => {
  assert.equal(isAltMissing("TODO alt text"), true);
  assert.equal(isAltMissing(""), true);
  assert.equal(isAltMissing("Today the street was wet"), false);
  assert.equal(isAltMissing("A bell tower over the city"), false);
});

test("media URLs stay relative until an API origin is set", () => {
  assert.equal(mediaUrl("photos/madrid/madrid_001.jpg", ""), "photos/madrid/madrid_001.jpg");
  assert.equal(mediaUrl("media/madrid_001.jpg", "https://example.com/"), "https://example.com/media/madrid_001.jpg");
});
