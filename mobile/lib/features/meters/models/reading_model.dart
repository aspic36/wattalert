class ReadingModel {
  const ReadingModel({
    required this.id,
    required this.readingAt,
    required this.creditKwh,
    required this.consumptionKwh,
  });

  final int id;
  final DateTime readingAt;
  final double creditKwh;
  final double consumptionKwh;

  factory ReadingModel.fromJson(Map<String, dynamic> json) {
    return ReadingModel(
      id: (json['id'] as num? ?? 0).toInt(),
      readingAt: DateTime.tryParse((json['reading_at'] ?? '').toString()) ?? DateTime.now(),
      creditKwh: (json['credit_kwh'] as num? ?? 0).toDouble(),
      consumptionKwh: (json['consumption_kwh'] as num? ?? 0).toDouble(),
    );
  }
}
