import '../../../core/api/api_client.dart';
import '../../../core/api/api_exception.dart';
import '../../../core/storage/offline_cache.dart';
import '../models/alert_setting_model.dart';
import '../models/forecast_model.dart';
import '../models/meter_model.dart';
import '../models/reading_model.dart';
import '../models/recharge_model.dart';

class MeterRepository {
  MeterRepository(this._api);

  final ApiClient _api;

  Future<List<MeterModel>> list() async {
    try {
      final response = await _api.get('/meters');
      final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

      await OfflineCache.saveMeters(items);

      return items.map(MeterModel.fromJson).toList();
    } on ApiException catch (exception) {
      if (exception.statusCode != null) {
        rethrow;
      }

      final cached = await OfflineCache.readMeters();

      if (cached == null) {
        rethrow;
      }

      return cached.map(MeterModel.fromJson).toList();
    }
  }

  Future<MeterModel> create({
    required String meterNumber,
    required String label,
    required String usageType,
  }) async {
    final response = await _api.post('/meters', data: {
      'meter_number': meterNumber,
      'label': label,
      'usage_type': usageType,
    });

    return MeterModel.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<MeterModel> show(int id) async {
    final response = await _api.get('/meters/$id');
    return MeterModel.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<Map<String, dynamic>> sync(int id) async {
    return (await _api.post('/meters/$id/sync')) as Map<String, dynamic>;
  }

  Future<void> recharge(int id, double amount, {DateTime? at}) {
    return _api.post('/meters/$id/recharges', data: {
      'amount_kwh': amount,
      if (at != null) 'recharged_at': at.toUtc().toIso8601String(),
    });
  }

  Future<ForecastModel> forecast(int id) async {
    final response = await _api.get('/meters/$id/forecast');
    return ForecastModel.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<List<ReadingModel>> readings(int id, String range) async {
    final response = await _api.get('/meters/$id/readings', queryParameters: {'range': range});
    final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    return items.map(ReadingModel.fromJson).toList();
  }

  Future<List<RechargeModel>> recharges(int id) async {
    final response = await _api.get('/meters/$id/recharges');
    final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    return items.map(RechargeModel.fromJson).toList();
  }

  Future<AlertSettingModel> alertSettings(int id) async {
    final response = await _api.get('/meters/$id/alert-settings');
    return AlertSettingModel.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<AlertSettingModel> updateAlertSettings(
    int id,
    AlertSettingModel settings,
  ) async {
    final response = await _api.put('/meters/$id/alert-settings', data: settings.toJson());
    return AlertSettingModel.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<void> delete(int id) => _api.delete('/meters/$id');
}
