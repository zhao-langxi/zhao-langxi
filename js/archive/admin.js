import { apiFetch } from "./api.js";

const status = document.querySelector("#status");
const signedOut = document.querySelector("#signed-out");
const signedIn = document.querySelector("#signed-in");
const loginForm = document.querySelector("#login-form");
const password = document.querySelector("#password");
const tableBody = document.querySelector("#missing-body");
const empty = document.querySelector("#missing-empty");
const editor = document.querySelector("#editor");
const title = document.querySelector("#title");
const altText = document.querySelector("#alt-text");
const caption = document.querySelector("#caption");
const tagsBox = document.querySelector("#tags");
const titleError = document.querySelector("#title-error");
const altError = document.querySelector("#alt-error");
const captionError = document.querySelector("#caption-error");
const saveButton = document.querySelector("#save");

let token = "";
let tags = [];
let currentId = 0;
let busy = false;

function say(message) {
  status.textContent = message;
}

function setBusy(next) {
  busy = next;
  saveButton.disabled = next;
  loginForm.querySelector("button").disabled = next;
}

function showError(input, errorEl, message) {
  errorEl.textContent = message;
  input.setAttribute("aria-invalid", message ? "true" : "false");
}

function clearErrors() {
  showError(title, titleError, "");
  showError(altText, altError, "");
  showError(caption, captionError, "");
}

function clientErrors() {
  const errors = {};
  const titleValue = title.value.trim();
  if (titleValue === "") errors.title = "Write a title.";
  else if (titleValue.length > 120) errors.title = "Use at most 120 characters.";
  if (altText.value.trim().length > 300) errors.alt = "Use at most 300 characters.";
  if (caption.value.trim().length > 300) errors.caption = "Use at most 300 characters.";
  return errors;
}

function selectedTagIds() {
  return [...tagsBox.querySelectorAll("input:checked")].map((input) => Number(input.value));
}

function renderTags(selected) {
  tagsBox.replaceChildren();
  if (tags.length === 0) {
    const none = document.createElement("p");
    none.textContent = "No tags in the archive yet.";
    tagsBox.append(none);
    return;
  }
  for (const tag of tags) {
    const label = document.createElement("label");
    const input = document.createElement("input");
    input.type = "checkbox";
    input.value = String(tag.id);
    input.checked = selected.includes(tag.id);
    label.append(input, document.createTextNode(` ${tag.name}`));
    tagsBox.append(label);
  }
}

function renderMissing(rows) {
  tableBody.replaceChildren();
  empty.hidden = rows.length !== 0;
  for (const row of rows) {
    const tr = document.createElement("tr");
    const file = document.createElement("td");
    file.textContent = row.filename;
    const titleCell = document.createElement("td");
    titleCell.textContent = row.title;
    const altCell = document.createElement("td");
    altCell.textContent = row.altText === "" ? "(empty)" : row.altText;
    const action = document.createElement("td");
    const button = document.createElement("button");
    button.type = "button";
    button.className = "btn btn-ghost";
    button.textContent = `Edit ${row.filename}`;
    button.addEventListener("click", () => loadPhoto(row.id));
    action.append(button);
    tr.append(file, titleCell, altCell, action);
    tableBody.append(tr);
  }
}

async function refreshSession() {
  const result = await apiFetch("/api/session");
  if (!result.ok) throw new Error("no session");
  token = result.data.csrfToken || "";
  return result.data;
}

async function refreshMissing() {
  const result = await apiFetch("/api/admin/missing-alt");
  if (!result.ok) {
    say(result.data.error || "The placeholder list could not be loaded.");
    return;
  }
  renderMissing(result.data.photos || []);
}

async function loadPhoto(id) {
  const result = await apiFetch(`/api/photos/${id}`);
  if (!result.ok) {
    say(result.data.error || "That photo could not be loaded.");
    return;
  }
  const photo = result.data.photo;
  currentId = photo.id;
  title.value = photo.title;
  altText.value = photo.altText;
  caption.value = photo.caption;
  renderTags(photo.tags.map((tag) => tag.id));
  clearErrors();
  editor.hidden = false;
  title.focus();
  say(`Editing ${photo.filename}.`);
}

async function boot() {
  say("Loading the editor.");
  try {
    const session = await refreshSession();
    if (!session.adminConfigured) {
      signedOut.hidden = false;
      say("Set ADMIN_PASSWORD in archive-api/.env and restart the PHP server.");
      return;
    }
    if (session.authenticated) {
      await showEditor();
    } else {
      signedOut.hidden = false;
      say("Sign in to edit placeholder titles and alt text.");
    }
  } catch {
    say("The PHP archive is not running. From the repo root: php -S localhost:8000 archive-api/router.php");
  }
}

async function showEditor() {
  signedOut.hidden = true;
  signedIn.hidden = false;
  const meta = await apiFetch("/api/meta");
  tags = meta.ok ? meta.data.tags || [] : [];
  await refreshMissing();
  say("Signed in. Rows below still have placeholder alt text.");
}

loginForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (busy) return;
  setBusy(true);
  say("Checking the password.");
  const result = await apiFetch("/api/login", {
    method: "POST",
    token,
    body: { password: password.value },
  });
  setBusy(false);
  if (!result.ok) {
    say(result.data.error || "Sign-in failed.");
    password.focus();
    return;
  }
  token = result.data.csrfToken || token;
  password.value = "";
  await showEditor();
});

document.querySelector("#sign-out").addEventListener("click", async () => {
  const result = await apiFetch("/api/logout", { method: "POST", token, body: {} });
  if (result.ok) token = result.data.csrfToken || "";
  signedIn.hidden = true;
  signedOut.hidden = false;
  editor.hidden = true;
  say("Signed out.");
});

document.querySelector("#editor-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  if (busy || currentId === 0) return;
  const errors = clientErrors();
  showError(title, titleError, errors.title || "");
  showError(altText, altError, errors.alt || "");
  showError(caption, captionError, errors.caption || "");
  if (errors.title || errors.alt || errors.caption) {
    say("Check the highlighted fields.");
    return;
  }
  setBusy(true);
  say("Saving.");
  const result = await apiFetch(`/api/photos/${currentId}`, {
    method: "PATCH",
    token,
    body: {
      title: title.value.trim(),
      altText: altText.value.trim(),
      caption: caption.value.trim(),
      tagIds: selectedTagIds(),
    },
  });
  setBusy(false);
  if (!result.ok) {
    const fields = result.data.fields || {};
    showError(title, titleError, fields.title || "");
    showError(altText, altError, fields.altText || "");
    showError(caption, captionError, fields.caption || "");
    say(result.data.error || "The photo could not be saved.");
    return;
  }
  const photo = result.data.photo;
  title.value = photo.title;
  altText.value = photo.altText;
  caption.value = photo.caption;
  await refreshMissing();
  say(photo.altMissing
    ? `Saved ${photo.filename}. The alt text is still a placeholder.`
    : `Saved ${photo.filename}. It is no longer in the placeholder list.`);
});

boot();
