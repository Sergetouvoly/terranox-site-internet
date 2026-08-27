/* ==========================================================================
   TERRANOX GROUPE — affichage des actualités (page d'accueil, liste, détail)
   Récupère /data/actualites.json (même origine, donc compatible avec la
   Content-Security-Policy stricte du site) et construit le DOM avec
   textContent uniquement : aucune donnée n'est jamais interprétée comme
   du HTML, ce qui exclut toute injection (XSS) via un contenu publié.
   ========================================================================== */
(function () {
  'use strict';

  function fmtDate(iso) {
    try {
      var d = new Date(String(iso) + 'T00:00:00');
      if (isNaN(d.getTime())) return iso;
      return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
    } catch (e) {
      return iso;
    }
  }

  function appendParagraphs(container, text) {
    String(text || '').split(/\n\s*\n/).forEach(function (block) {
      block = block.trim();
      if (!block) return;
      var p = document.createElement('p');
      p.textContent = block;
      container.appendChild(p);
    });
  }

  function loadNews() {
    return fetch('data/actualites.json', { headers: { Accept: 'application/json' } })
      .then(function (r) {
        if (!r.ok) throw new Error('http ' + r.status);
        return r.json();
      })
      .then(function (data) { return Array.isArray(data) ? data : []; })
      .catch(function () { return []; });
  }

  function newsCard(it) {
    var card = document.createElement('article');
    card.className = 'news-card reveal';

    var link = document.createElement('a');
    link.className = 'news-card-link';
    link.href = 'actualite.html?a=' + encodeURIComponent(it.slug || it.id || '');

    if (it.image) {
      var img = document.createElement('img');
      img.src = it.image;
      img.alt = '';
      img.loading = 'lazy';
      link.appendChild(img);
    }

    var body = document.createElement('div');
    body.className = 'news-card-body';

    var date = document.createElement('span');
    date.className = 'news-date';
    date.textContent = fmtDate(it.date);

    var h3 = document.createElement('h3');
    h3.textContent = it.title || '';

    var p = document.createElement('p');
    p.textContent = it.excerpt || '';

    var more = document.createElement('span');
    more.className = 'news-more';
    more.textContent = 'Lire la suite →';

    body.appendChild(date);
    body.appendChild(h3);
    body.appendChild(p);
    body.appendChild(more);
    link.appendChild(body);
    card.appendChild(link);
    return card;
  }

  /* --- Bandeau "dernières actualités" sur la page d'accueil --- */
  var teaserSection = document.getElementById('news-teaser-section');
  var teaserGrid = document.getElementById('news-teaser');
  if (teaserSection && teaserGrid) {
    loadNews().then(function (items) {
      if (!items.length) {
        teaserSection.hidden = true;
        return;
      }
      items.slice(0, 3).forEach(function (it) { teaserGrid.appendChild(newsCard(it)); });
      teaserSection.hidden = false;
      if (window.TerranoxRevealObserve) window.TerranoxRevealObserve(teaserGrid.querySelectorAll('.reveal'));
    });
  }

  /* --- Page liste complète (actualites.html) --- */
  var listGrid = document.getElementById('news-list');
  var listEmpty = document.getElementById('news-empty');
  if (listGrid) {
    loadNews().then(function (items) {
      if (!items.length) {
        if (listEmpty) listEmpty.hidden = false;
        return;
      }
      items.forEach(function (it) { listGrid.appendChild(newsCard(it)); });
      if (window.TerranoxRevealObserve) window.TerranoxRevealObserve(listGrid.querySelectorAll('.reveal'));
    });
  }

  /* --- Page détail (actualite.html?a=slug) --- */
  var detailRoot = document.getElementById('news-detail');
  if (detailRoot) {
    var params = new URLSearchParams(window.location.search);
    var key = params.get('a') || '';

    loadNews().then(function (items) {
      var it = items.find(function (x) { return x.slug === key || x.id === key; });
      var notFound = document.getElementById('news-not-found');

      if (!it) {
        detailRoot.hidden = true;
        if (notFound) notFound.hidden = false;
        return;
      }

      document.title = it.title + ' — TERRANOX GROUPE';
      var metaDesc = document.querySelector('meta[name=description]');
      if (metaDesc && it.excerpt) metaDesc.setAttribute('content', it.excerpt);

      var dateEl = document.getElementById('news-detail-date');
      var titleEl = document.getElementById('news-detail-title');
      var imgEl = document.getElementById('news-detail-image');
      var bodyEl = document.getElementById('news-detail-body');

      if (dateEl) dateEl.textContent = fmtDate(it.date);
      if (titleEl) titleEl.textContent = it.title || '';
      if (imgEl) {
        if (it.image) {
          imgEl.src = it.image;
          imgEl.alt = '';
          imgEl.hidden = false;
        } else {
          imgEl.hidden = true;
        }
      }
      if (bodyEl) appendParagraphs(bodyEl, it.body || it.excerpt || '');
    });
  }
})();
