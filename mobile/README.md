# WattAlert Mobile

Application Android Flutter de suivi et de prévision du crédit des compteurs électriques prépayés.

## Démarrage

```sh
flutter pub get
flutter run
```

L'application consomme l'API du dossier `../api`. Les données affichées sont simulées : aucune connexion réelle à la SBEE n'est effectuée.

L'URL de l'API est `http://10.0.2.2:8000/api` dans l'émulateur Android. Sur un téléphone physique, la surcharger avec l'IP du PC :

```sh
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Le jeton d'accès est conservé dans le stockage sécurisé de l'appareil.

## Notifications push

Les notifications sont désactivées par défaut (le centre de notifications affiche celles enregistrées par l'API). Pour activer FCM :

1. Déposer le fichier `google-services.json` du projet Firebase dans `android/app/`.
2. Lancer avec `flutter run --dart-define=FIREBASE_ENABLED=true`.

Le jeton de l'appareil est alors envoyé à `POST /api/devices` et les messages reçus au premier plan sont affichés par `flutter_local_notifications`.

## Tests

```sh
flutter analyze
flutter test
```
