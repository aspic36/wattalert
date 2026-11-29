import 'package:flutter_test/flutter_test.dart';
import 'package:wattalert_mobile/features/profile/models/device_model.dart';
import 'package:wattalert_mobile/features/profile/models/personal_stats.dart';

void main() {
  test('les statistiques personnelles sont converties', () {
    final stats = PersonalStats.fromJson({
      'meters_count': 2,
      'total_consumption_kwh': 37.8,
      'average_autonomy_days': 7.5,
      'alerts_received': 4,
    });

    expect(stats.metersCount, 2);
    expect(stats.totalConsumptionKwh, 37.8);
    expect(stats.averageAutonomyDays, 7.5);
    expect(stats.alertsReceived, 4);
  });

  test('un appareil est converti sans exposer le jeton complet', () {
    final device = DeviceModel.fromJson({
      'id': 3,
      'platform': 'android',
      'last_seen_at': '2026-11-28T10:00:00.000Z',
      'token_preview': 'abcdefgh…',
    });

    expect(device.platform, 'android');
    expect(device.tokenPreview, 'abcdefgh…');
    expect(device.lastSeenAt, isNotNull);
  });
}
