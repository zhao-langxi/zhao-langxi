-- Tables used by the PHP app. They are not part of the photo model.
-- login_attempts is a rate-limit log. admin_auth stores one password hash.
-- The hash is created at runtime from ADMIN_PASSWORD. It is not in git.

CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY,
  ip TEXT NOT NULL,
  attempted_at TEXT NOT NULL DEFAULT (datetime('now')),
  CHECK (length(ip) BETWEEN 1 AND 64)
) STRICT;

CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_time
  ON login_attempts (ip, attempted_at);

CREATE TABLE IF NOT EXISTS admin_auth (
  id INTEGER PRIMARY KEY CHECK (id = 1),
  password_hash TEXT NOT NULL,
  CHECK (length(password_hash) >= 20)
) STRICT;
