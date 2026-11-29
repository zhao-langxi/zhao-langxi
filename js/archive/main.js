import { apiFetch } from "./api.js";
import { buildHash, filterPhotos, mediaUrl, parseHash } from "./filter.js";
import { createLightbox } from "./lightbox.js";
import { apiBase } from "../config.js";

const status = document.querySelector("#status");
const modeNote = document.querySelector("#mode-note");
const gallery = document.querySelector("#gallery");
const empty = document.querySelector("#empty");
const form = document.querySelector("#filters");
const qInput = document.querySelector("#q");
const placeSelect = document.querySelector("#place");
const tagSelect = document.querySelector("#tag");
const dialog = document.querySelector("#lightbox");

const lightbox = createLightbox(dialog, {
  title: document.querySelector("#lb-title"),
  image: document.querySelector("#lb-img"),
  caption: document.querySelector("#lb-text"),
  status: document.querySelector("#lb-status"),
  close: document.querySelector("#lb-close"),
  prev: document.querySelector("#lb-prev"),
  next: document.querySelector("#lb-next"),
});

let catalogue = [];
let mode = "static";

function say(message) {
  status.textContent = message;
}

function fillSelect(select, rows, anyLabel) {
  const current = select.value;
  select.replaceChildren();
  const any = document.createElement("option");
  any.value = "";
  any.textContent = anyLabel;
  select.append(any);
  for (const row of rows) {
    const option = document.createElement("option");
    option.value = String(row.id);
    option.textContent = row.name;
    select.append(option);
  }
  select.value = [...select.options].some((option) => option.value === current) ? current : "";
}

function stateFromForm() {
  return {
    q: qInput.value,
    tag: tagSelect.value,
    place: placeSelect.value,
  };
}

function applyHash() {
  const state = parseHash(location.hash);
  qInput.value = state.q;
  placeSelect.value = [...placeSelect.options].some((option) => option.value === state.place) ? state.place : "";
  tagSelect.value = [...tagSelect.options].some((option) => option.value === state.tag) ? state.tag : "";
}

function writeHash() {
  const next = buildHash(stateFromForm());
  const url = new URL(location.href);
  url.hash = next === "#" ? "" : next;
  history.replaceState(null, "", url);
}

function visiblePhotos() {
  return filterPhotos(catalogue, stateFromForm());
}

function render() {
  const photos = visiblePhotos();
  gallery.replaceChildren();
  gallery.setAttribute("aria-busy", "false");
  empty.hidden = photos.length !== 0;
  for (const photo of photos) {
    gallery.append(photoCard(photo, photos));
  }
  const noun = photos.length === 1 ? "photo" : "photos";
  say(`Showing ${photos.length} ${noun}.`);
}

function photoCard(photo, photos) {
  const figure = document.createElement("figure");
  const button = document.createElement("button");
  button.type = "button";
  button.className = "shot";
  button.setAttribute("aria-label", `${photo.filename}. ${photo.title}. ${photo.altText}`);
  const picture = document.createElement("picture");
  if (photo.displayWebp) {
    const source = document.createElement("source");
    source.type = "image/webp";
    source.srcset = photo.displayWebp;
    picture.append(source);
  }
  const image = document.createElement("img");
  image.src = photo.displaySrc;
  image.alt = photo.altText || "";
  image.loading = "lazy";
  if (photo.width) image.width = photo.width;
  if (photo.height) image.height = photo.height;
  picture.append(image);
  button.append(picture);
  button.addEventListener("click", () => {
    const index = photos.findIndex((item) => item.id === photo.id);
    lightbox.show(photos, index, button);
  });

  const caption = document.createElement("figcaption");
  if (photo.altMissing) {
    const badge = document.createElement("span");
    badge.className = "badge";
    badge.textContent = "Alt text not written yet";
    caption.append(badge);
  }
  const title = document.createElement("span");
  title.className = "shot-title";
  title.textContent = photo.title;
  const file = document.createElement("span");
  file.className = "shot-file";
  file.textContent = photo.filename;
  caption.append(title, file);
  figure.append(button, caption);
  return figure;
}

function withDisplay(photo) {
  const base = mode === "api" ? apiBase : "";
  return {
    ...photo,
    displaySrc: mediaUrl(photo.src, base),
    displayWebp: mediaUrl(photo.webp, base),
  };
}

async function loadCatalogue() {
  try {
    const meta = await apiFetch("/api/meta");
    const photos = await apiFetch("/api/photos");
    if (!meta.ok || !photos.ok || !Array.isArray(photos.data.photos)) {
      throw new Error("API unavailable");
    }
    mode = "api";
    modeNote.textContent = "Loaded from the PHP archive on this origin. Placeholder titles and alt text are still TODO.";
    return {
      places: meta.data.places || [],
      tags: meta.data.tags || [],
      photos: photos.data.photos,
    };
  } catch {
    const response = await fetch("data/photos.json");
    if (!response.ok) {
      throw new Error("missing static file");
    }
    const data = await response.json();
    mode = "static";
    modeNote.textContent = "Showing the static copy in this site. The PHP archive is not running here, so search works and saving captions does not. Run it locally with php -S localhost:8000 archive-api/router.php.";
    return data;
  }
}

form.addEventListener("submit", (event) => event.preventDefault());
form.addEventListener("input", () => {
  writeHash();
  render();
});
form.addEventListener("change", () => {
  writeHash();
  render();
});
window.addEventListener("hashchange", () => {
  applyHash();
  render();
});

say("Loading the archive.");
gallery.setAttribute("aria-busy", "true");

loadCatalogue()
  .then((data) => {
    catalogue = (data.photos || []).map(withDisplay);
    fillSelect(placeSelect, data.places || [], "Any place");
    fillSelect(tagSelect, data.tags || [], "Any tag");
    applyHash();
    render();
  })
  .catch(() => {
    gallery.setAttribute("aria-busy", "false");
    modeNote.textContent = "";
    say("The archive could not be loaded.");
  });
