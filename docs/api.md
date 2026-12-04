# API WattAlert

Base URL locale : `http://127.0.0.1:8000/api`. Format JSON. Préfixe `/api`.

## Authentification

La plupart des routes exigent un jeton Sanctum. Obtenez-le avec `POST /api/login` :

```json
{ "login": "awa@exemple.bj", "password": "<mot de passe du compte>" }
```

Réponse :

```json
{
  "token": "1|xxxx...",
  "user": { "id": 2, "name": "Awa Kpossou", "role": "user", "status": "active" }
}
```

Envoyez le jeton sur les routes protégées : `Authorization: Bearer 1|xxxx...`.
Les routes `/api/admin/*` exigent en plus le rôle `admin` (compte admin défini par `DEMO_PASSWORD` en local).

Les ressources renvoyées par Laravel sont enveloppées dans `{ "data": ... }`. Les réponses d'erreur suivent la forme `{ "message": "...", "errors": { "champ": ["..."] } }`.

## Routes

### Public

| Méthode | Route | Description |
| --- | --- | --- |
| POST | `/register` | Créer un compte (nom, téléphone, e-mail facultatif, mot de passe) |
| POST | `/login` | Connexion par téléphone ou e-mail |
| POST | `/forgot-password` | Envoie un code à 6 chiffres par e-mail |
| POST | `/reset-password` | Réinitialise avec `login`, `code`, `password`, `password_confirmation` |

### Utilisateur authentifié

| Méthode | Route | Description |
| --- | --- | --- |
| GET / PUT | `/me` | Lire / modifier le profil |
| POST | `/logout` | Révoquer le jeton courant |
| GET / POST | `/meters` | Liste / ajout de compteurs |
| GET / PUT / DELETE | `/meters/{id}` | Détail, modification, suppression |
| POST | `/meters/{id}/sync` | Synchronisation et calcul des alertes |
| GET | `/meters/{id}/readings?range=7d` | Relevés (`7d`, `30d`, `90d`) |
| GET / POST | `/meters/{id}/recharges` | Historique / enregistrement d'une recharge |
| GET | `/meters/{id}/forecast` | Jours restants, date estimée, fiabilité |
| GET | `/meters/{id}/notifications` | Alertes du compteur |
| GET / POST | `/meters/{id}/shares` | Participants du compteur / partager (`phone`, `role` = `viewer` ou `editor`) |
| DELETE | `/meters/{id}/shares/{user_id}` | Retirer un participant (propriétaire uniquement) |
| GET / PUT | `/meters/{id}/alert-settings` | Seuils d'alerte du compteur |
| GET | `/notifications` | Centre de notifications |
| PATCH | `/notifications/{id}` | Marquer comme lue |
| POST / DELETE | `/devices` , `/devices/{id}` | Jeton FCM de l'appareil |

### Administration

| Méthode | Route | Description |
| --- | --- | --- |
| GET | `/admin/stats` | Indicateurs du tableau de bord |
| GET / POST | `/admin/users` | Liste / création d'utilisateurs |
| PATCH / DELETE | `/admin/users/{id}` | Modération, suppression |
| GET | `/admin/meters` | Supervision de tous les compteurs |
| GET | `/admin/notifications` | Journal des notifications |
| POST | `/admin/notifications/{id}/retry` | Relancer un envoi échoué |
| POST | `/admin/simulator/{id}/{action}` | `recharge`, `advance-day`, `force`, `reset`, `profile` |
| GET / PUT | `/admin/settings` | Paramètres système |

## Exemple de synchronisation

`POST /api/meters/12/sync` :

```json
{
  "meter_id": 12,
  "credit_kwh": 48.6,
  "percent": 69.4,
  "avg_daily_kwh": 5.4,
  "days_left": 9,
  "depletion_date": "2026-11-30",
  "reliability": "normal",
  "alert_state": "comfortable",
  "is_simulated": true,
  "synced_at": "2026-11-21T09:41:00.000000Z"
}
```

Niveaux d'alerte : `comfortable`, `info`, `warning`, `urgent`, `critical`. Une alerte est envoyée une seule fois par seuil et par cycle de recharge ; un rappel quotidien est ajouté aux niveaux `urgent` et `critical`.

## Collection Postman

Importer [`wattalert-postman.json`](wattalert-postman.json) dans Postman. Les variables `base_url`, `token`, `meter_id`, etc. sont prêtes à l'emploi. Appeler `Login` puis copier le champ `token` de la réponse dans la variable `token`.
