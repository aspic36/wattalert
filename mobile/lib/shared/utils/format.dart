const _months = [
  'janvier',
  'février',
  'mars',
  'avril',
  'mai',
  'juin',
  'juillet',
  'août',
  'septembre',
  'octobre',
  'novembre',
  'décembre',
];

String formatKwh(double value) => value.toStringAsFixed(1).replaceAll('.', ',');

String formatJours(num value) {
  final days = value.toInt();
  return '$days ${days > 1 ? 'jours' : 'jour'}';
}

String formatDateCourte(DateTime date) =>
    '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';

String formatDateLongue(DateTime date) =>
    '${date.day} ${_months[date.month - 1]}';

String formatReliability(String reliability) => switch (reliability) {
      'normal' => 'Prévision fiable',
      'provisional' => 'Estimation provisoire',
      'indeterminate' => 'Autonomie indéterminée',
      _ => reliability,
    };

String initialJour(DateTime date) => const ['L', 'M', 'M', 'J', 'V', 'S', 'D'][date.weekday - 1];
