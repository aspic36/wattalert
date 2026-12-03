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

## Contre-audit — 3 décembre 2026

Revue statique des routes, contrôleurs, policies, vues et du code Flutter, puis preuves de concept HTTP sur une instance locale jetable (base SQLite temporaire dans `/tmp`, `.env` du projet intact, aucune donnée réelle touchée). Aucune valeur secrète n'est reproduite ci-dessous.

| Criticité | Nombre |
|---|---|
| Critique | 3 |
| Élevé | 5 |
| Moyen | 6 |
| Faible | 4 |

Les points 9, 12 et 17 du bilan du 29 novembre sont à revoir : le compte admin de démo est public, le 429 est contournable et le reset admin écrase les mots de passe avec une valeur fixe. La signature de l'APK et le canal de mise à jour n'étaient pas couverts.

### Critique

**C1. Compte admin de démo créé par défaut et affiché sur la page de connexion**

`api/database/seeders/DemoSeeder.php:21` (mot de passe en constante), `api/database/seeders/DatabaseSeeder.php:14-17` (appelé par défaut), `api/resources/views/admin/login.blade.php:55` (identifiants en clair), `README.md:39`, `docs/api.md:10`, `docs/wattalert-postman.json`.

Preuve active : `GET /admin/login` renvoie « Compte démo : … » en clair. Un déploiement fait avec `--seed` expose un admin dont le mot de passe est public dans le dépôt et dans la documentation.

Correctif : générer le mot de passe depuis une variable secrète sans valeur par défaut, conditionner le seeder à l'environnement local, retirer l'affichage et imposer le changement à la première connexion.

**C2. APK de release signée avec la clé de debug**

`mobile/android/app/build.gradle.kts:34-36` : `signingConfig = signingConfigs.getByName("debug")`.

La clé debug Android est publique et identique sur toutes les machines. N'importe qui peut produire un APK du même package avec une signature valide et se faire installer comme mise à jour officielle. À considérer comme compromis.

Correctif : keystore de release hors dépôt, `key.properties` ignoré, signature en CI via secret.

**C3. Canal de mise à jour en HTTP clair, sans intégrité ni allowlist**

`mobile/lib/core/updater/app_updater.dart:23,31-49` (URL HTTP fixe en LAN, aucun hash/signature), `mobile/lib/shared/widgets/update_dialog.dart:22-25`, `mobile/android/app/src/main/kotlin/bj/wattalert/wattalert_mobile/MainActivity.kt:19-28` (`ACTION_VIEW` sur l'URL reçue), `apk/version.json:4`, `mobile/android/app/src/main/AndroidManifest.xml:5` (`usesCleartextTraffic="true"` global).

Un attaquant sur le même réseau modifie `version.json` ; l'URL est ouverte sans validation de schémas ni d'hôte, sans vérification de l'APK, et le mode « obligatoire » empêche le refus. Exécution de code possible.

Correctif : HTTPS avec certificat valide, hash SHA-256 ou signature épinglé côté client, allowlist `https:` + hôte attendu, suppression du trafic clair global.

### Élevé

**E1. Reset admin vers une valeur fixe** — `api/app/Http/Controllers/AdminWebController.php:88-93` : `config('app.demo_password', …)` avec une valeur littérale de repli ; la clé de configuration n'existe pas. N'importe quel compte peut être remis au mot de passe connu, puis réutilisé après reconnexion (`tokens()->delete()` ne bloque pas un nouveau login).

**E2. Throttle contournable par `X-Forwarded-For` forgé** — `api/bootstrap/app.php:28-34` (`trustProxies(at: '*')` avec tous les en-têtes), `api/app/Providers/AppServiceProvider.php:41-42` (clé basée sur `ip()`).

Preuve active : 8 tentatives sur `/api/login` avec la même IP → `422` ×6 puis `429` ×2 ; avec un `X-Forwarded-For` différent à chaque requête → `422` ×8, aucun 429.

Correctif : IP de proxies explicites via configuration, ne faire confiance qu'aux en-têtes nécessaires, bloquer l'accès direct au backend.

**E3. Aucune limitation de tentatives sur le back-office** — `api/routes/web.php:10` (pas de `throttle`), `api/bootstrap/app.php:26-27` (le throttle ne s'applique qu'au groupe `api`). Preuve active : 8 POST `/admin/login` → `302` ×8. Aucun échec web journalisé dans `security_events`.

**E4. Jeton et mot de passe transmis en clair** — `mobile/lib/core/api/api_client.dart:34-37` (`http://…/api`), `mobile/android/app/src/main/AndroidManifest.xml:5`, `README.md:14-18`. Sur un Wi-Fi hostile, login, reset et jetons Bearer sont interceptables.

**E5. Déconnexion locale sans révocation serveur** — `mobile/lib/core/auth/auth_notifier.dart:41-46`, `lib/features/settings/screens/settings_tab.dart:148-156`. Le jeton volé reste valable côté serveur après « Se déconnecter ».

### Moyen

- **M1. Énumération de comptes** — `api/app/Services/PasswordResetService.php:46-50`. Preuve active : `/api/reset-password` répond « Identifiant inconnu. » pour un compte absent et « Code invalide ou expiré. » pour un compte existant.
- **M2. Cache hors ligne inter-comptes** — `mobile/lib/core/storage/offline_cache.dart:6,9-25` : clés globales non prefixées par utilisateur, non purgées à la déconnexion ni à la suppression de compte. Données d'un compte visibles par un autre sur le même téléphone en mode avion.
- **M3. Fichiers Firebase non ignorés** — `mobile/android/.gitignore:10-14` couvre les keystores mais pas `google-services.json` ni `service-account*.json`.
- **M4. Cookies de session** — `api/.env.example:35` (`SESSION_SECURE_COOKIE=false`) : une copie en production donne des cookies sans attribut `Secure`.
- **M5. Aucun CI/CD versionné** : aucun workflow, donc aucun `composer audit`/scan de secrets automatique avant mise en production.
- **M6. Mise à jour « obligatoire » contournable** — `mobile/lib/shared/widgets/update_dialog.dart:14-20` : seul `barrierDismissible`/`canPop` est bloqué, aucune garde dans le routeur.

### Faible

- **F1.** `api/app/Http/Controllers/Api/MeterController.php:137-149` : un simple `viewer` voit les numéros de téléphone de tous les co-partagés.
- **F2.** `mobile/lib/core/api/api_client.dart:23-29` : tout 401 déconnecte immédiatement, sans refresh.
- **F3.** `mobile/android/app/src/main/kotlin/.../MainActivity.kt:34-48` : données du widget conservées après déconnexion.
- **F4.** `api/config/sanctum.php:53` : jetons 30 jours sans rotation.

### Ordre de correction recommandé

1. C1 + E1 : sortir les identifiants de démo du chemin de production et du code, forcer le changement de mot de passe.
2. C2 + C3 + E4 : keystore de release, canal de mise à jour signé en HTTPS, API en HTTPS — c'est la chaîne qui permet la substitution d'application.
3. E2 + E3 : proxies explicites, throttle sur `/admin/login`, journalisation des échecs web.
4. E5 + M2 + F3 : révocation du jeton et purge des données locales à la déconnexion.
5. M1 + M3 + M4 + M5 : messages génériques, `.gitignore` Firebase, cookies sûrs, CI avec audits.

### Ce qui reste sain

Aucun secret à haute entropie dans les 41 commits ; `composer audit` et `npm audit` → 0 avis ; pas d'IDOR sur les compteurs (authorize + policies vérifiés) ; SQL paramétré ; Blade échappé et CSRF présent ; reset par code (6 chiffres, 15 min, 5 tentatives, usage unique) correct ; en-têtes de sécurité et CORS restrictif ; jeton dans `flutter_secure_storage`, aucun log de token côté mobile.
