# Audit de sécurité — WattAlert

Date : 29 novembre 2026. Périmètre : API Laravel (`api/`) et application Flutter (`mobile/`). Données de compteur simulées, déploiement local de démonstration (pas d'hébergement payant).

## Statut des 27 points

| # | Point | Statut |
|---|---|---|
| 1 | Authentification | En place : Sanctum, jetons révocables, expiration 30 j |
| 2 | Clés d'API | En place : jeton FCM mis en cache 50 min, aucune clé loggée ; credentials Firebase à fournir |
| 3 | Base de données | Durci : Eloquent, `.env` hors Git, SQLite en dev ; MySQL prod à configurer sans coût supplémentaire |
| 4 | HTTPS | Durci : `ForceHttps` et HSTS en production uniquement (local HTTP pour la démo) |
| 5 | Mots de passe | En place : cast `hashed` (bcrypt), minimum 8 caractères |
| 6 | Formulaires | En place : 32 Form Requests, validation serveur |
| 7 | XSS | Durci : échappement Blade, réponses JSON, en-tête CSP |
| 8 | Surveillance | Ajouté : table `security_events`, échecs de connexion, 403 admin, actions admin |
| 9 | Admin | En place : middleware `auth:sanctum` + `admin`, redirection invités |
| 10 | Requêtes | En place : Eloquent paramétré (un `selectRaw` statique sur agrégat) |
| 11 | Variables d'environnement | Ajouté : `wattalert:check-env`, `.env.example` sain, debug et cookies vérifiés |
| 12 | Rate limiting | Renforcé : auth 5–10/min + limite globale API 120/min (429 vérifié) |
| 13 | CORS | Ajouté : `config/cors.php`, origines et méthodes via `.env` |
| 14 | En-têtes | Ajouté : `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, CSP, HSTS en prod |
| 15 | Cookies | Durci : `http_only`, `same_site=lax`, `SESSION_SECURE_COOKIE` activable en prod |
| 16 | CSRF | En place : middleware web Laravel ; API stateless par jeton |
| 17 | Reset password | En place : code à 6 chiffres, 15 min, 5 tentatives, usage unique ; code retiré des logs |
| 18 | Uploads | Non applicable : aucune route d'upload dans le PFE |
| 19 | Paiements | Non applicable : la recharge est seulement enregistrée (cahier des charges) |
| 20 | Debug | Durci : `APP_DEBUG=false` par défaut, exception si debug actif en production |
| 21 | Dépendances | Corrigé : `composer update`, `composer audit` → 0 avis (5 CVE Symfony résolus) |
| 22 | Paquets | Vérifié : tous les paquets déclarés sont utilisés (tests, outils, agent) |
| 23 | Fichiers exposés | Vérifié : `.env` et clés hors Git, `public/` minimal |
| 24 | Historique Git | Vérifié : 37 commits, aucun secret suivi |
| 25 | Clés compromises | Aucune détectée ; rotation à faire si des identifiants Firebase réels sont fournis |
| 26 | Audit complet | Ce document |
| 27 | Tests et rapport | 56 tests PHPUnit verts, 14 tests Flutter verts, analyze sans erreur |

## Corrections apportées

- Middleware `ForceHttps` et `AddSecurityHeaders`, en-têtes vérifiés en HTTP réel.
- Limite globale `throttle:api` (120 req/min) vérifiée : 429 à la 121ᵉ requête.
- Journal `security_events` et `SecurityLogger` : échecs de connexion, accès admin refusés, actions admin.
- `wattalert:check-env` pour valider `APP_KEY`, base, debug, cookies et URL en production.
- `config/cors.php` avec origines autorisées configurables.
- Code de réinitialisation retiré des logs applicatifs.
- Mise à jour des dépendances : plus aucune vulnérabilité `composer audit`.
- Partage des compteurs : policy `view`/`update`/`delete` vérifiée via la table pivot (propriétaire, lecteur, éditeur) ; endpoints de partage réservés au propriétaire.

## Limites connues

- Démo locale en HTTP : HTTPS/HSTS ne s'activent qu'en environnement `production`.
- Notifications push réelles et connexion Google nécessitent les identifiants Firebase du projet (non fournis).
- Pas d'upload ni de paiement dans le périmètre, donc aucune validation spécifique à ces flux.
