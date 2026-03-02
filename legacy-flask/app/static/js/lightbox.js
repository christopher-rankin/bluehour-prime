(function () {
  const lightbox = document.getElementById("lightbox");
  if (!lightbox) {
    return;
  }

  const imageEl = document.getElementById("lightbox-image");
  const titleEl = document.getElementById("lightbox-title");
  const captionEl = document.getElementById("lightbox-caption");
  const downloadEl = document.getElementById("lightbox-download");
  const closeBtn = document.getElementById("lightbox-close");

  function closeLightbox() {
    lightbox.classList.add("hidden");
    lightbox.setAttribute("aria-hidden", "true");
    imageEl.src = "";
  }

  document.querySelectorAll(".lightbox-trigger").forEach((trigger) => {
    trigger.addEventListener("click", (event) => {
      event.preventDefault();
      imageEl.src = trigger.dataset.fullUrl;
      imageEl.alt = trigger.dataset.title || "";
      titleEl.textContent = trigger.dataset.title || "";
      captionEl.textContent = trigger.dataset.meta || "";
      downloadEl.href = trigger.dataset.downloadUrl || "#";
      lightbox.classList.remove("hidden");
      lightbox.setAttribute("aria-hidden", "false");
    });
  });

  closeBtn.addEventListener("click", closeLightbox);
  lightbox.addEventListener("click", (event) => {
    if (event.target === lightbox) {
      closeLightbox();
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      closeLightbox();
    }
  });
})();
