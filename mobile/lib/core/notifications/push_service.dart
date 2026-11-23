import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:go_router/go_router.dart';

import '../api/api_client.dart';
import '../router/app_router.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();

  final notification = message.notification;

  if (notification == null) return;

  await FlutterLocalNotificationsPlugin().show(
    id: notification.hashCode,
    title: notification.title,
    body: notification.body,
    payload: message.data['meter_id']?.toString(),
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
}

class PushService {
  PushService(this._api);

  static const enabled = bool.fromEnvironment('FIREBASE_ENABLED', defaultValue: false);

  final ApiClient _api;
  final FlutterLocalNotificationsPlugin _local = FlutterLocalNotificationsPlugin();

  Future<void> initialize() async {
    if (!enabled) return;

    FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

    await Firebase.initializeApp();

    await _local.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
      ),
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
        payload: message.data['meter_id']?.toString(),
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

    FirebaseMessaging.onMessageOpenedApp.listen(_openMeterFromMessage);

    final initial = await messaging.getInitialMessage();

    if (initial != null) {
      _openMeterFromMessage(initial);
    }
  }

  void _openMeterFromMessage(RemoteMessage message) {
    final rawId = message.data['meter_id']?.toString();
    final meterId = int.tryParse(rawId ?? '');

    if (meterId == null) return;

    final context = rootNavigatorKey.currentContext;

    if (context != null) {
      _goToMeter(context, meterId);
    }
  }

  void _goToMeter(BuildContext context, int meterId) {
    context.go('/meters/$meterId');
  }
}
