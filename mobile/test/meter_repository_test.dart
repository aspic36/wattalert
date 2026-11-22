import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wattalert_mobile/core/api/api_client.dart';
import 'package:wattalert_mobile/core/auth/auth_notifier.dart';
import 'package:wattalert_mobile/core/storage/token_storage.dart';
import 'package:wattalert_mobile/features/meters/data/meter_repository.dart';

class _TokenStore implements TokenStore {
  @override
  Future<String?> read() async => null;

  @override
  Future<void> save(String token) async {}

  @override
  Future<void> clear() async {}
}

class _Adapter implements HttpClientAdapter {
  _Adapter(this.payload);

  final Object payload;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    return ResponseBody.fromString(
      jsonEncode(payload),
      200,
      headers: {Headers.contentTypeHeader: [Headers.jsonContentType]},
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  SharedPreferences.setMockInitialValues({});

  test('la liste des compteurs est convertie en modèles', () async {
    final dio = Dio()..httpClientAdapter = _Adapter({
      'data': [
        {
          'id': 12,
          'meter_number': '012345678901',
          'label': 'Maison',
          'usage_type': 'domicile',
          'is_simulated': true,
          'reference_credit_kwh': 70,
          'credit_kwh': 48.6,
          'alert_state': 'comfortable',
          'last_synced_at': '2026-11-21T09:41:00.000Z',
          'forecast': {
            'percent': 69.4,
            'avg_daily_kwh': 5.4,
            'days_left': 9,
            'depletion_date': '2026-11-30',
            'reliability': 'normal',
            'alert_state': 'comfortable',
          },
        },
      ],
    });
    final api = ApiClient(auth: AuthNotifier(_TokenStore()), dio: dio, baseUrl: 'http://test/api');

    final meters = await MeterRepository(api).list();

    expect(meters, hasLength(1));
    expect(meters.first.creditKwh, 48.6);
    expect(meters.first.forecast.daysLeft, 9);
    expect(meters.first.forecast.alertState, 'comfortable');
  });
}
