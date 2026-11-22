class NotificationModel {
  const NotificationModel({
    required this.id,
    required this.meterId,
    required this.threshold,
    required this.kind,
    required this.title,
    required this.body,
    required this.fcmStatus,
    required this.createdAt,
    required this.readAt,
  });

  final int id;
  final int meterId;
  final String threshold;
  final String kind;
  final String title;
  final String body;
  final String fcmStatus;
  final DateTime createdAt;
  final DateTime? readAt;

  bool get isRead => readAt != null;

  factory NotificationModel.fromJson(Map<String, dynamic> json) {
    final created = json['created_at'];
    final read = json['read_at'];

    return NotificationModel(
      id: (json['id'] as num? ?? 0).toInt(),
      meterId: (json['meter_id'] as num? ?? 0).toInt(),
      threshold: (json['threshold'] ?? 'info').toString(),
      kind: (json['kind'] ?? 'alert').toString(),
      title: (json['title'] ?? 'WattAlert').toString(),
      body: (json['body'] ?? '').toString(),
      fcmStatus: (json['fcm_status'] ?? 'pending').toString(),
      createdAt: DateTime.tryParse((created ?? '').toString()) ?? DateTime.now(),
      readAt: read == null ? null : DateTime.tryParse(read.toString()),
    );
  }
}
