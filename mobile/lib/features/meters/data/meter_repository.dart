import '../../../core/api/api_client.dart';
import '../models/meter_model.dart';

class MeterRepository {
  MeterRepository(this._api);

  final ApiClient _api;

  Future<List<MeterModel>> list() async {
    final response = await _api.get('/meters');
    final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    return items.map(MeterModel.fromJson).toList();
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

  Future<void> delete(int id) => _api.delete('/meters/$id');
}
