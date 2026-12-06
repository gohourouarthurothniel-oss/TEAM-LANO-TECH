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
- Rafraîchissement silencieux toutes les 5 secondes via `/superviseur/live-data`, avec cache court côté serveur : polygones, marqueurs, KPI, liste et Chart.js se mettent à jour sans recharger la page.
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
- **Historique** — import de `database/schema.sql` via phpMyAdmin (Laragon) ou MySQL Workbench, puis `php artisan db:seed`.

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

Ouvrez <http://127.0.0.1:8000>.

> `php artisan migrate:fresh --seed` reconstruit toute la base. Les migrations `0001_01_01_000003_create_sentinelle_domain_tables.php` reprennent le schéma de `database/schema.sql`, ce qui rend la commande unique fiable sur une base neuve.

## Comptes professionnels de démonstration (remise 2.7)

Aucune inscription publique n'est disponible : les comptes sont créés par le seeder avec `Hash::make()`.

| Rôle                          | E-mail                                 | Mot de passe       |
| ----------------------------- | -------------------------------------- | ------------------ |
| Administrateur                | `admin@sentinelle-sante.ci`            | `Admin@2026`       |
| Superviseur                   | `superviseur@sentinelle-sante.ci`      | `Superviseur@2026` |
| Superviseur                   | `aicha.kone@sentinelle-sante.ci`       | `Superviseur@2026` |
| Agent de santé (Yamoussoukro) | `asc.yamoussoukro@sentinelle-sante.ci` | `Asc@2026`         |
| Agent de santé (Bouaké)       | `asc.bouake@sentinelle-sante.ci`       | `Asc@2026`         |

La page `/pro/login` propose des boutons qui remplissent automatiquement les trois identifiants principaux. Le tableau complet ci-dessus doit être conservé pour la remise.

## Routes principales

| Espace                    | URL                                                                                        |
| ------------------------- | ------------------------------------------------------------------------------------------ |
| Accueil public            | `/`                                                                                        |
| Citoyen                   | `/accueil`, `/signaler`, `/prevention`, `/regles`                                          |
| Connexion professionnelle | `/pro/login` (`/login` redirige vers cette page)                                           |
| Superviseur               | `/superviseur`, `/superviseur/alertes`, `/superviseur/messages`, `/superviseur/parametres` |
| Rapports superviseur      | `/superviseur/rapport-hebdomadaire.csv`, `/superviseur/rapport-hebdomadaire`               |
| ASC                       | `/asc/signaler`, `/asc/signalements`                                                       |
| Administrateur            | `/admin/users`, `/admin/localities`, `/admin/syndromes`                                    |

## Conformité au cahier des charges

| Code     | Statut  | Preuve                                                                                                                                                                                                                                                                                                                         |
| -------- | ------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **P-O1** | Réalisé | Signalement citoyen anonyme et signalement ASC avec un ou plusieurs syndromes, date, localité, âge, sexe et foyer. Le premier syndrome reste le syndrome principal historique ; la table pivot `report_syndrome` conserve tous les syndromes déclarés.                                                                         |
| **P-O2** | Réalisé | Orientation faible / modérée / élevée, conduite à tenir, mention de non-diagnostic, renvoi vers le centre de santé ou le 185. Règles consultables.                                                                                                                                                                             |
| **P-O3** | Réalisé | Dashboard avec signalements par localité, courbe sur 30 jours et filtres syndrome, localité et période. Les filtres par syndrome utilisent la table pivot, donc les syndromes secondaires sont comptés.                                                                                                                        |
| **P-O4** | Réalisé | Détection J-7 à J-1, référence sur 4 semaines, multiplicateur 2 et minimum 5. Paramètres modifiables avec aperçu.                                                                                                                                                                                                              |
| **P-O5** | Réalisé | Validation, rejet et clôture avec commentaire, historique des événements.                                                                                                                                                                                                                                                      |
| **P-O6** | Réalisé | Messages ciblés par syndrome et localités, remontés en tête du fil après validation d'une alerte avec le repère « Alerte dans votre zone ».                                                                                                                                                                                    |
| **P-O7** | Réalisé | Authentification et contrôle des rôles côté serveur. Un ASC ne peut ni valider une alerte ni publier un message.                                                                                                                                                                                                               |
| **P-O8** | Réalisé | 357 signalements fictifs sur J-45 à J-1, 8 localités, bruit de fond de 1 à 2 cas/semaine sur J-35 à J-8, et foyer injecté à Yamoussoukro (fièvre avec éruption) avec 9 cas récents. L'alerte est calculée automatiquement au seed : 9 cas ≥ max(5 ; 2 × 1,0) = 5, statut « en attente ». `php artisan db:seed` est idempotent. |

### Bonus

**P-B5 — carte choroplèthe des districts** : la carte Leaflet affiche les 14 districts administratifs à partir du GeoJSON officiel stocké localement (`public/static/data/civ_districts.geojson`). Aucune tuile routière n'est chargée. Les polygones suivent quatre niveaux de vigilance (rouge, orange, ambre, vert), les étiquettes et les villes sont lisibles avec halo, et un filtre par syndrome recharge les données. Le survol affiche un tooltip complet ; un clic sur un district met en évidence ses localités dans le panneau de droite, et inversement.

**P-B6 — rapport hebdomadaire** : `Exporter CSV` télécharge un fichier agrégé par localité et syndrome, encodé en UTF-8 avec BOM et séparé par des points-virgules. `Exporter Rapport PDF` ouvre une vue d'impression institutionnelle (en-tête, indicateurs, alertes justifiées, messages de prévention, pied de page éthique) à imprimer ou enregistrer en PDF depuis le navigateur, sans dépendance supplémentaire.

### NF — Accessibilité

- Barre latérale repliable sur desktop, avec état mémorisé dans `localStorage` et infobulles sur les icônes.
- Menu tiroir mobile avec backdrop, fermeture au clic extérieur, à la touche Échap ou après un clic sur un lien.
- Cibles tactiles généreuses, focus visible, libellés ARIA et mise en évidence de la route active.
- Compteur d’alertes en attente affiché dans la navigation superviseur.
- Carte de sélection de localité utilisable à la souris et au clavier dans l’espace administrateur.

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

Les 19 tests (95 assertions) couvrent le rendu de la connexion professionnelle, les règles du classificateur de vigilance, le CSV (BOM, en-têtes, nom de fichier), la vue d'impression, l'API de la carte, la correspondance localités → districts, la présence des 14 géométries locales, le volume et le déclenchement de l'alerte P-O8, la visibilité de l'alerte « En attente » chez le superviseur, l'authentification des cinq comptes de remise, la redirection des utilisateurs connectés vers leur espace et l'isolation des rôles (un ASC ne peut pas accéder aux routes superviseur ou admin).

## Livrables

- `README.md` : présentation, installation, comptes et conformité.
- `journal_IA.md` : journal d'utilisation de l'IA au format demandé.
- `FICHE_SYNTHESE.md` : problème, solution, exigences réalisées, bonus et limites.
- `database/seeders/DemoSeeder.php` : génération idempotente des 357 signalements et du foyer déclencheur P-O8.
- Archive `.zip` et commit Git final : à produire par l'équipe avant la remise.

## Sources

- OMS, _Maladies diarrhéiques_ : <https://www.who.int/news-room/fact-sheets/detail/diarrhoeal-disease>
- Ministère de la Santé et de l'Hygiène Publique de Côte d'Ivoire : <https://www.sante.gouv.ci>
- Limites administratives : geoBoundaries, Côte d'Ivoire ADM1, source World Bank / OCHA, licence CC BY 4.0 : <https://www.geoboundaries.org>
- Règles de classement et de détection : cahier des charges DATA354, Sujet 1 (P-O2 et P-O4).

## Sécurité et cadre d'usage

- Les signalements citoyens sont anonymes et ne demandent ni nom ni téléphone.
- La localité d'un signalement ASC est forcée côté serveur.
- Les décisions d'alerte sont journalisées avec auteur, commentaire et horodatage.
- L'outil ne pose aucun diagnostic et ne recommande aucun médicament.
