// Empty string means "same origin".
// GitHub Pages has no PHP, so the gallery then uses data/photos.json.
// TODO: after a PHP host exists, set this to that origin with no trailing slash.
// Example: "https://archive.example.com"
// Also add that origin to connect-src in the Content-Security-Policy meta tag.
export const apiBase = "";
