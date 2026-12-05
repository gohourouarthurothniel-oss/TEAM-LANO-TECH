# Journal d'utilisation de l'IA — Sentinelle Santé

**Équipe :** Sentinelle Santé — Sujet 1 DATA354
**Date :** 05 décembre 2026
**Outil principal :** OpenCode (agent de codage) — modèle DeepSeek V4.1 Flash
**Guides de conception consultés :** skills locaux `frontend-design` et `design-motion-principles`

Ce journal recense les usages significatifs de l'IA pendant le sprint. Chaque entrée indique la demande, ce qui a été conservé après relecture et ce qui a été corrigé ou rejeté.

| # | Tâche | Résumé de la demande | Ce qui a été conservé | Ce qui a été corrigé ou décidé |
| --- | --- | --- | --- | --- |
| 1 | Analyse du cahier des charges et du backend | Lire le sujet officiel, cartographier les routes, contrôleurs, modèles, services et seeders, puis construire le front sans casser le métier. | Architecture Laravel, modèles, contrôleurs, services `AlertDetector` et `VigilanceClassifier`, seeders. | Vérification manuelle de la règle P-O4 : fenêtre J-7 à J-1, référence J-35 à J-8, moyenne sur 4 semaines, minimum de 5 cas. Aucune règle métier réécrite sans contrôle. |
| 2 | Design system Tailwind | Créer les tokens et composants Sentinelle à partir de la maquette : teal, menthe, blanc, orange parcimonieux, une police, deux rayons, pas de gradient. | Palette, typographie Plus Jakarta Sans, rayons 16/24 px, composants cartes, boutons, champs, chips, statuts. | Retrait des gradients et effets de verre. Correction de l'ordre des media queries qui masquait la barre latérale sur PC. Ajout de `height: 100dvh` pour que la barre inférieure reste fixe sur mobile. |
| 3 | Vues citoyen | Construire l'accueil, le signalement en deux étapes, l'orientation, le résultat, la prévention et les règles avec les données réelles. | Parcours, libellés et ton de la maquette. | Localité par défaut alignée sur Yamoussoukro. Un message général n'est plus étiqueté « alerte ». Ajout des sources OMS et ministère. Mention « validé par le superviseur » dans le fil. |
| 4 | Vues superviseur | Dashboard Chart.js, liste et détail des alertes, décisions, messages et paramètres. | API `summary`, `series`, `latest`, contrôleurs de décision et de messages. | Correction du préfixe de route `supervisor.*` utilisé par la navigation. Compteurs de statut, alignement de la barre de décision, redirection après publication, aperçu des seuils. |
| 5 | Vues ASC et administrateur | Formulaire terrain, liste filtrée, comptes et référentiels. | Contrôleurs et validations existants. | Filtres de période côté serveur avec compteurs cohérents (1 / 15 / 35). Interrupteurs accessibles de 44 px. Dialogues avec focus et fermeture au clavier. |
| 6 | JavaScript | Ajouter filtres, onglets, dialogues, toasts, graphiques et aperçu des paramètres sans framework lourd. | JavaScript natif et Chart.js. | Correction d'un bug de compteur (`data-counter` posé sur les spans), de l'identifiant `loginForm` manquant, du bouton d'actualisation des alertes sans action, de l'aperçu asynchrone et des barres de défilement horizontales. |
| 7 | Intégration backend | Brancher les vues sur le backend existant sans dupliquer la logique métier. | Modèles, services, seeders et règles de détection. | Clé primaire de `settings` corrigée (`key`), commentaire de décision porté à 5 caractères, localité et messages ajoutés à l'accueil, localité par défaut du fil, filtres ASC, redirections messages. |
| 8 | Tests et vérification | Vérifier les parcours et la suite de tests. | Tests du classificateur de vigilance. | Le test par défaut qui interrogeait `/` sur SQLite sans tables métier a été remplacé par un test du rendu de la connexion. Six tests passent à cette étape. Parcours vérifiés en 390, 768, 1024 et 1440 px. |
| 9 | Données de démonstration P-O8 | Vérifier 300 signalements, 8 localités, 45 jours et un foyer injecté. | `DemoSeeder` et `BaseSeeder`. | Noms des comptes alignés sur la maquette, mot de passe `Demo2026`. Vérification : 350 signalements, foyer Yamoussoukro avec 12 cas pour un seuil de 5, second foyer Abobo avec 5 cas, et deux alertes dont une validée. |
| 10 | Garde-fous et livrables | Vérifier les limites médicales, les sources et compléter les livrables. | Mention « Cet outil ne pose pas de diagnostic », anonymat, aucune recommandation de médicament. | Ajout des sources de santé, de la mention de validation superviseur, de cette fiche et de la fiche de synthèse. |
| 11 | Carte P-B5 | Remplacer la carte SVG par une vraie carte choroplèthe des 14 districts de Côte d'Ivoire, avec filtre syndrome et panneau synchronisé. | Leaflet 1.9.4 via CDN, GeoJSON ADM1 local téléchargé par `download_geojson.py`, agrégation par district, quatre niveaux de vigilance, étiquettes avec halo, villes de repère, tooltips et synchronisation carte ↔ liste. | Contrôle des polygones et du cadrage `fitBounds`, du fond `#F8FAFC`, des couleurs `#B91C1C`, `#EE7600`, `#F7B948`, `#6BBF59`, des appels de légende Abidjan/Yamoussoukro et de l'accessibilité clavier. Aucune tuile routière n'est chargée. |
| 12 | Rapport P-B6 | Exporter le rapport hebdomadaire en CSV et en PDF sans dépendance lourde. | Export CSV en flux avec BOM UTF-8 et séparateur `;`, vue d'impression A4 institutionnelle avec indicateurs, alertes, messages et pied de page éthique. | Choix de l'impression navigateur pour le PDF plutôt qu'une bibliothèque. Contrôle du nom de fichier, des colonnes agrégées, de la période J-7 à J-1 et de l'absence de données nominatives. Ajout de trois tests : CSV, vue d'impression et API de la carte. |
| 13 | Landing page publique | Créer une page d'accueil éditoriale inspirée de la maquette fournie, avec hero arrondi, carrousel en arc, manifeste et grille Bento. | Hero image de camp médical, 7 cartes CSS perspective, bandeau institutionnel, manifeste, Bento, alertes dynamiques, section vidéo et footer de prudence médicale. Palette alignée sur le site de base (teal, menthe, orange). | Adaptation de l'image fournie en fond de hero, compression de la vidéo et déplacement dans une section dédiée en bas de page. Vérification mobile (320 à 390 px) et desktop (1440 px) sans débordement horizontal, cartes défilables et CTA de 48 px. |
| 14 | Accessibilité vocale française | Remplacer l’essai bilingue FR/Baoulé par une aide vocale française fiable, hors ligne, sur la landing page et les écrans citoyens P-O1, P-O2 et P-O6. | `public/static/js/audio-reader.js`, `window.speechSynthesis` en `fr-FR`, un seul bouton « Écouter la page » par page, lecture du contenu complet par segments, arrêt au second clic et message discret en cas d’indisponibilité. | Décision de retirer P-B1 : une traduction baoulé automatique non vérifiée aurait été risquée pour un contenu de santé. La synthèse vocale française native est disponible hors connexion, sans fichiers MP3 ni API. Les attributs de traduction et le sélecteur de langue ont été supprimés ; les textes français restent dans les templates. Vérification du contenu lu, de l’arrêt au second clic et de l’affichage mobile/desktop. |
| 15 | Identité visuelle | Utiliser le logo fourni sur la plateforme. | Logo original conservé en variante claire et sombre, marque seule pour le favicon, intégration dans la landing page, la sidebar, la connexion et le rapport imprimé. | Création de `logo-light.svg`, `logo-dark.svg` et `logo-mark.svg`, remplacement des anciens boucliers génériques, vérification de la lisibilité sur fonds teal et blanc. |
| 16 | Page de connexion | Reprendre l’esprit de la maquette de connexion en deux panneaux, avec une identité médicale et les couleurs Sentinelle. | Carte arrondie, panneau teal avec logo et marque, formulaire blanc à droite, badges, champs, comptes de démonstration et liens de retour. | Adaptation sans ajouter de fournisseur social externe : les boutons Google/Facebook de la maquette ont été remplacés par les comptes de démonstration existants. Conservation des identifiants, du CSRF, du toggle mot de passe et du test « Espace professionnel ». |

## Ce que l'IA n'a pas décidé seul

- Les règles de classement et de détection proviennent du cahier des charges et du backend validé par l'équipe.
- Les messages de prévention sont rédigés et publiés par le superviseur dans l'application.
- Aucun service d'IA en ligne n'est appelé par l'application finale. Aucune clé d'API n'est donc stockée dans le dépôt.
- Les données de démonstration sont fictives. Aucune donnée personnelle réelle n'a été utilisée.
- Les textes de santé affichés restent informatifs et ne constituent ni un diagnostic ni une prescription.

## Relecture critique

L'IA a produit beaucoup de code d'interface. Les points les plus utiles ont été les suivants :

- génération rapide des vues et des composants répétitifs ;
- aide au diagnostic des incohérences de navigation et de comptage ;
- vérification systématique des parcours sur plusieurs largeurs d'écran ;
- production de la carte choroplèthe Leaflet et des agrégations d'export à partir des données existantes.

Une limite doit être rappelée à l'oral : les tracés de la carte restent approximatifs et servent à situer les localités, pas à un usage géographique officiel.

Les points qui ont demandé une correction humaine ou une vérification stricte :

- l'ordre des règles CSS et le comportement responsive ;
- les compteurs et les libellés de statut ;
- le branchement exact des routes et des contrôleurs Laravel ;
- la cohérence entre le cahier des charges, les données seedées et l'interface.
