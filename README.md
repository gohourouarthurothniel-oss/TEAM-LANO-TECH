# Sentinelle Santé

Application de surveillance syndromique et d'orientation sanitaire pour la Côte d'Ivoire. Elle couvre quatre espaces : citoyen, agent de santé (ASC), superviseur et administrateur.

Le front est construit avec **Laravel + Blade + Tailwind CSS 4 + JavaScript**, branché sur le backend métier existant (MySQL, détection d'alertes, décisions, messages, référentiels).

## Fonctionnalités

### Accueil public

- Landing page éditoriale : hero arrondi avec image de camp médical, message de détection précoce, carrousel de 7 cartes, manifeste, grille Bento et section vidéo.
- Navigation responsive avec barre latérale repliable sur desktop et menu tiroir sur mobile.
- Bandeau institutionnel, chiffres clés, confidentialité, alertes locales dynamiques et garde-fous médicaux.
- Images optimisées dans `public/images/landing/`, sans dépendance JavaScript.

### Espace citoyen

- Accueil localisé (`/accueil`, Yamoussoukro par défaut, changement de localité).
- Signalement anonyme en deux étapes : symptômes, puis signes de gravité.
- Sélection multiple de symptômes sur grandes cartes tactiles, avec badge « Sélectionné », instruction explicite et exclusivité automatique de « Fièvre seule ».
- Boutons « Oui » / « Non » à état visuel explicite : vert `#16A34A` pour Oui, bleu pétrole `#0F766E` pour Non, lisible sur smartphone.
- Aucun formulaire ni lien de connexion dans les vues citoyennes ; les professionnels accèdent directement à `/pro/login`.
- Orientation graduée : vigilance faible, modérée ou élevée, avec conduite à tenir.
- Appel direct des secours au 185 en cas de vigilance élevée.
- Messages de prévention filtrés par localité et par type.
- Accès rapide aux écrans de signalement, d’orientation et de prévention depuis le menu adapté au rôle.
- Règles d'évaluation et signes de gravité.

### Espace superviseur

- Tableau de bord avec indicateurs et graphiques Chart.js (par localité et par jour).
- Carte choroplèthe interactive des 14 districts administratifs (Leaflet + GeoJSON local), quatre niveaux de vigilance, filtre syndrome, infobulle et panneau de détail synchronisé.
- Toutes les localités actives sont rattachées dynamiquement aux 14 districts (catalogue officiel puis secours Point-in-Polygon) et affichées comme marqueurs sur la carte, y compris les ajouts récents comme Adzopé ou Guiglo.
- Signalements du jour (J0) inclus immédiatement dans les KPI, la carte, la liste et les graphiques (la règle d’alerte P-O4 reste J-7 → J-1).
- Rafraîchissement silencieux toutes les 5 secondes via `/superviseur/live-data` (sans cache de payload, carte mise en cache 2 s) : polygones, marqueurs, KPI, liste et Chart.js se mettent à jour sans recharger la page.
- Exports hebdomadaires : CSV agrégé et rapport PDF via la vue d'impression institutionnelle.
- Filtres syndrome, localité et période (7, 30 ou 90 jours), avec prise en compte des syndromes secondaires via la table pivot.
- Liste des alertes avec filtres par statut, localité et syndrome, et journal des décisions.
- Page Alertes temps réel : liste, compteurs et historique rafraîchis toutes les 5 s, badge de la sidebar synchronisé.
- Décisions Valider / Rejeter / Clôturer asynchrones avec commentaire, mise à jour immédiate du statut, de l’historique et du badge.
- Protection des commentaires en cours de rédaction : le rafraîchissement du DOM est suspendu tant qu’une modale ou un champ est actif.
- Détail d'une alerte : formule de détection, jauge, paramètres, historique.
- Décision : valider, rejeter ou clôturer avec commentaire obligatoire.
- Après validation, lien direct « Publier un message de prévention pour cette zone » vers le formulaire prérempli (localité + syndrome).
- Publication de messages de prévention, ciblage multi-localités et archivage.
- Paramètres de détection avec aperçu en direct des alertes déclenchées.
- Barre latérale repliable : le bouton de déconnexion reste accessible en icône 40 × 40 avec infobulle, sans devoir déplier la barre.

### Espace agent de santé (ASC)

- Signalement terrain dans la zone assignée au compte.
- Liste des signalements de la zone avec filtres Aujourd'hui, 7 jours et 30 jours.
- Compteurs cohérents avec les filtres.

### Espace administrateur

- Gestion des comptes : recherche, création, activation et désactivation.
- Référentiels : localités et syndromes, création, modification et activation.
- Référentiel national prédéfini de 49 localités : sélection par liste, district et coordonnées générés automatiquement.
- Aperçu cartographique automatique (marqueur et bandeau de confirmation), sans clic ni saisie GPS.
- Les localités déjà ajoutées sont désactivées et signalées « (Déjà ajoutée) ».
- Déconnexion accessible en icône lorsque la barre latérale est repliée.
- Navigation par onglets entre localités et syndromes.

## Stack

- Laravel 13 / PHP 8.3+
- Blade
- Tailwind CSS 4 via `@tailwindcss/vite`
- Vite 8
- JavaScript natif
- Chart.js 4
- Leaflet 1.9.4 (fichiers locaux dans `public/vendor/leaflet/`, sans tuiles cartographiques)
- MySQL 8

## Installation

```powershell
composer install
copy .env.example .env
# Renseigner DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env
php artisan key:generate
```

Deux méthodes équivalentes sont disponibles :

- **Recommandé** — `php artisan migrate:fresh --seed` : les migrations Laravel créent le schéma métier complet (localités, syndromes, signalements, alertes, messages, paramètres) puis chargent les données de démonstration.
- **Historique** — import de `database/schema.sql` puis de `database/demo-data.sql` (ou `php artisan db:seed`) via phpMyAdmin (Laragon) ou MySQL Workbench. Voir la section « Jeu de données de démonstration » ci-dessous.

Pour recharger uniquement les données sans reconstruire le schéma :

```powershell
php artisan db:seed
```

Le seeder est idempotent : il nettoie les signalements, alertes et messages de démonstration avant de les régénérer.

Installez les assets et compilez :

```powershell
npm install
npm run build
```

Le GeoJSON des districts est déjà fourni. Pour le régénérer depuis geoBoundaries :

```powershell
python download_geojson.py
```

Lancez le serveur :

```powershell
php artisan serve
```

## Accès après installation

Une fois le serveur lancé, l'application écoute sur le port **8000**. Voici les trois accès principaux :

| Espace | Lien direct | Détails |
| --- | --- | --- |
| **Landing page** | <http://127.0.0.1:8000/> | Page d'accueil publique : présentation du dispositif, alertes locales et accès au signalement. Aucun compte requis. |
| **Espace citoyen** | <http://127.0.0.1:8000/accueil> | Accueil localisé du citoyen (Yamoussoukro par défaut). Accès au signalement anonyme, à la prévention et aux règles d'évaluation. |
| **Connexion espace pro** | <http://127.0.0.1:8000/pro/login> | Connexion des agents de santé, superviseurs et administrateurs. Utilisez les comptes de démonstration ci-dessous. |

Depuis l'espace citoyen :

- Signaler des symptômes : <http://127.0.0.1:8000/signaler>
- Messages de prévention : <http://127.0.0.1:8000/prevention>
- Règles d'évaluation : <http://127.0.0.1:8000/regles>

Après connexion professionnelle, la redirection dépend du rôle :

| Rôle | Destination |
| --- | --- |
| Agent de santé (ASC) | <http://127.0.0.1:8000/asc/signaler> |
| Superviseur | <http://127.0.0.1:8000/superviseur> |
| Administrateur | <http://127.0.0.1:8000/admin/users> |

> La connexion professionnelle se fait en deux étapes : mot de passe sur `/pro/login`, puis code OTP à 6 chiffres sur `/pro/verify-otp`.

> `http://localhost:8000` fonctionne de la même façon que `127.0.0.1`. Si le port 8000 est déjà utilisé, lancez `php artisan serve --port=8001` et remplacez le port dans les liens ci-dessus. L'ancienne adresse `/login` redirige automatiquement vers `/pro/login`.

> `php artisan migrate:fresh --seed` reconstruit toute la base. Les migrations `0001_01_01_000003_create_sentinelle_domain_tables.php` reprennent le schéma de `database/schema.sql`, ce qui rend la commande unique fiable sur une base neuve.

## Jeu de données de démonstration (P-O8)

Le jeu de données est produit par les seeders ; il n'est pas stocké en dur dans l'application :

- `database/seeders/BaseSeeder.php` : 8 localités, 4 syndromes, paramètres P-O4 et message de prévention de base ;
- `database/seeders/UserSeeder.php` : 5 comptes professionnels de démonstration, marqués vérifiés mais soumis au code OTP à chaque connexion ;
- `database/seeders/DemoSeeder.php` : 357 signalements sur J-45 → J-1, 357 lignes de pivot multi-syndromes, bruit de fond sur la période de référence et foyer **Yamoussoukro × Fièvre avec éruption** (9 cas récents) ;
- `database/schema.sql` : structure seule, sans données ;
- `database/demo-data.sql` : instantané SQL complet du jeu de démonstration (données seules).

### A. Régénération via Artisan (recommandé)

```powershell
php artisan migrate:fresh --seed
```

Pour recharger uniquement les données sans reconstruire le schéma :

```powershell
php artisan db:seed
```

`db:seed` exécute `DatabaseSeeder`, qui enchaîne `BaseSeeder` puis `DemoSeeder`.

Pour ne régénérer **que le jeu de démonstration** (signalements, pivots, alertes, événements) sans toucher aux comptes, localités, syndromes et paramètres :

```powershell
php artisan db:seed --class=DemoSeeder
```

`DemoSeeder` suppose que `BaseSeeder` a déjà été exécuté au moins une fois (localités, syndromes, comptes et paramètres présents). Sur une base neuve, lancer dans cet ordre :

```powershell
php artisan db:seed --class=BaseSeeder
php artisan db:seed --class=DemoSeeder
```

Ce que fait `DemoSeeder` :

- il vide `alert_events`, `message_localities`, `alerts` et `reports`, puis supprime les messages autres que le message de base ;
- il régénère **357 signalements** sur **J-45 → J-1**, sur les **8 localités** et les **4 syndromes** ;
- il injecte le foyer **Yamoussoukro × Fièvre avec éruption** (9 cas sur J-7 → J-1) ;
- il synchronise la table pivot `report_syndrome` et lance `AlertDetector::sync()` pour créer l'alerte « en attente » ;
- il est déterministe (`mt_srand(354)`) et relançable ; les dates sont recalculées par rapport au jour d'exécution.

À la fin, la console affiche :

```text
P-O8 : 357 signalements générés sur 8 localités, alerte Yamoussoukro / fièvre avec éruption en attente.
```

Les deux seeders sont idempotents : `BaseSeeder` utilise `updateOrCreate`, `DemoSeeder` nettoie ses tables avant de les remplir.

### B. Import du fichier `database/demo-data.sql`

Le fichier contient les 357 signalements, les 357 lignes de pivot, l'alerte « en attente », les 8 localités, les 4 syndromes, les 5 comptes et les messages de prévention.

1. Créer la structure dans une base vide :

```powershell
mysql -u root -p sentinelle < database/schema.sql
```

2. Importer les données :

```powershell
mysql -u root -p sentinelle < database/demo-data.sql
```

> Sous PowerShell, la redirection `<` n'est pas supportée. Utiliser :
>
> ```powershell
> cmd /c "mysql -u root -p sentinelle < database/demo-data.sql"
> ```
>
> ou phpMyAdmin (Laragon) : base `sentinelle` → **Importer** → `database/demo-data.sql`.
> Si `mysql` n'est pas dans le `PATH`, il se trouve dans `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin`.

3. Vérifier l'import :

```sql
SELECT COUNT(*) FROM reports;          -- 357
SELECT COUNT(*) FROM report_syndrome;  -- 357
SELECT status, recent_cases, ref_mean, threshold FROM alerts;
-- detectee | 9 | 1.00 | 5.00
```

> `demo-data.sql` est un instantané figé au 06/12/2026. Il reproduit exactement le jeu P-O8, mais les dates ne glissent pas avec le temps. Pour des dates relatives au jour de l'installation, utilisez `php artisan db:seed`.
>
> L'import de `schema.sql` supprime puis recrée les tables : à réserver à une installation neuve ou à une base de test.

## Comptes professionnels de démonstration (remise 2.7)

Aucune inscription publique n'est disponible : les comptes sont créés par le seeder avec `Hash::make()`.

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@sentinelle-sante.ci` | `Admin@2026` |
| Superviseur | `superviseur@sentinelle-sante.ci` | `Superviseur@2026` |
| Superviseur | `aicha.kone@sentinelle-sante.ci` | `Superviseur@2026` |
| Agent de santé (Yamoussoukro) | `asc.yamoussoukro@sentinelle-sante.ci` | `Asc@2026` |
| Agent de santé (Bouaké) | `asc.bouake@sentinelle-sante.ci` | `Asc@2026` |

La page `/pro/login` propose des boutons qui remplissent automatiquement les trois identifiants principaux. Le tableau complet ci-dessus doit être conservé pour la remise.

### Vérification e-mail en deux étapes

Toutes les connexions à l’espace professionnel sont protégées par un code OTP à 6 chiffres :

1. l’utilisateur saisit son e-mail et son mot de passe sur `/pro/login` ;
2. un code valable **10 minutes** est envoyé à son adresse ; seul son hash est stocké en base (`otp_code_hash`), jamais le code en clair ;
3. il saisit le code sur `/pro/verify-otp` : l’adresse est marquée vérifiée (`email_verified_at`) et la session complète s’ouvre ;
4. cinq essais maximum par compte, avec un bouton **« Renvoyer un nouveau code »**.

Les comptes professionnels créés par l’administrateur reçoivent **immédiatement un code de vérification par e-mail** et restent non vérifiés jusqu’à sa saisie. Si le code est encore valide, la première connexion le réutilise ; sinon, un nouveau code est envoyé. Les comptes de démonstration sont marqués vérifiés mais restent soumis au code OTP à chaque connexion. **Aucun e-mail n’est demandé au citoyen** : le parcours public reste anonyme.

**Mode démonstration local** : le `.env.example` reste en `MAIL_MAILER=log` pour une installation hors ligne. Sur le poste de démonstration, l’envoi réel Gmail peut être activé (`MAIL_MAILER=smtp`). En environnement `APP_ENV=local`, l’encart « Mode démonstration — code OTP » reste affiché sur `/pro/verify-otp`, et les adresses fictives `@sentinelle-sante.ci` ne sont pas envoyées par SMTP (pas de rebond). En production, l’encart disparaît : seul l’e-mail réel contient le code.

### Envoi réel des e-mails par SMTP

Le mode `log` reste le défaut pour la démonstration. Pour recevoir réellement les codes OTP et les e-mails, remplacer le bloc mail dans `.env` :

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtp          # port 587 (STARTTLS) ; utiliser smtps pour le port 465
MAIL_HOST=smtp.votre-fournisseur.ci
MAIL_PORT=587
MAIL_USERNAME=votre-utilisateur
MAIL_PASSWORD=votre-mot-de-passe-ou-cle-api
MAIL_FROM_ADDRESS="contact@sentinelle.ci"
MAIL_FROM_NAME="${APP_NAME}"
```

Exemples de fournisseurs :

- **Gmail** : `smtp.gmail.com`, port `587`, `MAIL_SCHEME=smtp`, mot de passe d’application (2FA activée).
- **Microsoft 365** : `smtp.office365.com`, port `587`, `MAIL_SCHEME=smtp`.
- **Brevo** : `smtp-relay.brevo.com`, port `587`, `MAIL_SCHEME=smtp`.
- **Mailtrap** : `sandbox.smtp.mailtrap.io`, port `2525`, `MAIL_SCHEME=null`.

Après modification :

```powershell
php artisan config:clear
php artisan sentinelle:test-mail votre.adresse@exemple.com
```

La commande indique le mailer utilisé et l’erreur éventuelle. En production, dès que `MAIL_MAILER` n’est plus `log`, l’encart de démonstration disparaît de `/pro/verify-otp` : seul le vrai e-mail contient le code. En local, l’encart reste disponible pour les comptes de démonstration.

Pour revenir au mode hors ligne : remettre `MAIL_MAILER=log`, puis `php artisan config:clear`.

> Ne jamais committer `.env` ni les identifiants SMTP. Utiliser une clé API ou un mot de passe d’application dédié, et vérifier que l’adresse `MAIL_FROM_ADDRESS` est autorisée par le fournisseur.

## Routes principales

| Espace | URL |
| --- | --- |
| Accueil public | `/` |
| Citoyen | `/accueil`, `/signaler`, `/prevention`, `/regles` |
| Connexion professionnelle | `/pro/login` (`/login` redirige vers cette page) |
| Vérification OTP professionnelle | `/pro/verify-otp` (code à 6 chiffres, renvoi du code) |
| Superviseur | `/superviseur`, `/superviseur/alertes`, `/superviseur/messages`, `/superviseur/parametres` |
| Rapports superviseur | `/superviseur/rapport-hebdomadaire.csv`, `/superviseur/rapport-hebdomadaire` |
| ASC | `/asc/signaler`, `/asc/signalements` |
| Administrateur | `/admin/users`, `/admin/localities`, `/admin/syndromes` |

## Conformité au cahier des charges

| Code | Statut | Preuve |
| --- | --- | --- |
| **P-O1** | Réalisé | Signalement citoyen anonyme et signalement ASC avec un ou plusieurs syndromes, date, localité, âge, sexe et foyer. Le premier syndrome reste le syndrome principal historique ; la table pivot `report_syndrome` conserve tous les syndromes déclarés. |
| **P-O2** | Réalisé | Orientation faible / modérée / élevée, conduite à tenir, mention de non-diagnostic, renvoi vers le centre de santé ou le 185. Règles consultables. |
| **P-O3** | Réalisé | Dashboard avec signalements par localité, courbe sur 30 jours et filtres syndrome, localité et période. Les filtres par syndrome utilisent la table pivot, donc les syndromes secondaires sont comptés. |
| **P-O4** | Réalisé | Détection J-7 à J-1, référence sur 4 semaines, multiplicateur 2 et minimum 5. Paramètres modifiables avec aperçu. |
| **P-O5** | Réalisé | Validation, rejet et clôture avec commentaire, historique des événements. |
| **P-O6** | Réalisé | Messages ciblés par syndrome et localités, remontés en tête du fil après validation d'une alerte avec le repère « Alerte dans votre zone ». |
| **P-O7** | Réalisé | Authentification et contrôle des rôles côté serveur. La connexion professionnelle passe par un mot de passe puis un code OTP à 6 chiffres (hash, expiration 10 min, 5 essais). Un ASC ne peut ni valider une alerte ni publier un message. |
| **P-O8** | Réalisé | 357 signalements fictifs sur J-45 à J-1, 8 localités, bruit de fond de 1 à 2 cas/semaine sur J-35 à J-8, et foyer injecté à Yamoussoukro (fièvre avec éruption) avec 9 cas récents. L'alerte est calculée automatiquement au seed : 9 cas ≥ max(5 ; 2 × 1,0) = 5, statut « en attente ». `php artisan db:seed` est idempotent. |

### Bonus

P-B1 (traduction baoulé) n’est pas retenu : la traduction automatique non vérifiée n’a pas été conservée.

**P-B5 — carte choroplèthe des districts** : la carte Leaflet affiche les 14 districts administratifs à partir du GeoJSON officiel stocké localement (`public/static/data/civ_districts.geojson`). Aucune tuile routière n'est chargée. Les polygones suivent quatre niveaux de vigilance (rouge, orange, ambre, vert), les étiquettes et les villes sont lisibles avec halo, et un filtre par syndrome recharge les données. Le survol affiche un tooltip complet ; un clic sur un district met en évidence ses localités dans le panneau de droite, et inversement.

**P-B6 — rapport hebdomadaire** : `Exporter CSV` télécharge un fichier agrégé par localité et syndrome, encodé en UTF-8 avec BOM et séparé par des points-virgules. `Exporter Rapport PDF` ouvre une vue d'impression institutionnelle (en-tête, indicateurs, alertes justifiées, messages de prévention, pied de page éthique) à imprimer ou enregistrer en PDF depuis le navigateur, sans dépendance supplémentaire.

Les bonus P-B1 à P-B4 ne sont pas revendiqués. Le détail figure dans `FICHE_SYNTHESE.md`.

### NF — Accessibilité

- Barre latérale repliable sur desktop, avec état mémorisé dans `localStorage` et infobulles sur les icônes.
- Menu tiroir mobile avec backdrop, fermeture au clic extérieur, à la touche Échap ou après un clic sur un lien.
- Cibles tactiles généreuses, focus visible, libellés ARIA et mise en évidence de la route active.
- Compteur d’alertes en attente affiché dans la navigation superviseur.
- Carte de sélection de localité utilisable à la souris et au clavier dans l’espace administrateur.


## Design system

- Logo : œil protecteur bleu/vert, variantes claire et sombre dans `public/images/brand/`.
- Couleurs : teal `#0F5F5C`, menthe `#E6F0EE`, blanc, orange `#F77F00` utilisé avec parcimonie.
- Typographie : Plus Jakarta Sans, graisses 400 et 600.
- Rayons : 16 px pour les contrôles, 24 px pour les cartes.
- Espacement : grille de 8 px, marges latérales de 20 px.
- Statuts : toujours accompagnés d'un libellé texte, jamais de couleur seule.
- Carte : fond `#F8FAFC`, bordures blanches, niveaux `#B91C1C`, `#EE7600`, `#F7B948`, `#6BBF59`.
- Connexion professionnelle : visuel `public/images/auth/pro-login.jpg` avec voile teal, carte large et compacte sur desktop.
- Formats : mobile, tablette, bureau compact et bureau large avec barre latérale.

## Structure du front

- `resources/views/layouts/` : coque applicative, landing page et page de connexion.
- `resources/views/landing.blade.php` : accueil public, hero, manifeste, Bento et alertes locales.
- `resources/views/partials/` : navigation, bandeau légal, notifications, icônes.
- `resources/views/components/` : icônes, statuts, niveaux de vigilance, avatars, interrupteurs.
- `resources/views/citizen/` : accueil, signalement, orientation, résultat, prévention, règles.
- `resources/views/supervisor/` : tableau de bord, alertes, détail, messages, paramètres, rapport imprimable.
- `resources/views/layouts/print.blade.php` : mise en page A4 et styles d'impression du rapport.
- `app/Support/DistrictMap.php` : correspondance localités → 14 districts, villes de repère et normalisation des noms GeoJSON.
- `app/Services/DistrictReportService.php` : agrégations par localité et par district, CSV et rapport hebdomadaire.
- `download_geojson.py` : script autonome de téléchargement du GeoJSON ADM1 officiel.
- `public/static/data/civ_districts.geojson` : limites des 14 districts, utilisées par la carte superviseur et le sélecteur de localité admin.
- `public/images/brand/` : logo Sentinelle Santé, variantes claire/sombre et marque pour le favicon.
- `public/images/landing/` : photographies optimisées pour la landing page.
- `public/videos/landing/presentation.mp4` : vidéo de présentation optimisée pour le web.
- `resources/views/asc/` : signalement terrain et mes signalements.
- `resources/views/admin/` : comptes, localités, syndromes.
- `resources/css/app.css` : tokens Tailwind et composants du design system.
- `resources/js/app.js` : filtres, onglets, dialogues, toasts, dashboard Chart.js, aperçu des seuils.

## Tests

```powershell
php artisan test
```

Les 38 tests (342 assertions) couvrent le rendu de la connexion professionnelle, l’envoi et la validation du code OTP (succès, code invalide, expiration, renvoi, limitation à 5 essais, mode démonstration), la création d’un compte non vérifié par l’administrateur, les règles du classificateur de vigilance, le CSV (BOM, en-têtes, nom de fichier), la vue d’impression, l’API de la carte, la correspondance localités → districts, la présence des 14 géométries locales, le volume et le déclenchement de l’alerte P-O8, la visibilité de l’alerte « En attente » chez le superviseur, l’authentification des cinq comptes de remise, la redirection des utilisateurs connectés vers leur espace et l’isolation des rôles (un ASC ne peut pas accéder aux routes superviseur ou admin). S’y ajoutent les tests des signalements multi-syndromes, des alertes temps réel et de la fenêtre P-O4 J-7 → J-1.

## Livrables

- `README.md` : présentation, installation, comptes et conformité.
- `journal_IA.md` : journal d'utilisation de l'IA au format demandé.
- `FICHE_SYNTHESE.md` : problème, solution, exigences réalisées, bonus et limites.
- `database/seeders/DemoSeeder.php` : génération idempotente des 357 signalements et du foyer déclencheur P-O8.
- `database/seeders/UserSeeder.php` : comptes professionnels de démonstration et état de vérification e-mail.
- `database/demo-data.sql` : jeu de données P-O8 prêt à importer (357 signalements, pivot, localités, syndromes, comptes et alerte « en attente »).
- Archive `.zip` et commit Git final : à produire par l'équipe avant la remise.

## Sources

- OMS, *Maladies diarrhéiques* : <https://www.who.int/news-room/fact-sheets/detail/diarrhoeal-disease>
- Ministère de la Santé et de l'Hygiène Publique de Côte d'Ivoire : <https://www.sante.gouv.ci>
- Limites administratives : geoBoundaries, Côte d'Ivoire ADM1, source World Bank / OCHA, licence CC BY 4.0 : <https://www.geoboundaries.org>
- Règles de classement et de détection : cahier des charges DATA354, Sujet 1 (P-O2 et P-O4).

## Sécurité et cadre d'usage

- Les signalements citoyens sont anonymes et ne demandent ni nom ni téléphone.
- La connexion professionnelle est protégée par un code OTP à 6 chiffres : hash en base, expiration 10 minutes, 5 essais maximum et renvoi limité. Un code est envoyé dès la création du compte et réutilisé à la première connexion s’il est encore valide. Aucun e-mail n’est demandé au citoyen.
- La localité d'un signalement ASC est forcée côté serveur.
- Les décisions d'alerte sont journalisées avec auteur, commentaire et horodatage.
- L'outil ne pose aucun diagnostic et ne recommande aucun médicament.
