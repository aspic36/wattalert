class AlertSettingModel {
  const AlertSettingModel({
    required this.infoPct,
    required this.warningPct,
    required this.urgentPct,
    required this.criticalPct,
    required this.dailyReminderTime,
  });

  final int infoPct;
  final int warningPct;
  final int urgentPct;
  final int criticalPct;
  final String dailyReminderTime;

  factory AlertSettingModel.fromJson(Map<String, dynamic> json) {
    return AlertSettingModel(
      infoPct: (json['info_pct'] as num? ?? 50).toInt(),
      warningPct: (json['warning_pct'] as num? ?? 25).toInt(),
      urgentPct: (json['urgent_pct'] as num? ?? 10).toInt(),
      criticalPct: (json['critical_pct'] as num? ?? 5).toInt(),
      dailyReminderTime: (json['daily_reminder_time'] ?? '08:00').toString().substring(0, 5),
    );
  }

  Map<String, dynamic> toJson() => {
        'info_pct': infoPct,
        'warning_pct': warningPct,
        'urgent_pct': urgentPct,
        'critical_pct': criticalPct,
        'daily_reminder_time': dailyReminderTime,
      };
}
