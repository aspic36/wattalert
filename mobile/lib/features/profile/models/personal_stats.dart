class PersonalStats {
  const PersonalStats({
    required this.metersCount,
    required this.totalConsumptionKwh,
    required this.averageAutonomyDays,
    required this.alertsReceived,
  });

  final int metersCount;
  final double totalConsumptionKwh;
  final double? averageAutonomyDays;
  final int alertsReceived;

  factory PersonalStats.fromJson(Map<String, dynamic> json) {
    final autonomy = json['average_autonomy_days'];

    return PersonalStats(
      metersCount: (json['meters_count'] as num? ?? 0).toInt(),
      totalConsumptionKwh: (json['total_consumption_kwh'] as num? ?? 0).toDouble(),
      averageAutonomyDays: autonomy == null
          ? null
          : (autonomy as num).toDouble(),
      alertsReceived: (json['alerts_received'] as num? ?? 0).toInt(),
    );
  }
}
