class ForecastModel {
  const ForecastModel({
    required this.percent,
    required this.avgDailyKwh,
    required this.daysLeft,
    required this.depletionDate,
    required this.reliability,
    required this.alertState,
  });

  final double percent;
  final double avgDailyKwh;
  final double? daysLeft;
  final DateTime? depletionDate;
  final String reliability;
  final String alertState;

  factory ForecastModel.fromJson(Map<String, dynamic> json) {
    final days = json['days_left'];
    final date = json['depletion_date'];

    return ForecastModel(
      percent: (json['percent'] as num? ?? 0).toDouble(),
      avgDailyKwh: (json['avg_daily_kwh'] as num? ?? 0).toDouble(),
      daysLeft: days == null ? null : (days as num).toDouble(),
      depletionDate: date == null ? null : DateTime.tryParse(date as String),
      reliability: (json['reliability'] ?? 'normal').toString(),
      alertState: (json['alert_state'] ?? 'comfortable').toString(),
    );
  }
}
