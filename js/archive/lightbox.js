// Native <dialog> traps focus and closes on Escape when opened with showModal().
// https://developer.mozilla.org/en-US/docs/Web/HTML/Element/dialog
// Arrow keys and the named buttons are the extra behaviour.
// https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/

export function createLightbox(dialog, parts) {
  let photos = [];
  let index = 0;
  let opener = null;

  function render() {
    const photo = photos[index];
    if (!photo) return;
    parts.title.textContent = photo.title;
    parts.image.src = photo.displaySrc;
    parts.image.alt = photo.altText || "";
    const position = `Photo ${index + 1} of ${photos.length}.`;
    const caption = photo.caption || "";
    parts.caption.textContent = `${position} ${caption}`;
    parts.status.textContent = `${position} ${photo.filename}. ${photo.altText}`;
  }

  function step(delta) {
    if (photos.length === 0) return;
    index = (index + delta + photos.length) % photos.length;
    render();
  }

  function show(nextPhotos, nextIndex, openerButton) {
    photos = nextPhotos;
    index = nextIndex;
    opener = openerButton;
    render();
    if (!dialog.open) dialog.showModal();
    parts.close.focus();
  }

  dialog.addEventListener("keydown", (event) => {
    if (event.key === "ArrowRight") {
      event.preventDefault();
      step(1);
    } else if (event.key === "ArrowLeft") {
      event.preventDefault();
      step(-1);
    } else if (event.key === "Escape") {
      event.preventDefault();
      dialog.close();
    }
  });

  dialog.addEventListener("close", () => {
    parts.image.removeAttribute("src");
    if (opener) opener.focus();
  });

  parts.close.addEventListener("click", () => dialog.close());
  parts.prev.addEventListener("click", () => step(-1));
  parts.next.addEventListener("click", () => step(1));

  return { show };
}
