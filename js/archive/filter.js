// Pure helpers for the archive gallery. No DOM, so Node can test them.

export function parseHash(hash) {
  const raw = String(hash ?? "").replace(/^#/, "");
  const params = new URLSearchParams(raw);
  return {
    q: params.get("q") ?? "",
    tag: params.get("tag") ?? "",
    place: params.get("place") ?? "",
  };
}

export function buildHash(state) {
  const params = new URLSearchParams();
  const q = String(state.q ?? "").trim();
  const tag = String(state.tag ?? "").trim();
  const place = String(state.place ?? "").trim();
  if (q) params.set("q", q);
  if (tag) params.set("tag", tag);
  if (place) params.set("place", place);
  const text = params.toString();
  return text ? `#${text}` : "#";
}

export function isAltMissing(alt) {
  const text = String(alt ?? "").trim();
  if (text === "") return true;
  return text.toLowerCase().startsWith("todo");
}

export function filterPhotos(photos, state) {
  const q = String(state.q ?? "").trim().toLowerCase();
  const tag = String(state.tag ?? "");
  const place = String(state.place ?? "");
  return photos.filter((photo) => {
    if (tag && !photo.tags.some((item) => String(item.id) === tag)) return false;
    if (place && String(photo.place.id) !== place) return false;
    if (!q) return true;
    const parts = [
      photo.title,
      photo.filename,
      photo.altText,
      photo.caption,
      photo.place.name,
      ...photo.tags.map((item) => item.name),
    ];
    return parts.join("\n").toLowerCase().includes(q);
  });
}

export function mediaUrl(path, base) {
  const value = String(path ?? "");
  if (value === "") return "";
  if (/^https?:\/\//i.test(value)) return value;
  const root = String(base ?? "").replace(/\/$/, "");
  if (root === "") return value;
  return `${root}/${value.replace(/^\//, "")}`;
}
