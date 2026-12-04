# WattAlert

Application mobile et back-office web de surveillance et de prévision du crédit des compteurs électriques prépayés (projet de fin d'études).

Votre consommation électrique sous contrôle.

## Structure

```
wattalert/
├── api/      API REST Laravel 13 + back-office Blade (admin)
├── mobile/   Application Android Flutter
└── docs/     Cahier des charges, maquettes, documentation
```

## Stack

- Mobile : Flutter (Android 8.0+)
- API et back-office : Laravel 13 / PHP 8.4
- Base : MySQL (SQLite en développement)
- Notifications : Firebase Cloud Messaging

## Démarrage

### API

```sh
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
composer run dev
```

Le serveur écoute sur `http://127.0.0.1:8000`. Pour les alertes planifiées, lancer dans un second terminal : `php artisan schedule:work`.

Comptes de démonstration (environnement local uniquement) : définis par `DEMO_PASSWORD` dans `.env` ; le seeder ne crée aucun compte de démo en production.

### Mobile

```sh
cd mobile
flutter pub get
flutter run
```

Sur un téléphone physique, remplacer l'URL de l'émulateur :

```sh
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Pour les notifications push, déposer `google-services.json` dans `mobile/android/app/` et ajouter `--dart-define=FIREBASE_ENABLED=true`. APK de release : `flutter build apk --release`.

## Documentation

- Cahier des charges : [`docs/WattAlert_Cahier_des_charges.pdf`](docs/WattAlert_Cahier_des_charges.pdf)
- API : [`docs/api.md`](docs/api.md) et collection [`docs/wattalert-postman.json`](docs/wattalert-postman.json)
- Sécurité : [`docs/SECURITY_AUDIT.md`](docs/SECURITY_AUDIT.md)

Les données affichées par l'application sont simulées par l'API : aucune connexion réelle à la SBEE n'est effectuée.
