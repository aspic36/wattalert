import '../../../core/api/api_client.dart';
import '../../../core/api/api_exception.dart';
import '../../../core/storage/offline_cache.dart';
import '../models/notification_model.dart';

class NotificationRepository {
  NotificationRepository(this._api);

  final ApiClient _api;

  Future<List<NotificationModel>> list() async {
    try {
      final response = await _api.get('/notifications');
      final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

      await OfflineCache.saveList('notifications', items);

      return items.map(NotificationModel.fromJson).toList();
    } on ApiException catch (exception) {
      if (exception.statusCode != null) {
        rethrow;
      }

      final cached = await OfflineCache.readList('notifications');

      if (cached == null) {
        rethrow;
      }

      return cached.map(NotificationModel.fromJson).toList();
    }
  }

  Future<NotificationModel> markAsRead(int id) async {
    final response = await _api.patch('/notifications/$id');
    return NotificationModel.fromJson(response['data'] as Map<String, dynamic>);
  }
}
