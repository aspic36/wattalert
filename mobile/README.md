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

## Tests

```sh
flutter analyze
flutter test
```
