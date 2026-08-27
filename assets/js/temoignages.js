/* ==========================================================================
   TERRANOX GROUPE — section "Ils nous font confiance" (témoignages)
   Reste totalement masquée (hidden) tant qu'aucun témoignage n'est publié.
   Récupère /data/temoignages.json (même origine) et construit le DOM avec
   textContent uniquement (jamais d'injection HTML).
   ========================================================================== */
(function () {
  'use strict';

  var section = document.getElementById('temoignages-section');
  var grid = document.getElementById('temoignages-grid');
  if (!section || !grid) return;

  fetch('data/temoignages.json', { headers: { Accept: 'application/json' } })
    .then(function (r) {
      if (!r.ok) throw new Error('http ' + r.status);
      return r.json();
    })
    .then(function (data) { return Array.isArray(data) ? data : []; })
    .catch(function () { return []; })
    .then(function (items) {
      if (!items.length) {
        section.hidden = true;
        return;
      }
      items.forEach(function (it) {
        var card = document.createElement('figure');
        card.className = 'testi-card reveal';

        var quote = document.createElement('blockquote');
        quote.textContent = it.quote || '';
        card.appendChild(quote);

        var cap = document.createElement('figcaption');
        var name = document.createElement('span');
        name.className = 'testi-name';
        name.textContent = it.name || '';
        cap.appendChild(name);
        if (it.role) {
          var role = document.createElement('span');
          role.className = 'testi-role';
          role.textContent = it.role;
          cap.appendChild(role);
        }
        card.appendChild(cap);

        grid.appendChild(card);
      });
      section.hidden = false;
      if (window.TerranoxRevealObserve) window.TerranoxRevealObserve(grid.querySelectorAll('.reveal'));
    });
})();
