import '../../../core/api/api_client.dart';
import '../models/device_model.dart';
import '../models/personal_stats.dart';

class ProfileRepository {
  ProfileRepository(this._api);

  final ApiClient _api;

  Future<PersonalStats> stats() async {
    final response = await _api.get('/me/stats');
    return PersonalStats.fromJson(response as Map<String, dynamic>);
  }

  Future<List<DeviceModel>> devices() async {
    final response = await _api.get('/devices');
    final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    return items.map(DeviceModel.fromJson).toList();
  }

  Future<void> disconnectAllDevices() => _api.delete('/devices');

  Future<void> deleteAccount() => _api.delete('/me');
}
