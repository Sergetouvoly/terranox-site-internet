# Site TERRANOX GROUPE

Site vitrine pour **TERRANOX GROUPE SARL**, bureau d'ingénierie et de construction à
Abidjan. Le site public est du HTML/CSS/JS statique (rapide, sans dépendance) ; une
administration en PHP (`/admin/`) permet de publier des actualités et des photos sans
toucher au code, avec les données stockées dans de simples fichiers JSON (aucune base
de données à installer ou administrer).

**Ce dossier est le livrable final, prêt à héberger.** Un audit de sécurité complet a
été effectué avant livraison (voir section 5) : aucune donnée de test, aucun identifiant,
aucune clé secrète n'y est laissée.

## Démarrage rapide — check-list de mise en ligne

> Suivi détaillé de tout ce qui reste avant l'ouverture au public (tâches
> bloquantes, contenu à valider, vérifications) : [`docs/mise-en-ligne.md`](docs/mise-en-ligne.md).

Dans l'ordre, pour passer du dossier local à un site en ligne et fonctionnel :

- [ ] **1.** Vérifier que le domaine `terranoxgroupe.com` pointe bien vers l'hébergement
      LWS (normalement déjà le cas si le domaine a été acheté/transféré chez LWS).
- [ ] **2.** Envoyer tout le contenu de ce dossier vers `www/` par FTP/SFTP — **sauf**
      `_devserver.ps1` (§7).
- [ ] **3.** Activer le certificat SSL gratuit dans l'Espace Client LWS (§2).
- [ ] **4.** Ouvrir `https://terranoxgroupe.com/admin/` et créer votre compte
      administrateur (§3).
- [ ] **5.** Créer un compte gratuit sur web3forms.com et coller la clé d'accès dans
      `assets/js/main.js`, puis renvoyer ce fichier modifié (§4).
- [ ] **6.** Parcourir le site en ligne et tester le formulaire de contact (§9).
- [ ] **7.** *(Recommandé)* Activer la « Protection par mot de passe de répertoire » sur
      `/admin/` depuis cPanel LWS (§3).

Chaque étape est détaillée dans la section correspondante ci-dessous. Le dépannage des
problèmes courants est en fin de document (§10).

## 1. Structure du projet

```
index.html                      Page d'accueil
actualites.html / actualite.html  Liste des actualités / page d'un article
galerie.html                    Galerie photos (avec visionneuse plein écran)
mentions-legales.html           Mentions légales
politique-confidentialite.html  Politique de confidentialité (RGPD-like / loi ivoirienne)
credits-photos.html             Crédits des photos libres de droits utilisées
404.html / 500.html             Pages d'erreur personnalisées
robots.txt / sitemap.xml        Référencement
site.webmanifest                Icônes / métadonnées d'application
.htaccess                       Configuration Apache : HTTPS, en-têtes de sécurité, cache
.well-known/security.txt        Contact pour signalement de faille (RFC 9116)
track.php                       Compteur de visites interne (sans cookie, voir section 3)
assets/css/style.css            Feuille de style unique (aucun style inline dans le HTML)
assets/js/main.js               Script principal (menu, langue, formulaire de contact…)
assets/js/actualites.js         Affichage des actualités (accueil, liste, détail)
assets/js/galerie.js            Affichage de la galerie photos + visionneuse
assets/js/temoignages.js        Affichage des témoignages (masqué si vide)
assets/img/                     Logo officiel (issu du papier en-tête) + favicons générés
assets/img/secteurs/            Photos des 9 secteurs d'intervention (voir credits-photos.html)
data/actualites.json            Articles PUBLIÉS uniquement (lu par le site public)
data/realisations.json          Photos de la galerie (lu par le site public)
data/temoignages.json           Témoignages PUBLIÉS uniquement (lu par le site public)
uploads/actualites/, uploads/galerie/  Images envoyées depuis l'administration
admin/                           Panneau d'administration (voir section 3)
```

Le logo utilisé (`assets/img/logo.png` et ses déclinaisons) provient directement du
papier en-tête officiel de l'entreprise, pour garantir la cohérence de l'identité visuelle.

## 2. Déployer chez LWS

1. Connectez-vous à votre **Espace Client LWS** → hébergement mutualisé de
   `terranoxgroupe.com`.
2. **Activez le certificat SSL gratuit** (Let's Encrypt) du domaine si ce n'est pas déjà
   fait : *Mes services → [votre domaine] → SSL → Activer*. Attendez la propagation
   (quelques minutes à quelques heures).
3. Envoyez **tout le contenu de ce dossier** (y compris le fichier caché `.htaccess` et
   le dossier `.well-known/`) à la racine `www/` de l'hébergement, via FTP/SFTP ou le
   gestionnaire de fichiers LWS. Vérifiez que les fichiers commençant par un point sont
   bien transférés (activez "afficher les fichiers cachés" dans votre client FTP,
   ex. FileZilla : *Serveur → Forcer l'affichage des fichiers cachés*).
   **N'envoyez pas** `_devserver.ps1` ni le dossier `.claude/` : ce sont des outils de
   prévisualisation locale, inutiles (et non exécutables) sur l'hébergement LWS.
4. Vérifiez que `.htaccess` est bien pris en compte (LWS autorise `.htaccess` sur ses
   hébergements mutualisés Apache). Si le site affiche une erreur 500 après l'envoi,
   c'est généralement qu'un module Apache cité dans `.htaccess` n'est pas disponible :
   contactez le support LWS pour l'activer, ou retirez temporairement le bloc concerné.
5. Ouvrez `https://terranoxgroupe.com` et vérifiez que le cadenas HTTPS est présent.

**Prérequis pour l'administration (`/admin/`)** : LWS mutualisé inclut PHP par défaut,
ce qui suffit. Vérifiez simplement dans votre Espace Client (*Mes services → PHP*) que
la version sélectionnée est **PHP 7.4 ou supérieure** et que les extensions **GD**
(retraitement des images envoyées) et **mbstring** (comptage correct des caractères
accentués) sont actives — elles le sont par défaut chez LWS. `exif` et `fileinfo`
(également par défaut) servent au nettoyage des métadonnées et à la validation des
fichiers image. Aucune base de données n'est nécessaire.

**Droits d'écriture** : PHP doit pouvoir écrire dans certains dossiers pour que
l'administration fonctionne (créer votre compte, publier un article, enregistrer une
photo). Sur LWS mutualisé, c'est généralement automatique après l'envoi par FTP — sinon,
donnez les droits **755** (ou 775 si 755 ne suffit pas) via le gestionnaire de fichiers
LWS à : `admin/data/`, `data/`, `uploads/actualites/`, `uploads/galerie/`. Si l'écran de
création de compte admin affiche une erreur *« Impossible d'écrire le fichier »*, c'est
le premier réflexe à avoir (voir aussi §10, Dépannage).

## 3. Mettre en place le panneau d'administration

Le site inclut une administration accessible sur `https://terranoxgroupe.com/admin/`
pour publier des **actualités** et des **photos** sans toucher au code. Elle est déjà
prête après l'envoi des fichiers (étape 2) : il ne reste qu'à créer votre compte.

1. Rendez-vous sur `https://terranoxgroupe.com/admin/`. Comme aucun compte n'existe
   encore, vous arrivez automatiquement sur un écran **« Bienvenue — configuration
   initiale »**.
2. Choisissez vous-même votre identifiant et un mot de passe (12 caractères minimum).
   **Personne d'autre que vous ne voit jamais ce mot de passe** — ni nous, ni qui que ce
   soit : il est immédiatement transformé en empreinte irréversible (hachage bcrypt) et
   c'est cette empreinte qui est enregistrée.
3. Cet écran de création **ne s'affiche qu'une seule fois** : dès qu'un compte existe,
   l'adresse `/admin/` renvoie directement vers la page de connexion.
4. Connectez-vous, puis utilisez le menu à gauche :
   - **Tableau de bord** : nombre d'articles/photos/témoignages, et fréquentation du site
     (voir « Statistiques de visite » plus bas) ;
   - **Actualités** : créer/modifier/supprimer des articles (titre, date, texte, image,
     brouillon ou publié) ;
   - **Galerie photos** : ajouter/modifier/supprimer des photos de chantier avec légende
     et catégorie ;
   - **Témoignages** : ajouter les avis de vos clients (nom, fonction/société, citation) ;
   - **Mon mot de passe** : le changer à tout moment.
5. Un contenu publié apparaît **immédiatement** sur le site public. Un contenu laissé en
   **brouillon** n'est visible que dans l'administration.

**Sections qui n'apparaissent que lorsqu'elles sont remplies :** la galerie d'aperçu des
actualités et la section « Ils nous font confiance » (témoignages) sur la page d'accueil
restent **totalement invisibles** tant qu'aucun contenu n'y est publié — pas de bloc vide
ou de placeholder disgracieux. Dès le premier article ou le premier témoignage publié, la
section correspondante apparaît automatiquement. Vous pouvez donc préparer
`/admin/` dès maintenant et laisser les sections se remplir à leur rythme.

**Statistiques de visite** : le site compte ses visites lui-même (`track.php`), sans
cookie, sans identifiant, sans rien transmettre à un service tiers comme Google
Analytics — donc sans bandeau de consentement à afficher. Les chiffres (aujourd'hui, 7
et 30 derniers jours, pages les plus vues) sont visibles uniquement dans le tableau de
bord de l'administration.

**Recommandation forte — couche de protection supplémentaire :** activez en plus la
*« Protection par mot de passe de répertoire »* sur le dossier `/admin/` depuis votre
panneau LWS (cPanel → *Répertoires protégés par mot de passe*). Cela ajoute une
authentification indépendante, gérée par le serveur lui-même, **avant même** d'atteindre
la page de connexion de l'administration — un attaquant devrait franchir deux barrières
au lieu d'une. Choisissez un identifiant/mot de passe différents de ceux de votre compte
admin.

Si vous perdez votre mot de passe : supprimez (par FTP) le fichier
`admin/data/credentials.json`, puis retournez sur `/admin/` — l'écran de création de
compte réapparaît. Vos articles et photos ne sont pas affectés (ils sont stockés
séparément).

## 4. Activer le formulaire de contact (Web3Forms)

Le formulaire n'envoie aucune donnée tant qu'il n'est pas configuré — c'est volontaire,
pour ne jamais faire croire à un visiteur qu'un message a été transmis alors que ce
n'est pas le cas.

1. Rendez-vous sur **https://web3forms.com** et créez un compte gratuit **vous-même**
   avec l'adresse `servicecommercial@terranoxgroupe.com` (c'est cette boîte qui reçoit
   les demandes de devis) — nous ne créons pas de compte en votre nom.
2. Confirmez l'adresse e-mail (lien reçu par e-mail).
3. Copiez la **clé d'accès (Access Key)** fournie par Web3Forms.
4. Ouvrez `assets/js/main.js`, repérez la ligne :
   ```js
   var WEB3FORMS_ACCESS_KEY = 'REMPLACER_PAR_VOTRE_CLE_WEB3FORMS';
   ```
   et remplacez la valeur par votre clé.
5. Renvoyez ce fichier modifié sur l'hébergement et testez le formulaire de contact du
   site : vous devez recevoir l'e-mail sur `servicecommercial@terranoxgroupe.com`.

Cette clé est **publique par conception** (elle est visible dans le code source d'un
formulaire côté client) : elle ne permet que d'envoyer des messages vers l'adresse que
vous avez configurée sur web3forms.com, jamais de lire vos données ou d'accéder à votre
compte. Le forfait gratuit couvre 250 envois/mois.

## 5. Mesures de sécurité mises en place

| Mesure | Où | Pourquoi |
|---|---|---|
| HTTPS forcé + HSTS (2 ans, sous-domaines inclus) | `.htaccess` | Empêche toute connexion non chiffrée et les attaques de rétrogradation |
| Content-Security-Policy stricte (`script-src 'self'`, pas de `unsafe-inline`) | `.htaccess` + `<meta>` | Bloque l'exécution de scripts injectés (XSS) même en cas de faille de contenu |
| Aucun style ni script inline dans le HTML | tout le site | Rend la CSP ci-dessus applicable sans exception |
| `X-Frame-Options: DENY` + `frame-ancestors 'none'` | `.htaccess` | Empêche le clickjacking (site chargé dans un iframe piégé) |
| `X-Content-Type-Options: nosniff` | `.htaccess` | Empêche le navigateur de réinterpréter un fichier comme un type dangereux |
| `Referrer-Policy: strict-origin-when-cross-origin` | `.htaccess` | Limite les informations transmises aux sites tiers |
| `Permissions-Policy` restrictive | `.htaccess` | Désactive caméra/micro/géolocalisation, non utilisés par ce site |
| Blocage de l'exécution de scripts serveur (.php, .cgi, .py, .sh…) | `.htaccess` | Neutralise tout fichier exécutable déposé par erreur ou lors d'un accès compromis |
| Blocage d'accès aux fichiers sensibles (`.htaccess`, `.env`, `.git`, logs…) | `.htaccess` | Empêche l'exposition de fichiers de configuration |
| Pas de listing de répertoire | `.htaccess` | Empêche l'exploration de l'arborescence du site |
| Formulaire : honeypot + délai anti-robot + validation | `assets/js/main.js` | Réduit le spam automatisé sans CAPTCHA intrusif |
| Formulaire : aucune donnée injectée en HTML (`textContent` uniquement) | `assets/js/main.js` | Empêche toute injection DOM (XSS) via les réponses du serveur |
| `security.txt` (RFC 9116) | `.well-known/` | Permet à un chercheur en sécurité de signaler une faille de façon responsable |
| Pages légales conformes (mentions légales, confidentialité) | racine | Transparence sur l'éditeur, l'hébergeur et le traitement des données |
| **Administration** — mot de passe haché (bcrypt), jamais connu de personne d'autre | `admin/install.php` | Vous seul connaissez votre mot de passe ; même une fuite du fichier ne le révèle pas en clair |
| Verrouillage après 5 échecs de connexion (5 min, par IP) | `admin/includes/auth.php` | Bloque les attaques par force brute sur le mot de passe |
| Jeton anti-CSRF sur chaque formulaire (créer/modifier/supprimer/connexion) | `admin/includes/auth.php` | Empêche qu'un site tiers déclenche une action en votre nom à votre insu |
| Session sécurisée (cookie `HttpOnly`, `Secure`, `SameSite=Strict`, expiration 2h) | `admin/includes/auth.php` | Limite le vol/rejeu de session |
| Fichiers d'identifiants et de tentatives de connexion bloqués pour le web | `admin/data/.htaccess` | Même une erreur de configuration PHP ne peut pas les exposer |
| Images ré-encodées et dépouillées de leurs métadonnées à l'envoi, nom de fichier aléatoire | `admin/includes/images.php` | Neutralise toute charge malveillante cachée dans un fichier image et supprime les données EXIF (position GPS…) |
| Exécution de script totalement désactivée dans les dossiers d'upload | `uploads/*/.htaccess` | Même un fichier malveillant déposé ne pourrait jamais s'exécuter |
| Articles "brouillon" jamais présents dans le fichier public consommé par le site | `admin/includes/storage.php` | Un brouillon reste réellement privé, pas seulement caché dans l'interface |
| `/admin/` exclu de l'indexation et non mis en cache | `robots.txt`, `admin/.htaccess` | Évite que la page de connexion apparaisse dans un moteur de recherche ou reste en cache sur un poste partagé |
| Statistiques de visite internes, sans cookie ni tiers | `track.php`, `admin/data/analytics.json` | Mesure l'audience sans dépendre de Google Analytics (donc sans casser la CSP ni exiger de bandeau cookies) |
| Localisation par simple lien (pas de carte intégrée) | section Contact | Une carte Google Maps intégrée exigerait d'assouplir la CSP (`frame-src`) ; un lien classique évite ce compromis |

## 6. Recommandations complémentaires (hors du périmètre du code)

- **Vérifiez les en-têtes après mise en ligne** avec
  [securityheaders.com](https://securityheaders.com) et la configuration TLS avec
  [ssllabs.com/ssltest](https://www.ssllabs.com/ssltest/).
- **Activez la double authentification (2FA)** sur votre Espace Client LWS et sur votre
  compte Web3Forms.
- **Protégez votre messagerie professionnelle** (`@terranoxgroupe.com`) avec des
  enregistrements DNS **SPF, DKIM et DMARC** pour empêcher qu'un tiers usurpe votre
  domaine dans des e-mails frauduleux — demandez à LWS de vous accompagner sur ces
  réglages DNS.
- **Sauvegardez régulièrement** le site et gardez une copie locale à jour du dossier
  (Git est recommandé pour suivre l'historique des modifications). Pensez à inclure
  `admin/data/` (identifiants, brouillons) et `uploads/` (photos) dans vos sauvegardes —
  ce sont les seuls dossiers qui contiennent des données créées après la mise en ligne.
- **Ne partagez le mot de passe de l'administration à personne** ; si plusieurs personnes
  doivent y accéder, préférez qu'elles utilisent le même compte plutôt que de se
  transmettre le mot de passe par e-mail ou message (non chiffré, donc interceptable).
- Une fois HSTS validé en production depuis plusieurs semaines sans problème, vous
  pouvez soumettre le domaine à la [liste de préchargement HSTS](https://hstspreload.org/)
  pour une protection renforcée dès la toute première visite.

## 7. Prévisualiser le site en local (avant envoi)

Ouvrir `index.html` directement depuis l'explorateur de fichiers ne charge pas
correctement les chemins relatifs dans certains contextes. Pour prévisualiser le site
comme un vrai navigateur le ferait via un serveur, exécutez dans PowerShell, depuis ce
dossier :

```bash
powershell -NoProfile -ExecutionPolicy Bypass -File _devserver.ps1
```

puis ouvrez `http://localhost:8642/` dans votre navigateur. `Ctrl+C` pour arrêter.
Ce script est un outil de développement local uniquement — voir la note de la section 2
sur les fichiers à ne pas envoyer chez LWS.

`_devserver.ps1` sert uniquement des fichiers statiques : il ne fait **pas** tourner
`/admin/` ni `track.php` (PHP). Pour tester l'administration en local, il faut PHP
installé sur le poste et le serveur intégré de PHP, depuis ce dossier :

```bash
php -S localhost:8642
```

`http://localhost:8642/` pour le site, `http://localhost:8642/admin/` pour
l'administration. Le premier accès à `/admin/` affiche l'écran de création de compte.
Le formulaire de contact restera sur « pas encore configuré » tant que la clé
Web3Forms n'est pas renseignée (§4), ce qui est normal.

## 8. Modifier le contenu

- Textes et structure : `index.html` (les versions FR/EN de chaque texte sont côte à
  côte dans des `<span class="fr">…</span><span class="en">…</span>`).
- Styles : `assets/css/style.css` — évitez d'ajouter des attributs `style="…"` dans le
  HTML, cela casserait la Content-Security-Policy stricte.
- Comportement (menu, langue, formulaire) : `assets/js/main.js`.
- Secteurs d'intervention (les 9 vignettes de la section `#realisations` sur l'accueil,
  différentes de la page Galerie) : dupliquez un bloc `.tile` dans `index.html` — voir
  `assets/img/secteurs/` et [credits-photos.html](credits-photos.html) pour les photos.
- Formulaire de contact : les champs "Type de projet" et "Délai souhaité" sont des
  listes déroulantes bilingues (`assets/js/main.js`, section `.i18n-select`) — pour
  ajouter une option, dupliquez une balise `<option>` dans `index.html` avec ses
  attributs `data-fr` / `data-en`.
- Page d'erreur serveur : `500.html` (rarement déclenchée, mais bon à avoir).
- **Actualités et photos de chantier réelles** : ne modifiez pas `data/actualites.json`
  ou `data/realisations.json` à la main — passez toujours par `/admin/` (section 3), qui
  valide et retraite les images correctement.
- **Photos des 9 vignettes "Secteurs d'intervention"** (`assets/img/secteurs/`) : ce sont
  des photos libres de droits (Wikimedia Commons, licences CC/domaine public), en
  attendant vos propres photos de chantier. Les crédits et licences complets sont sur
  [credits-photos.html](credits-photos.html). **Dès que vous avez de vraies photos de vos
  chantiers, remplacez ces fichiers** (même nom, même dossier) — c'est toujours plus
  convaincant pour un client que des photos génériques.
- **Coordonnées (e-mail, numéros WhatsApp)** : elles apparaissent à plusieurs endroits
  (bandeau du haut, pied de page, section Contact, mentions légales). Pour les changer,
  cherchez et remplacez dans **tous** les fichiers `.html` :
  - e-mail : `servicecommercial@terranoxgroupe.com`
  - WhatsApp n°1 : `2250586336366` (affiché `+225 05 86 33 63 66`)
  - WhatsApp n°2 : `2250747559456` (affiché `+225 07 47 55 94 56`)

  Un éditeur de code (VS Code, Notepad++…) avec « Rechercher/Remplacer dans les fichiers »
  fait ça en une seule opération sur tout le dossier.

## 9. Après la mise en ligne — vérifications finales

Une fois le site accessible sur `https://terranoxgroupe.com`, prenez 10 minutes pour
vérifier, dans l'ordre :

- [ ] Le cadenas HTTPS s'affiche, sans avertissement de sécurité du navigateur.
- [ ] La page d'accueil, Actualités, Galerie et les pages légales s'ouvrent sans erreur.
- [ ] Le sélecteur FR/EN fonctionne (texte, formulaire, menu).
- [ ] Le menu mobile s'ouvre correctement sur téléphone (fond bien opaque, texte lisible).
- [ ] Les liens WhatsApp (bandeau, bouton flottant, section Contact, pied de page) ouvrent
      bien une conversation vers le bon numéro.
- [ ] Le lien « Voir sur Google Maps » pointe au bon endroit.
- [ ] Le formulaire de contact envoie réellement un e-mail (après configuration Web3Forms,
      §4) — testez-le vous-même une fois.
- [ ] `/admin/` demande bien une connexion, et vous pouvez publier un article, une photo,
      un témoignage de test, puis le retrouver sur le site public (pensez à le supprimer
      ensuite si c'était un essai).
- [ ] `https://terranoxgroupe.com/page-qui-n-existe-pas` affiche bien la page 404
      personnalisée.
- [ ] Vérifiez les en-têtes de sécurité sur
      [securityheaders.com](https://securityheaders.com/?q=terranoxgroupe.com) (visez A/A+)
      et le TLS sur [ssllabs.com/ssltest](https://www.ssllabs.com/ssltest/analyze.html?d=terranoxgroupe.com).

## 10. Dépannage

**Le site affiche une erreur 500 juste après l'envoi des fichiers**
→ Un module Apache utilisé dans `.htaccess` (`mod_headers`, `mod_rewrite`, `mod_deflate`
ou `mod_expires`) n'est probablement pas activé. Contactez le support LWS pour
l'activer, ou commentez temporairement le bloc `<IfModule>` correspondant dans
`.htaccess` (chaque bloc est déjà protégé par `<IfModule>`, donc ce cas est rare, mais
possible sur certaines configurations).

**L'écran de création de compte admin affiche « Impossible d'écrire le fichier »**
→ Problème de droits d'écriture. Voir la note « Droits d'écriture » en §2 : donnez les
droits 755/775 à `admin/data/` via le gestionnaire de fichiers LWS.

**Publier un article/une photo dans `/admin/` échoue ou ne s'affiche pas sur le site**
→ Mêmes causes : vérifiez les droits d'écriture sur `data/` et `uploads/actualites/` ou
`uploads/galerie/`. Vérifiez aussi que l'extension **GD** de PHP est active (§2).

**Le formulaire de contact affiche « pas encore configuré »**
→ La clé Web3Forms n'a pas été renseignée dans `assets/js/main.js`, ou le fichier modifié
n'a pas été renvoyé sur l'hébergement après modification. Voir §4.

**J'ai oublié mon mot de passe administrateur**
→ Supprimez (par FTP) le fichier `admin/data/credentials.json`, puis retournez sur
`/admin/` : l'écran de création de compte réapparaît. Vos articles, photos et témoignages
ne sont pas affectés (stockés séparément).

**Je veux repartir de zéro sur les statistiques de visite**
→ Supprimez (par FTP) le fichier `admin/data/analytics.json`. Il sera recréé
automatiquement à la prochaine visite.

**Une page affiche du texte à la place d'un style (mise en page cassée)**
→ Signe qu'un attribut `style="…"` ou un `<script>` a été ajouté directement dans un
fichier `.html` — la Content-Security-Policy stricte du site (§5) le bloque
intentionnellement. Déplacez le style dans `assets/css/style.css` et le script dans un
fichier `.js` séparé (voir §8).
