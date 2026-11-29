import { friendlySqlError, readOnlyError } from "./guard.js";
import { samples } from "./samples.js";

// sql-wasm.js is loaded as a classic script, which sets initSqlJs.
// locateFile tells it where the self-hosted wasm file is.
// https://sql.js.org/documentation/

const form = document.querySelector("#query-form");
const sqlInput = document.querySelector("#sql");
const status = document.querySelector("#query-status");
const result = document.querySelector("#query-result");
const samplesBox = document.querySelector("#samples");
const runButton = document.querySelector("#run");

let database = null;

function say(message) {
  status.textContent = message;
}

function renderTable(columns, values) {
  const wrap = document.createElement("div");
  wrap.className = "table-wrap";
  const table = document.createElement("table");
  table.className = "data-table";
  const caption = document.createElement("caption");
  const noun = values.length === 1 ? "row" : "rows";
  caption.textContent = `Query results, ${values.length} ${noun}`;
  const thead = document.createElement("thead");
  const headRow = document.createElement("tr");
  for (const column of columns) {
    const th = document.createElement("th");
    th.scope = "col";
    th.textContent = column;
    headRow.append(th);
  }
  thead.append(headRow);
  const tbody = document.createElement("tbody");
  for (const row of values) {
    const tr = document.createElement("tr");
    for (const cell of row) {
      const td = document.createElement("td");
      td.textContent = cell === null ? "" : String(cell);
      tr.append(td);
    }
    tbody.append(tr);
  }
  table.append(caption, thead, tbody);
  wrap.append(table);
  result.replaceChildren(wrap);
}

function runQuery(sql) {
  const problem = readOnlyError(sql);
  if (problem) {
    result.replaceChildren();
    say(problem);
    return;
  }
  if (!database) {
    say("The database is not loaded yet.");
    return;
  }
  try {
    const sets = database.exec(sql);
    if (!sets.length || !sets[0].values.length) {
      result.replaceChildren();
      say("That query returned no rows.");
      return;
    }
    const shown = sets[0].values.slice(0, 100);
    renderTable(sets[0].columns, shown);
    const extra = sets[0].values.length > shown.length ? " Showing the first 100." : "";
    const noun = sets[0].values.length === 1 ? "row" : "rows";
    say(`${sets[0].values.length} ${noun}.${extra}`);
  } catch (error) {
    result.replaceChildren();
    say(friendlySqlError(error));
  }
}

for (const sample of samples) {
  const button = document.createElement("button");
  button.type = "button";
  button.className = "btn btn-ghost";
  button.textContent = sample.label;
  button.addEventListener("click", () => {
    sqlInput.value = sample.sql;
    runQuery(sample.sql);
    sqlInput.focus();
  });
  samplesBox.append(button);
}

form.addEventListener("submit", (event) => {
  event.preventDefault();
  runQuery(sqlInput.value);
});

say("Loading the database.");
runButton.disabled = true;

const wasmSql = globalThis.initSqlJs;
if (typeof wasmSql !== "function") {
  say("The SQL library did not load.");
} else {
  wasmSql({
    locateFile: (file) => `js/vendor/${file}`,
  })
    .then(async (SQL) => {
      const response = await fetch("data/archive.db");
      if (!response.ok) throw new Error("The database file is missing.");
      const bytes = new Uint8Array(await response.arrayBuffer());
      database = new SQL.Database(bytes);
      database.run("PRAGMA query_only = ON");
      runButton.disabled = false;
      say("Database loaded. Run a SELECT, or use a sample.");
    })
    .catch((error) => {
      say(error && error.message ? error.message : "The database could not be loaded.");
    });
}
