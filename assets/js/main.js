/* ==========================================================================
   TERRANOX GROUPE — script principal
   Fichier externe (et non un <script> inline) afin de permettre une
   Content-Security-Policy stricte : script-src 'self', sans 'unsafe-inline'.
   Aucune donnée saisie par l'utilisateur n'est jamais injectée via
   innerHTML : on utilise systématiquement textContent pour éviter toute
   possibilité d'injection DOM (XSS).
   ========================================================================== */
(function () {
  'use strict';

  /* ---------- Formulaire de contact : à renseigner après inscription
     gratuite sur https://web3forms.com avec l'adresse
     serviceadministratif@terranoxgroupe.com. Voir README.md. ---------- */
  var WEB3FORMS_ACCESS_KEY = 'REMPLACER_PAR_VOTRE_CLE_WEB3FORMS';
  var WEB3FORMS_ENDPOINT = 'https://api.web3forms.com/submit';

  /* ---------- Compteur de visites interne (voir track.php) ----------
     Pas de cookie, pas d'identifiant, rien envoyé à un tiers : une simple
     page + date, comptée côté serveur, consultable uniquement dans
     l'administration. */
  try {
    var pageName = (location.pathname.split('/').pop() || 'index.html');
    fetch('track.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ page: pageName }),
      keepalive: true
    }).catch(function () {});
  } catch (e) {}

  /* ---------- Barre de progression + rétrécissement de l'en-tête ---------- */
  var hdr = document.getElementById('hdr');
  var progress = document.getElementById('progress');
  var totop = document.getElementById('totop');

  var lastPw = -1;
  function onScroll() {
    if (hdr) hdr.classList.toggle('shrink', window.scrollY > 40);
    var h = document.documentElement;
    var max = h.scrollHeight - h.clientHeight;
    var pct = max > 0 ? (h.scrollTop / max) * 100 : 0;
    if (progress) {
      // Classe .pw-N (0..100) plutôt que style.width : la CSP interdit
      // toute mutation de style inline, y compris via l'API JS .style.
      var step = Math.max(0, Math.min(100, Math.round(pct)));
      if (step !== lastPw) {
        progress.className = 'pw-' + step;
        lastPw = step;
      }
    }
    if (totop) totop.classList.toggle('show', window.scrollY > 600);
  }
  addEventListener('scroll', onScroll, { passive: true });

  /* ---------- Menu mobile ---------- */
  var nav = document.getElementById('nav');
  var menuBtn = document.getElementById('menuBtn');
  if (menuBtn && nav) {
    menuBtn.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { nav.classList.remove('open'); });
    });
  }

  if (totop) {
    totop.addEventListener('click', function () {
      scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ---------- Animations au scroll ---------- */
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add('in');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });
  document.querySelectorAll('.reveal').forEach(function (el, i) {
    // Classe .reveal-d0/1/2 plutôt que style.transitionDelay : voir la note
    // sur la CSP dans le commentaire d'en-tête de ce fichier.
    el.classList.add('reveal-d' + (i % 3));
    io.observe(el);
  });

  /* Permet aux scripts chargés dynamiquement (actualites.js, galerie.js)
     d'enregistrer de nouveaux éléments .reveal insérés après coup. */
  window.TerranoxRevealObserve = function (nodeList) {
    Array.prototype.forEach.call(nodeList, function (el, i) {
      el.classList.add('reveal-d' + (i % 3));
      io.observe(el);
    });
  };

  /* ---------- Compteurs animés ---------- */
  var cio = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        count(entry.target);
        cio.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  document.querySelectorAll('.num[data-target]').forEach(function (el) { cio.observe(el); });

  function count(el) {
    var target = +el.dataset.target;
    var duration = 1400;
    var start = performance.now();
    function frame(now) {
      var p = Math.min((now - start) / duration, 1);
      el.textContent = Math.floor(p * target);
      if (p < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  /* ---------- Sélecteur de langue FR / EN ---------- */
  var LANG = 'fr';
  var T = {
    titleFr: "TERRANOX GROUPE — Ingénierie · Structures · Travaux · Formation",
    titleEn: "TERRANOX GROUPE — Engineering · Structures · Works · Training",
    descFr: "TERRANOX GROUPE — bureau d'ingénierie et de construction à Abidjan. Structures, travaux, maîtrise d'œuvre et formation. Demandez votre devis gratuit.",
    descEn: "TERRANOX GROUPE — engineering and construction firm in Abidjan. Structures, works, project management and training. Request your free quote."
  };

  /* Le titre/description dynamiques ne concernent que la page d'accueil
     (seule page bilingue avec un sélecteur de langue) : sur les autres
     pages (actualités, galerie, mentions légales…), qui ont chacune leur
     propre <title> et <meta name=description>, on ne doit surtout pas
     les écraser avec ceux de l'accueil. */
  var isHomepage = !!document.querySelector('.langsw');

  function setLang(L) {
    LANG = L;
    document.body.classList.toggle('lang-en', L === 'en');
    document.documentElement.lang = L;
    if (isHomepage) {
      document.title = L === 'en' ? T.titleEn : T.titleFr;
      var m = document.querySelector('meta[name=description]');
      if (m) m.setAttribute('content', L === 'en' ? T.descEn : T.descFr);
    }
    document.querySelectorAll('.i18n-select option').forEach(function (opt) {
      var text = L === 'en' ? opt.getAttribute('data-en') : opt.getAttribute('data-fr');
      if (text) opt.textContent = text;
    });
    document.querySelectorAll('[data-ph-fr]').forEach(function (el) {
      el.placeholder = L === 'en' ? el.getAttribute('data-ph-en') : el.getAttribute('data-ph-fr');
    });
    document.querySelectorAll('.langbtn').forEach(function (b) {
      b.classList.toggle('on', b.getAttribute('data-l') === L);
    });
  }
  document.querySelectorAll('.langbtn').forEach(function (b) {
    b.addEventListener('click', function () {
      setLang(b.getAttribute('data-l'));
      if (nav) nav.classList.remove('open');
    });
  });
  setLang('fr');

  /* ---------- Formulaire de contact sécurisé ----------
     - honeypot (champ piège invisible) contre les robots basiques
     - anti double-soumission (bouton désactivé pendant l'envoi)
     - délai minimal avant envoi (un formulaire rempli en < 2s est
       presque toujours un robot)
     - aucune donnée n'est injectée en HTML (textContent uniquement)
     - la clé Web3Forms est publique par conception (elle ne donne accès
       qu'à l'envoi vers l'adresse configurée sur web3forms.com, jamais
       à la lecture d'autres données) */
  var form = document.getElementById('cform');
  if (form) {
    var loadedAt = Date.now();
    var statusEl = document.getElementById('form-status');
    var submitBtn = form.querySelector('button[type=submit]');

    function showStatus(kind, textFr, textEn) {
      if (!statusEl) return;
      statusEl.textContent = LANG === 'en' ? textEn : textFr;
      statusEl.className = 'form-status show ' + kind;
    }

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var f = form.elements;
      var en = LANG === 'en';

      /* piège à robots : si le champ caché est rempli, on abandonne
         silencieusement sans jamais indiquer au robot que sa requête a
         été détectée */
      if (f.botcheck && f.botcheck.value) {
        return;
      }

      /* anti-spam basique : rejette les envois trop rapides */
      if (Date.now() - loadedAt < 1500) {
        showStatus('err',
          'Veuillez patienter quelques instants avant d\'envoyer le formulaire.',
          'Please wait a moment before sending the form.');
        return;
      }

      if (!form.reportValidity()) return;

      if (WEB3FORMS_ACCESS_KEY.indexOf('REMPLACER_PAR') === 0) {
        showStatus('err',
          'Le formulaire n\'est pas encore configuré (clé Web3Forms manquante). Merci de nous contacter par e-mail (servicecommercial@terranoxgroupe.com) ou téléphone.',
          'The form is not yet configured (missing Web3Forms key). Please contact us by email (servicecommercial@terranoxgroupe.com) or phone.');
        return;
      }

      var typeProjet = (f.type_projet && f.type_projet.value) || '';
      var delai = (f.delai && f.delai.value) || '';
      var subject = (en ? '[Website] ' : '[Site web] ') + (typeProjet || (en ? 'Contact request' : 'Demande de contact'));
      var messageParts = [];
      if (typeProjet) messageParts.push((en ? 'Project type: ' : 'Type de projet : ') + typeProjet);
      if (delai) messageParts.push((en ? 'Desired timeline: ' : 'Délai souhaité : ') + delai);
      messageParts.push('');
      messageParts.push(f.msg.value);

      var payload = {
        access_key: WEB3FORMS_ACCESS_KEY,
        subject: subject,
        from_name: f.nom.value,
        name: f.nom.value,
        email: f.email.value,
        message: messageParts.join('\n'),
        botcheck: ''
      };

      if (submitBtn) submitBtn.setAttribute('disabled', 'disabled');
      showStatus('ok',
        'Envoi en cours…',
        'Sending…');

      fetch(WEB3FORMS_ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload)
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.success) {
            showStatus('ok',
              'Merci ' + f.nom.value + ' ! Votre message a bien été envoyé, nous revenons vers vous rapidement.',
              'Thank you ' + f.nom.value + '! Your message has been sent, we will get back to you shortly.');
            form.reset();
          } else {
            showStatus('err',
              'L\'envoi a échoué. Merci de réessayer ou de nous écrire directement à servicecommercial@terranoxgroupe.com.',
              'Sending failed. Please try again or email us directly at servicecommercial@terranoxgroupe.com.');
          }
        })
        .catch(function () {
          showStatus('err',
            'Une erreur réseau est survenue. Merci de réessayer ou de nous écrire directement à servicecommercial@terranoxgroupe.com.',
            'A network error occurred. Please try again or email us directly at servicecommercial@terranoxgroupe.com.');
        })
        .finally(function () {
          if (submitBtn) submitBtn.removeAttribute('disabled');
        });
    });
  }
})();
