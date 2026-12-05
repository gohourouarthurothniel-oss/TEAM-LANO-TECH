# Fiche de synthèse — Sentinelle Santé

**Sujet 1 — Détection des cas et sensibilisation sur les pandémies**
Hackathon DATA354 — 05 décembre 2026

## Problème traité

Les épidémies sont détectées trop tard : les malades consultent après plusieurs jours, les données des centres de santé remontent avec retard et les communautés isolées disposent de peu de moyens pour alerter. Les rumeurs et fausses informations compliquent ensuite l'adoption des gestes de prévention.

## Solution proposée

Sentinelle Santé est une plateforme web responsive de surveillance communautaire organisée autour de trois fonctions :

1. **Signaler** un cas suspect, sans compte et sans identité, depuis un téléphone.
2. **Détecter** automatiquement un regroupement anormal de cas par localité et par syndrome avec une règle transparente et paramétrable.
3. **Sensibiliser** les populations avec des messages validés par le superviseur, priorisés dans les zones en alerte.

Elle couvre quatre espaces : citoyen, agent de santé communautaire (ASC), superviseur de district et administrateur. Une landing page publique présente la démarche, les chiffres clés, les alertes locales, une section vidéo et les garde-fous médicaux. Une aide vocale française hors ligne facilite l’accès aux informations essentielles. Le superviseur dispose en plus d'une carte choroplèthe des 14 districts et d'exports CSV / PDF pour le rapport hebdomadaire.

## Exigences réalisées

| Code | Statut | Preuve dans le prototype |
| --- | --- | --- |
| **P-O1** | Réalisé | Formulaire citoyen anonyme (syndrome, date, localité, âge, sexe, foyer) et formulaire ASC connecté. Les deux créent des signalements visibles sur le tableau de bord. |
| **P-O2** | Réalisé | Questions de gravité, classement faible / modéré / élevé, conduite à tenir, mention « Cet outil ne pose pas de diagnostic », orientation vers le centre de santé ou le 185. Règles consultables dans l'application. |
| **P-O3** | Réalisé | Tableau de bord : signalements par localité, courbe quotidienne sur 30 jours, filtres syndrome, localité et période. La localité la plus touchée est mise en avant. |
| **P-O4** | Réalisé | Règle par défaut : 7 jours récents, référence de 4 semaines, multiplicateur 2, minimum 5. Paramètres modifiables par le superviseur avec aperçu en direct. Chaque alerte affiche cas récents, moyenne de référence et seuil. |
| **P-O5** | Réalisé | Validation, rejet et clôture avec commentaire obligatoire. Journal des événements et historique consultables sur la liste et le détail des alertes. |
| **P-O6** | Réalisé | Création de messages (titre, texte, syndrome, localités). Après validation d'une alerte, le message lié remonte en tête du fil citoyen avec le repère « Alerte dans votre zone ». |
| **P-O7** | Réalisé | Authentification des ASC, superviseurs et administrateurs. Contrôle des rôles côté serveur : un ASC ne peut ni valider une alerte ni publier un message. |
| **P-O8** | Réalisé | `DemoSeeder` : 350 signalements fictifs, 8 localités, 45 jours, foyer de 12 cas à Yamoussoukro et second foyer à Abobo. Une alerte est validée, l'autre attend une décision. Le script est rejouable avec `php artisan db:seed`. |

## Fonctionnalités bonus

| Code | Statut | Preuve dans le prototype |
| --- | --- | --- |
| **P-B1** — langue locale | Non réalisé | Traduction baoulé non retenue : le choix a été fait de ne pas livrer une traduction automatique non vérifiée. L’accessibilité vocale française est traitée dans la section NF — Accessibilité. |
| **P-B2** — assistant anti-rumeurs | Non réalisé | — |
| **P-B3** — hors connexion avec synchronisation | Non réalisé | — |
| **P-B4** — canal SMS / USSD / messagerie | Non réalisé | — |
| **P-B5** — carte interactive des alertes | Réalisé | Carte choroplèthe Leaflet des 14 districts administratifs, GeoJSON officiel stocké localement, sans tuiles. Quatre niveaux de vigilance (rouge, orange, ambre, vert), étiquettes avec halo, villes de repère, tooltip complet, filtre syndrome et synchronisation bidirectionnelle avec la liste des localités. |
| **P-B6** — rapport hebdomadaire PDF ou CSV | Réalisé | `Exporter CSV` : fichier agrégé `rapport_hebdomadaire_district_AAAA-MM-JJ.csv`, UTF-8 BOM, séparateur `;`. `Exporter Rapport PDF` : vue d'impression A4 institutionnelle avec indicateurs, alertes justifiées, messages de prévention et pied de page éthique, imprimable sans dépendance. |

Le GeoJSON, les agrégations et les exports sont locaux. Leaflet est chargé depuis un CDN, sans aucune tuile cartographique. P-B5 et P-B6 sont réalisés ; P-B1 à P-B4 ne sont pas revendiqués.

## NF — Accessibilité

- Un seul bouton « Écouter la page » par page, sur la landing page et les écrans citoyens P-O1, P-O2 et P-O6.
- Lecture de l’ensemble du contenu de la page, découpé en segments pour les textes longs.
- Utilisation de l’API native `window.speechSynthesis` en `fr-FR`, sans fichier MP3 ni service externe.
- Bouton accessible avec retour visuel pendant la lecture ; un second clic arrête la lecture.
- Message discret si la synthèse vocale n’est pas disponible.

## Garde-fous respectés

- Aucun nom ni numéro de téléphone demandé au citoyen ; la localité est le niveau géographique conservé.
- Aucun diagnostic et aucune recommandation de médicament. La phrase de prudence est présente sur tous les écrans citoyens.
- Mots de passe hachés, droits vérifiés côté serveur, `.env` exclu du dépôt.
- Messages de prévention rédigés et validés par le superviseur.
- Sources affichées pour les connaissances de santé publiques.

## Limites connues

- Les bonus P-B1 à P-B4 ne sont pas implémentés.
- La traduction baoulé a été volontairement abandonnée pour ne pas livrer une traduction non vérifiée. L’aide vocale française reste disponible.
- Le GeoJSON et les exports sont servis localement ; Leaflet CSS/JS est chargé depuis un CDN. L'application dépend d'un serveur local et de MySQL ; il n'y a pas de synchronisation hors connexion.
- Les tracés des districts proviennent de geoBoundaries (World Bank / OCHA, 2016) et servent à la visualisation, pas à un usage géographique officiel.
- Le rapport PDF est produit par l'impression du navigateur (`Imprimer / Enregistrer en PDF`) afin d'éviter une bibliothèque lourde.
- La police est chargée depuis Google Fonts ; un repli système est prévu si Internet est indisponible.
- Les données sont fictives et servent uniquement à la démonstration.
- L'archive `.zip` et le commit final de référence restent à produire par l'équipe avant la remise.

## Accès à la démonstration

| Rôle | Identifiant | Mot de passe |
| --- | --- | --- |
| Superviseur | `superviseur@demo.local` | `Demo2026` |
| Agent de santé | `asc@demo.local` | `Demo2026` |
| Administrateur | `admin@demo.local` | `Demo2026` |

Application : `http://127.0.0.1:8000`
Documentation : `README.md`
Journal IA : `journal_IA.md`
Script de données : `database/Seeders/DemoSeeder.php`
