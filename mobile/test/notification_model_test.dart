import 'package:flutter_test/flutter_test.dart';
import 'package:wattalert_mobile/features/notifications/models/notification_model.dart';

void main() {
  test('une notification non lue est correctement convertie', () {
    final notification = NotificationModel.fromJson({
      'id': 7,
      'meter_id': 12,
      'threshold': 'warning',
      'kind': 'alert',
      'title': 'WattAlert',
      'body': 'Boutique : pensez à recharger.',
      'fcm_status': 'sent',
      'sent_at': '2026-11-21T09:00:00.000Z',
      'read_at': null,
      'created_at': '2026-11-21T09:00:00.000Z',
    });

    expect(notification.threshold, 'warning');
    expect(notification.isRead, isFalse);
    expect(notification.meterId, 12);
  });

  test('une notification lue conserve sa date de lecture', () {
    final notification = NotificationModel.fromJson({
      'id': 8,
      'meter_id': 12,
      'threshold': 'info',
      'kind': 'alert',
      'title': 'WattAlert',
      'body': 'La moitié du crédit est consommée.',
      'fcm_status': 'sent',
      'read_at': '2026-11-21T10:00:00.000Z',
      'created_at': '2026-11-21T09:00:00.000Z',
    });

    expect(notification.isRead, isTrue);
    expect(notification.readAt, isNotNull);
  });
}
