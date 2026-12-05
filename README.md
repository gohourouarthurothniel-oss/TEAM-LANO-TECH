# Sentinelle Santé

Application de surveillance syndromique et d'orientation sanitaire pour la Côte d'Ivoire. Elle couvre quatre espaces : citoyen, agent de santé (ASC), superviseur et administrateur.

Le front est construit avec **Laravel + Blade + Tailwind CSS 4 + JavaScript**, branché sur le backend métier existant (MySQL, détection d'alertes, décisions, messages, référentiels).

## Fonctionnalités

### Accueil public

- Landing page éditoriale : hero arrondi avec image de camp médical, message de détection précoce, carrousel de 7 cartes, manifeste, grille Bento et section vidéo.
- Bouton unique « Écouter la page » pour une lecture vocale française hors ligne de l’ensemble du contenu.
- Bandeau institutionnel, chiffres clés, confidentialité, alertes locales dynamiques et garde-fous médicaux.
- Images optimisées dans `public/images/landing/`, sans dépendance JavaScript.

### Espace citoyen

- Accueil localisé (`/accueil`, Yamoussoukro par défaut, changement de localité).
- Signalement anonyme en deux étapes : symptômes, puis signes de gravité.
- Orientation graduée : vigilance faible, modérée ou élevée, avec conduite à tenir.
- Appel direct des secours au 185 en cas de vigilance élevée.
- Messages de prévention filtrés par localité et par type.
- Bouton unique « Écouter la page » sur le signalement, l’orientation et la prévention, pour les citoyens peu à l’aise avec la lecture.
- Règles d'évaluation et signes de gravité.

### Espace superviseur

- Tableau de bord avec indicateurs et graphiques Chart.js (par localité et par jour).
- Carte choroplèthe interactive des 14 districts administratifs (Leaflet + GeoJSON local), quatre niveaux de vigilance, filtre syndrome, infobulle et panneau de détail synchronisé.
- Exports hebdomadaires : CSV agrégé et rapport PDF via la vue d'impression institutionnelle.
- Filtres syndrome, localité et période (7, 30 ou 90 jours).
- Liste des alertes avec filtres par statut et journal des décisions.
- Détail d'une alerte : formule de détection, jauge, paramètres, historique.
- Décision : valider, rejeter ou clôturer avec commentaire obligatoire.
- Publication de messages de prévention, ciblage multi-localités et archivage.
- Paramètres de détection avec aperçu en direct des alertes déclenchées.

### Espace agent de santé (ASC)

- Signalement terrain dans la zone assignée au compte.
- Liste des signalements de la zone avec filtres Aujourd'hui, 7 jours et 30 jours.
- Compteurs cohérents avec les filtres.

### Espace administrateur

- Gestion des comptes : recherche, création, activation et désactivation.
- Référentiels : localités et syndromes, création et activation.
- Navigation par onglets entre localités et syndromes.

## Stack

- Laravel 13 / PHP 8.3+
- Blade
- Tailwind CSS 4 via `@tailwindcss/vite`
- Vite 8
- JavaScript natif
- Chart.js 4
- Leaflet 1.9.4 (CDN, sans tuiles cartographiques)
- MySQL 8

## Installation

```powershell
composer install
copy .env.example .env
# Renseigner DB_DATABASE, DB_USERNAME et DB_PASSWORD dans .env
php artisan key:generate
```

Le schéma métier de référence est `database/schema.sql`. Il crée la base `sentinelle` et toutes les tables. Importez-le via phpMyAdmin (Laragon) ou MySQL Workbench.

Puis chargez les données de démonstration :

```powershell
php artisan db:seed
```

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

Ouvrez <http://127.0.0.1:8000>.

> Le schéma métier est fourni dans `database/schema.sql`. Les migrations Laravel par défaut ne créent pas les tables métier : utilisez le fichier SQL puis les seeders.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
| --- | --- | --- |
| Superviseur | `superviseur@demo.local` | `Demo2026` |
| Agent de santé | `asc@demo.local` | `Demo2026` |
| Administrateur | `admin@demo.local` | `Demo2026` |

La page de connexion propose des boutons qui remplissent automatiquement ces identifiants.

## Routes principales

| Espace | URL |
| --- | --- |
| Accueil public | `/` |
| Citoyen | `/accueil`, `/signaler`, `/prevention`, `/regles` |
| Connexion | `/login` |
| Superviseur | `/superviseur`, `/superviseur/alertes`, `/superviseur/messages`, `/superviseur/parametres` |
| Rapports superviseur | `/superviseur/rapport-hebdomadaire.csv`, `/superviseur/rapport-hebdomadaire` |
| ASC | `/asc/signaler`, `/asc/signalements` |
| Administrateur | `/admin/users`, `/admin/localities`, `/admin/syndromes` |

## Conformité au cahier des charges

| Code | Statut | Preuve |
| --- | --- | --- |
| **P-O1** | Réalisé | Signalement citoyen anonyme et signalement ASC avec syndrome, date, localité, âge, sexe et foyer. Les deux remontent sur le tableau de bord. |
| **P-O2** | Réalisé | Orientation faible / modérée / élevée, conduite à tenir, mention de non-diagnostic, renvoi vers le centre de santé ou le 185. Règles consultables. |
| **P-O3** | Réalisé | Dashboard avec signalements par localité, courbe sur 30 jours et filtres syndrome, localité et période. |
| **P-O4** | Réalisé | Détection J-7 à J-1, référence sur 4 semaines, multiplicateur 2 et minimum 5. Paramètres modifiables avec aperçu. |
| **P-O5** | Réalisé | Validation, rejet et clôture avec commentaire, historique des événements. |
| **P-O6** | Réalisé | Messages ciblés par syndrome et localités, remontés en tête du fil après validation d'une alerte avec le repère « Alerte dans votre zone ». |
| **P-O7** | Réalisé | Authentification et contrôle des rôles côté serveur. Un ASC ne peut ni valider une alerte ni publier un message. |
| **P-O8** | Réalisé | 350 signalements fictifs, 8 localités, 45 jours et deux foyers injectés (Yamoussoukro, Abobo). Script `DemoSeeder` rejouable. |

### Bonus

P-B1 (traduction baoulé) n’est pas retenu : la traduction automatique non vérifiée n’a pas été conservée. L’accessibilité est traitée par une lecture vocale française native, décrite ci-dessous et dans `FICHE_SYNTHESE.md`.

**P-B5 — carte choroplèthe des districts** : la carte Leaflet affiche les 14 districts administratifs à partir du GeoJSON officiel stocké localement (`public/static/data/civ_districts.geojson`). Aucune tuile routière n'est chargée. Les polygones suivent quatre niveaux de vigilance (rouge, orange, ambre, vert), les étiquettes et les villes sont lisibles avec halo, et un filtre par syndrome recharge les données. Le survol affiche un tooltip complet ; un clic sur un district met en évidence ses localités dans le panneau de droite, et inversement.

**P-B6 — rapport hebdomadaire** : `Exporter CSV` télécharge un fichier agrégé par localité et syndrome, encodé en UTF-8 avec BOM et séparé par des points-virgules. `Exporter Rapport PDF` ouvre une vue d'impression institutionnelle (en-tête, indicateurs, alertes justifiées, messages de prévention, pied de page éthique) à imprimer ou enregistrer en PDF depuis le navigateur, sans dépendance supplémentaire.

Les bonus P-B1 à P-B4 ne sont pas revendiqués. Le détail figure dans `FICHE_SYNTHESE.md`.

### NF — Accessibilité

La landing page et les écrans citoyens P-O1, P-O2 et P-O6 disposent d’une **aide vocale française hors ligne** :

- `public/static/js/audio-reader.js` utilise `window.speechSynthesis` en `fr-FR` ;
- aucun fichier MP3 externe ni API distante n’est nécessaire ;
- chaque page dispose d’un seul bouton « Écouter la page » qui lit le contenu complet, découpé en segments pour les longues pages ;
- le bouton est accessible, avec `aria-label`, `aria-pressed` et retour visuel pendant la lecture ;
- un clic sur le bouton actif arrête la lecture ;
- un message discret s’affiche si le navigateur ne supporte pas la synthèse vocale.


## Design system

- Logo : œil protecteur bleu/vert, variantes claire et sombre dans `public/images/brand/`.
- Couleurs : teal `#0F5F5C`, menthe `#E6F0EE`, blanc, orange `#F77F00` utilisé avec parcimonie.
- Typographie : Plus Jakarta Sans, graisses 400 et 600.
- Rayons : 16 px pour les contrôles, 24 px pour les cartes.
- Espacement : grille de 8 px, marges latérales de 20 px.
- Statuts : toujours accompagnés d'un libellé texte, jamais de couleur seule.
- Carte : fond `#F8FAFC`, bordures blanches, niveaux `#B91C1C`, `#EE7600`, `#F7B948`, `#6BBF59`.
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
- `public/static/data/civ_districts.geojson` : limites des 14 districts, servies localement.
- `public/static/js/audio-reader.js` : lecture vocale française hors ligne via `speechSynthesis`.
- `public/images/brand/` : logo Sentinelle Santé, variantes claire/sombre et marque pour le favicon.
- `public/images/landing/` : photographies optimisées pour la landing page.
- `public/videos/landing/presentation.mp4` : vidéo de présentation dans la section basse, sans audio et optimisée pour le web.
- `resources/views/asc/` : signalement terrain et mes signalements.
- `resources/views/admin/` : comptes, localités, syndromes.
- `resources/css/app.css` : tokens Tailwind et composants du design system.
- `resources/js/app.js` : filtres, onglets, dialogues, toasts, dashboard Chart.js, aperçu des seuils.

## Tests

```powershell
php artisan test
```

Les onze tests couvrent le rendu de la connexion, les règles du classificateur de vigilance, le CSV (BOM, en-têtes, nom de fichier), la vue d'impression, l'API de la carte, la correspondance localités → districts et la présence des 14 géométries locales.

## Livrables

- `README.md` : présentation, installation, comptes et conformité.
- `journal_IA.md` : journal d'utilisation de l'IA au format demandé.
- `FICHE_SYNTHESE.md` : problème, solution, exigences réalisées, bonus et limites.
- `database/Seeders/DemoSeeder.php` : script de génération des 350 signalements.
- Archive `.zip` et commit Git final : à produire par l'équipe avant la remise.

## Sources

- OMS, *Maladies diarrhéiques* : <https://www.who.int/news-room/fact-sheets/detail/diarrhoeal-disease>
- Ministère de la Santé et de l'Hygiène Publique de Côte d'Ivoire : <https://www.sante.gouv.ci>
- Limites administratives : geoBoundaries, Côte d'Ivoire ADM1, source World Bank / OCHA, licence CC BY 4.0 : <https://www.geoboundaries.org>
- Règles de classement et de détection : cahier des charges DATA354, Sujet 1 (P-O2 et P-O4).

## Sécurité et cadre d'usage

- Les signalements citoyens sont anonymes et ne demandent ni nom ni téléphone.
- La localité d'un signalement ASC est forcée côté serveur.
- Les décisions d'alerte sont journalisées avec auteur, commentaire et horodatage.
- L'outil ne pose aucun diagnostic et ne recommande aucun médicament.
