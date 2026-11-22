import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../api/api_client.dart';

class PushService {
  PushService(this._api);

  static const enabled = bool.fromEnvironment('FIREBASE_ENABLED', defaultValue: false);

  final ApiClient _api;
  final FlutterLocalNotificationsPlugin _local = FlutterLocalNotificationsPlugin();

  Future<void> initialize() async {
    if (!enabled) return;

    await Firebase.initializeApp();

    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
    await _local.initialize(
      settings: const InitializationSettings(android: androidSettings),
    );

    final messaging = FirebaseMessaging.instance;
    await messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    messaging.onRegistered.listen((token) async {
      try {
        await _api.post('/devices', data: {
          'fcm_token': token,
          'platform': 'android',
        });
      } catch (_) {}
    });
    await messaging.register();

    FirebaseMessaging.onMessage.listen((message) {
      final notification = message.notification;

      if (notification == null) return;

      _local.show(
        id: notification.hashCode,
        title: notification.title,
        body: notification.body,
        notificationDetails: const NotificationDetails(
          android: AndroidNotificationDetails(
            'wattalert_alerts',
            'Alertes WattAlert',
            channelDescription: 'Alertes de crédit des compteurs',
            importance: Importance.high,
            priority: Priority.high,
          ),
        ),
      );
    });
  }
}
