import 'forecast_model.dart';

class MeterModel {
  const MeterModel({
    required this.id,
    required this.meterNumber,
    required this.label,
    required this.usageType,
    required this.isSimulated,
    required this.referenceCreditKwh,
    required this.creditKwh,
    required this.alertState,
    required this.lastSyncedAt,
    required this.forecast,
  });

  final int id;
  final String meterNumber;
  final String label;
  final String usageType;
  final bool isSimulated;
  final double referenceCreditKwh;
  final double creditKwh;
  final String alertState;
  final DateTime? lastSyncedAt;
  final ForecastModel forecast;

  factory MeterModel.fromJson(Map<String, dynamic> json) {
    final synced = json['last_synced_at'];
    final forecast = json['forecast'];

    return MeterModel(
      id: (json['id'] as num).toInt(),
      meterNumber: (json['meter_number'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      usageType: (json['usage_type'] ?? 'domicile').toString(),
      isSimulated: json['is_simulated'] as bool? ?? true,
      referenceCreditKwh: (json['reference_credit_kwh'] as num? ?? 0).toDouble(),
      creditKwh: (json['credit_kwh'] as num? ?? 0).toDouble(),
      alertState: (json['alert_state'] ?? 'comfortable').toString(),
      lastSyncedAt: synced == null ? null : DateTime.tryParse(synced as String),
      forecast: forecast is Map<String, dynamic>
          ? ForecastModel.fromJson(forecast)
          : ForecastModel.fromJson(<String, dynamic>{}),
    );
  }
}
