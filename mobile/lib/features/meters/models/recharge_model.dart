class RechargeModel {
  const RechargeModel({
    required this.id,
    required this.rechargedAt,
    required this.amountKwh,
    required this.creditAfterKwh,
    required this.source,
  });

  final int id;
  final DateTime rechargedAt;
  final double amountKwh;
  final double creditAfterKwh;
  final String source;

  factory RechargeModel.fromJson(Map<String, dynamic> json) {
    return RechargeModel(
      id: (json['id'] as num? ?? 0).toInt(),
      rechargedAt: DateTime.tryParse((json['recharged_at'] ?? '').toString()) ?? DateTime.now(),
      amountKwh: (json['amount_kwh'] as num? ?? 0).toDouble(),
      creditAfterKwh: (json['credit_after_kwh'] as num? ?? 0).toDouble(),
      source: (json['source'] ?? 'user').toString(),
    );
  }
}
