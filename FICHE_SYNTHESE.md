# Fiche de synthèse — Sentinelle Santé

**Hackathon IA — ADUTI Digital Day 2026 · Sujet 1 : Détection des cas et sensibilisation sur les pandémies**
Équipe Sentinelle Santé · Sprint des 05–06 décembre 2026 · DATA354

## Problème traité

Les épidémies sont détectées trop tard : les malades consultent après plusieurs jours, les données des centres de santé remontent avec retard et les communautés isolées ont peu de moyens pour alerter. Les rumeurs freinent ensuite l'adoption des gestes de prévention.

## Solution proposée

Sentinelle Santé est une plateforme web responsive de surveillance communautaire :

1. **Signaler** un cas suspect sans compte ni identité, depuis un téléphone.
2. **Détecter** un regroupement anormal par localité et syndrome avec une règle explicite : J-7 à J-1, référence J-35 à J-8, multiplicateur 2, minimum 5.
3. **Sensibiliser** avec des messages validés par le superviseur, prioritaires dans les zones en alerte.

Quatre espaces (citoyen, ASC, superviseur, administrateur), une landing page publique, une carte des 14 districts, un suivi temps réel et des exports CSV/PDF. Le scénario imposé est couvert de bout en bout.

## Exigences réalisées

| Code | Statut | Preuve dans le prototype |
| --- | --- | --- |
| **P-O1** | Réalisé | Formulaires citoyen anonyme et ASC : quatre syndromes du sujet, date exacte, localité, âge, sexe, foyer ; pivot `report_syndrome`. |
| **P-O2** | Réalisé | Vigilance faible/modérée/élevée, conduite à tenir, mention non-diagnostic, règles consultables, SAMU 185. |
| **P-O3** | Réalisé | Dashboard par localité, courbe 30 jours, filtres syndrome, localité et période via le pivot. |
| **P-O4** | Réalisé | Détection J-7 → J-1, référence J-35 → J-8, multiplicateur 2, minimum 5 ; paramètres modifiables avec aperçu. |
| **P-O5** | Réalisé | Validation, rejet et clôture avec commentaire ; historique horodaté. |
| **P-O6** | Réalisé | Messages ciblés ; alerte validée → message en tête du fil avec repère. |
| **P-O7** | Réalisé | Connexion `/pro/login` puis code OTP à 6 chiffres (hash, 10 min, 5 essais, renvoi) ; code envoyé dès la création du compte ; rôles contrôlés côté serveur ; ASC sans validation ni publication. |
| **P-O8** | Réalisé | 357 signalements, 8 localités, J-45 → J-1, foyer Yamoussoukro (9 cas) ; seed et `database/demo-data.sql`. |

## Fonctionnalités bonus

| Code | Statut | Preuve dans le prototype |
| --- | --- | --- |
| **P-B1** — langue locale | Non réalisé | Traduction non vérifiée écartée. |
| **P-B2** — assistant anti-rumeurs | Non réalisé | — |
| **P-B3** — hors connexion | Non réalisé | — |
| **P-B4** — canal SMS / USSD | Non réalisé | — |
| **P-B5** — carte interactive | Réalisé | Leaflet local, 14 districts, quatre niveaux, filtre syndrome, tooltip et panneau synchronisé. |
| **P-B6** — rapport hebdomadaire | Réalisé | CSV UTF-8/BOM et PDF A4 par impression, alertes et messages inclus. |

## Garde-fous et limites connues

- **Garde-fous :** anonymat, aucun diagnostic ni médicament, messages validés par le superviseur, rôles serveur, OTP professionnel à 6 chiffres (hash, 10 min, 5 essais), mots de passe hachés, clés hors dépôt, formulaire en moins d'une minute.
- P-B1 à P-B4 non implémentés.
- Données fictives ; `database/demo-data.sql` figé au 06/12/2026, régénérable par `php artisan db:seed`.
- En local, l’envoi réel peut être activé par SMTP ; le code reste affiché pour les comptes de démonstration. En production, configurer un SMTP réel et l’encart disparaît.
- Districts geoBoundaries pour la visualisation ; PDF par impression navigateur ; application locale sans synchronisation hors connexion.
- Remise selon l'annexe C (dépôt Git, archive `.zip`, SHA256).

Vérifications : **38 tests, 342 assertions**, build Vite, import SQL validé, 357 signalements et 357 pivots.

**Accès :** `http://127.0.0.1:8000` · citoyen `/accueil` · pro `/pro/login` puis `/pro/verify-otp` · comptes et installation dans `README.md` · journal dans `journal_IA.md`.
