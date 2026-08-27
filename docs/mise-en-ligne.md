# Spec — Mise en ligne du site TERRANOX GROUPE

> **But de ce document.** Suivre tout ce qui reste à faire pour passer le site
> vitrine `site-internet/` de « prêt techniquement » à « en ligne et
> fonctionnel » sur `https://terranoxgroupe.com` (hébergement LWS mutualisé).
>
> Le *comment déployer* détaillé est dans [`../README.md`](../README.md) (§2, §3,
> §4, §9, §10). Ce document est la **liste de tâches** avec priorités, responsable
> et statut — à cocher au fur et à mesure.
>
> Dernière mise à jour : 2026-08-27.

---

## 1. Contexte

- Site public : HTML/CSS/JS **statique** (aucune dépendance, aucune base de données).
- Administration `/admin/` : **PHP** (fichiers JSON à plat), pour publier
  actualités / photos / témoignages sans toucher au code.
- Cible : hébergement **LWS mutualisé**, déploiement **manuel par FTP** vers `www/`.
- Git (`Sergetouvoly/terranox-site-internet`, privé) sert d'historique et de
  sauvegarde — il ne déploie rien automatiquement.

Un objectif plus large existe (conteneurisation Docker + CI/CD des deux projets
Terranox) : **hors périmètre de ce document**, qui vise la mise en ligne
immédiate sur LWS.

---

## 2. État — déjà prêt (aucune action)

| Domaine | Détail |
|---|---|
| Sécurité serveur | `.htaccess` complet : HTTPS forcé + domaine canonique sans `www`, HSTS (2 ans, preload), CSP stricte (`script-src 'self'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP/CORP, blocage d'exécution des scripts serveur hors `/admin/`, blocage des fichiers sensibles, pas de listing de répertoire, pages d'erreur 404/500, compression, cache long des assets. Toutes les directives sont sous `<IfModule>`. |
| Sécurité admin | Mot de passe haché bcrypt, verrouillage après 5 échecs (5 min / IP), jeton anti-CSRF sur chaque formulaire, session `HttpOnly` + `Secure` + `SameSite=Strict` + expiration 2 h, `.htaccess` dédié bloquant l'accès web à `admin/data/` et à `uploads/*/` (exécution PHP désactivée). |
| Admin — fonctionnel | **Testée de bout en bout le 2026-08-27** : création de compte, connexion/déconnexion, changement de mot de passe, CRUD actualités + galerie + témoignages, retraitement des images (ré-encodage, nom aléatoire, suppression EXIF), suppression qui efface aussi le fichier image, brouillon réellement absent du JSON public, apparition/masquage automatique des sections d'accueil, compteur de visites (`track.php` → `analytics.json` → tableau de bord). |
| Formulaire de contact | Honeypot + délai anti-robot + validation + injection par `textContent` uniquement. Ne s'active qu'une fois la clé Web3Forms renseignée (volontaire). |
| SEO / partage | `sitemap.xml`, `robots.txt` (bloque `/admin/`), `canonical`, balises Open Graph + Twitter Card, favicons (16/32/apple-touch), `site.webmanifest`. |
| Contenu transverse | Pages légales (mentions légales, politique de confidentialité), `credits-photos.html`, pages 404/500 personnalisées, bilingue FR/EN, responsive, menu mobile opaque. |
| Prérequis PHP | Documentés au README §2 : PHP ≥ 7.4, extensions `gd`, `mbstring`, `exif`, `fileinfo` (toutes par défaut chez LWS). |

---

## 3. Tâches BLOQUANTES (obligatoires avant ouverture au public)

| # | Tâche | Responsable | Statut | Notes |
|---|---|---|---|---|
| B1 | **Clé Web3Forms.** Créer un compte gratuit sur web3forms.com avec `servicecommercial@terranoxgroupe.com`, confirmer l'e-mail, copier l'*Access Key*, la coller dans `assets/js/main.js` à la place de `REMPLACER_PAR_VOTRE_CLE_WEB3FORMS`, committer, ré-uploader ce fichier. | Serge | ☐ | Sans ça, le formulaire de devis affiche « pas encore configuré » et n'envoie aucune demande. Clé publique par conception. Forfait gratuit : 250 envois/mois. |
| B2 | **DNS.** Vérifier que `terranoxgroupe.com` (et `www.terranoxgroupe.com`) pointent vers l'hébergement LWS. | Serge | ☐ | Normalement déjà le cas si le domaine est chez LWS. |
| B3 | **Certificat SSL.** Activer Let's Encrypt gratuit dans l'espace client LWS, attendre la propagation. | Serge | ☐ | README §2. |
| B4 | **Upload FTP** de tout le contenu du dossier vers `www/`, **sauf** : `_devserver.ps1`, `.claude/`, `.playwright/`, `.gitignore`, `README.md`, `docs/`. Inclure impérativement les fichiers/dossiers cachés `.htaccess` et `.well-known/`. | Serge | ☐ | FileZilla : *Serveur → Forcer l'affichage des fichiers cachés*. |
| B5 | **Droits d'écriture** 755 (ou 775) sur `admin/data/`, `data/`, `uploads/actualites/`, `uploads/galerie/` si LWS ne les applique pas automatiquement. | Serge | ☐ | Symptôme si manquant : « Impossible d'écrire le fichier » à la création du compte admin. |
| B6 | **Créer le compte administrateur** sur `https://terranoxgroupe.com/admin/` (écran de configuration initiale, s'affiche une seule fois). | Serge | ☐ | Identifiant 3–60 caractères, mot de passe ≥ 12 caractères. |
| B7 | **Vérifier `.htaccess` pris en compte** : si erreur 500 après upload, un module Apache (`mod_headers`, `mod_rewrite`, `mod_deflate`, `mod_expires`) n'est pas activé → contacter le support LWS ou commenter le bloc `<IfModule>` concerné. | Serge | ☐ | README §10. |

---

## 4. Tâches FORTEMENT RECOMMANDÉES (avant de communiquer sur le site)

| # | Tâche | Responsable | Statut | Notes |
|---|---|---|---|---|
| R1 | **Protection par mot de passe du répertoire `/admin/`** via cPanel LWS (*Répertoires protégés par mot de passe*), identifiants différents du compte admin. | Serge | ☐ | 2ᵉ barrière, gérée par le serveur, avant la page de connexion. |
| R2 | **Remplacer les 9 photos de secteurs** (`assets/img/secteurs/*.jpg`) par de vraies photos de chantiers TERRANOX (mêmes noms de fichiers). | Serge / TERRANOX | ☐ | Actuellement : photos libres de droits Wikimedia (ex. « eau-énergie » = barrage d'Assouan, Égypte). Crédits dans `assets/img/secteurs/_credits.json` et `credits-photos.html`. |
| R3 | **Publier du contenu initial** via `/admin/` : au moins 1–2 actualités et quelques photos de galerie. | Serge / TERRANOX | ☐ | Sinon les sections « Actualités » et « Ils nous font confiance » de l'accueil restent masquées (comportement voulu, mais site peu engageant). |
| R4 | **Activer la 2FA** sur l'espace client LWS **et** sur le compte Web3Forms. | Serge | ☐ | |
| R5 | **Enregistrements DNS e-mail** SPF + DKIM + DMARC sur `@terranoxgroupe.com` (demander l'accompagnement LWS). | Serge | ☐ | Délivrabilité des e-mails + anti-usurpation du domaine. |
| R6 | **Sauvegardes** : inclure `admin/data/` et `uploads/` (données créées après mise en ligne) dans une routine de sauvegarde. | Serge | ☐ | Ces dossiers ne sont pas versionnés dans Git (`.gitignore`). |

---

## 5. Contenu à VALIDER (exactitude à confirmer avec le client)

| # | Élément | Fichier | Statut |
|---|---|---|---|
| C1 | RCCM `CI-ABJ-03-2026-B12-04041`, NCC `2603982T`, capital social `1 000 000 F CFA`, siège « Cocody Riviera Palmeraie, Guiro ». | `mentions-legales.html` | ☐ |
| C2 | Directeur de la publication : actuellement générique (« les représentants légaux de TERRANOX GROUPE »). Nommer une personne physique est préférable. | `mentions-legales.html` | ☐ |
| C3 | Coordonnées finales : e-mail `servicecommercial@terranoxgroupe.com`, WhatsApp `+225 05 86 33 63 66` et `+225 07 47 55 94 56` (présentes dans tous les `.html` — bandeau, pied de page, contact, mentions légales). | tous les `.html` | ☐ |
| C4 | Contact sécurité `serviceadministratif@terranoxgroupe.com` et `Expires: 2027-08-23` (à renouveler chaque année). | `.well-known/security.txt` | ☐ |
| C5 | Domaine canonique : `.htaccess` force `https://` **sans `www`** et suppose `terranoxgroupe.com`. À adapter si le domaine réel diffère ou si `www` est préféré. | `.htaccess` | ☐ |
| C6 | Lien « Voir sur Google Maps » de la section Contact pointe au bon endroit. | `index.html` | ☐ |

---

## 6. Vérifications POST-DÉPLOIEMENT (README §9)

- [ ] Cadenas HTTPS présent, sans avertissement de sécurité.
- [ ] Accueil, Actualités, Galerie et pages légales s'ouvrent sans erreur.
- [ ] Sélecteur FR/EN fonctionne (texte, formulaire, menu).
- [ ] Menu mobile s'ouvre correctement (fond opaque, texte lisible).
- [ ] Liens WhatsApp (bandeau, bouton flottant, contact, pied de page) → bons numéros.
- [ ] **Formulaire de contact : envoi réel testé une fois**, e-mail reçu sur `servicecommercial@terranoxgroupe.com`.
- [ ] `/admin/` demande une connexion ; publier puis retrouver un article/photo/témoignage de test sur le site public, puis le supprimer.
- [ ] `https://terranoxgroupe.com/page-inexistante` → page 404 personnalisée.
- [ ] [securityheaders.com](https://securityheaders.com/?q=terranoxgroupe.com) → viser **A / A+**.
- [ ] [ssllabs.com/ssltest](https://www.ssllabs.com/ssltest/analyze.html?d=terranoxgroupe.com) → viser **A+**.
- [ ] (Après quelques semaines HSTS OK) soumettre le domaine à [hstspreload.org](https://hstspreload.org/).

---

## 7. Améliorations techniques optionnelles (identifiées, non bloquantes)

| # | Amélioration | Intérêt |
|---|---|---|
| T1 | Durcir `.htaccess` pour bloquer explicitement `.claude/`, `.playwright/`, `docs/` et les `*.md` (au cas où ils seraient uploadés par erreur). | Défense en profondeur ; `Options -Indexes` empêche déjà le listing mais pas l'accès direct à un fichier dont on connaît l'URL. `_devserver.ps1` est déjà bloqué (extension `.ps1`). |
| T2 | Corriger le chemin codé en dur dans `_devserver.ps1` (`C:\Users\DELL\Desktop\Site internet`). | Outil de dev uniquement ; `php -S localhost:8642` est désormais la méthode recommandée pour tester aussi `/admin/` (README §7). |
| T3 | Script ou checklist de déploiement reproductible (liste d'exclusion FTP, rsync/lftp). | Éviter les oublis de fichiers cachés ou l'envoi de fichiers de dev à chaque mise à jour. |
| T4 | Ajouter un vrai favicon à `/admin/` — **fait** le 2026-08-27 (commit `778e53a`). | — |

---

## 8. Journal

| Date | Événement |
|---|---|
| 2026-08-27 | Admin testée de bout en bout (playwright-cli). Bugs traités : extension `mbstring` manquante en local (installée ; ajoutée aux prérequis README), 404 favicon sur `/admin/` (corrigé, commit `778e53a`). Doc test local `php -S` ajoutée (README §7, commit `54eeb6c`). Dépôt privé GitHub créé et poussé. |
| _(à compléter)_ | Mise en ligne effective. |
