class DeviceModel {
  const DeviceModel({
    required this.id,
    required this.platform,
    required this.lastSeenAt,
    required this.tokenPreview,
  });

  final int id;
  final String platform;
  final DateTime? lastSeenAt;
  final String tokenPreview;

  factory DeviceModel.fromJson(Map<String, dynamic> json) {
    final seen = json['last_seen_at'];

    return DeviceModel(
      id: (json['id'] as num? ?? 0).toInt(),
      platform: (json['platform'] ?? 'android').toString(),
      lastSeenAt: seen == null ? null : DateTime.tryParse(seen.toString()),
      tokenPreview: (json['token_preview'] ?? '').toString(),
    );
  }
}
