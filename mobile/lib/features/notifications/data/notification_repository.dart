import '../../../core/api/api_client.dart';
import '../models/notification_model.dart';

class NotificationRepository {
  NotificationRepository(this._api);

  final ApiClient _api;

  Future<List<NotificationModel>> list() async {
    final response = await _api.get('/notifications');
    final items = (response['data'] as List<dynamic>? ?? []).cast<Map<String, dynamic>>();

    return items.map(NotificationModel.fromJson).toList();
  }

  Future<NotificationModel> markAsRead(int id) async {
    final response = await _api.patch('/notifications/$id');
    return NotificationModel.fromJson(response['data'] as Map<String, dynamic>);
  }
}
