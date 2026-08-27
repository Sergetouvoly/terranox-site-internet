/* ==========================================================================
   TERRANOX GROUPE — galerie photos (récupère /data/realisations.json,
   même origine, DOM construit avec textContent uniquement).
   ========================================================================== */
(function () {
  'use strict';

  var grid = document.getElementById('gallery-grid');
  var empty = document.getElementById('gallery-empty');
  if (!grid) return;

  var lightbox = document.getElementById('lightbox');
  var lightboxImg = document.getElementById('lightbox-img');
  var lightboxCap = document.getElementById('lightbox-caption');
  var lightboxClose = document.getElementById('lightbox-close');

  function openLightbox(src, caption) {
    if (!lightbox || !lightboxImg) return;
    lightboxImg.src = src;
    lightboxImg.alt = caption || '';
    if (lightboxCap) lightboxCap.textContent = caption || '';
    lightbox.classList.add('show');
    document.body.classList.add('lock-scroll');
  }

  function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.remove('show');
    document.body.classList.remove('lock-scroll');
    if (lightboxImg) lightboxImg.src = '';
  }

  if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
  if (lightbox) {
    lightbox.addEventListener('click', function (ev) {
      if (ev.target === lightbox) closeLightbox();
    });
  }
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') closeLightbox();
  });

  fetch('data/realisations.json', { headers: { Accept: 'application/json' } })
    .then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return r.json();
    })
    .then(function (data) { return Array.isArray(data) ? data : []; })
    .catch(function () { return []; })
    .then(function (items) {
      if (!items.length) {
        if (empty) empty.hidden = false;
        return;
      }
      if (empty) empty.hidden = true;
      items.forEach(function (it) {
        var fig = document.createElement('figure');
        fig.className = 'gallery-item reveal';

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'gallery-thumb';
        btn.setAttribute('aria-label', it.caption || 'Voir la photo en grand');

        var img = document.createElement('img');
        img.src = it.image;
        img.alt = '';
        img.loading = 'lazy';
        btn.appendChild(img);

        btn.addEventListener('click', function () {
          openLightbox(it.image, it.caption || '');
        });

        fig.appendChild(btn);

        if (it.caption || it.category) {
          var cap = document.createElement('figcaption');
          if (it.category) {
            var tag = document.createElement('span');
            tag.className = 'gallery-tag';
            tag.textContent = it.category;
            cap.appendChild(tag);
          }
          if (it.caption) {
            var txt = document.createElement('span');
            txt.textContent = it.caption;
            cap.appendChild(txt);
          }
          fig.appendChild(cap);
        }

        grid.appendChild(fig);
      });
      if (window.TerranoxRevealObserve) window.TerranoxRevealObserve(grid.querySelectorAll('.reveal'));
    });
})();
