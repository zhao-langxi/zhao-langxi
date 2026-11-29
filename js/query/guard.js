// Friendly check before a query reaches SQLite.
// The real lock is PRAGMA query_only, tested in data/tests/run.sh.
// https://www.sqlite.org/pragma.html#pragma_query_only

const BANNED = /\b(insert|update|delete|drop|alter|attach|detach|pragma|replace|create|vacuum|reindex|begin|commit|rollback|savepoint|release)\b/i;

export function readOnlyError(sql) {
  const trimmed = String(sql ?? "").trim();
  if (trimmed === "") {
    return "Write a SELECT query first.";
  }
  const one = trimmed.replace(/;\s*$/, "");
  if (one.includes(";")) {
    return "Run one statement at a time.";
  }
  const first = one.match(/^[a-z]+/i);
  if (!first || !/^(select|with)$/i.test(first[0])) {
    return "This page only runs SELECT queries.";
  }
  if (BANNED.test(one)) {
    return "This page only runs SELECT queries.";
  }
  return "";
}

export function friendlySqlError(error) {
  const message = String(error && error.message ? error.message : error);
  if (/readonly/i.test(message)) {
    return "This page only runs SELECT queries.";
  }
  return `SQLite said: ${message}`;
}
