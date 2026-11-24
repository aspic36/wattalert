import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:wattalert_mobile/core/theme/app_colors.dart';
import 'package:wattalert_mobile/shared/utils/format.dart';
import 'package:wattalert_mobile/shared/widgets/simple_bar_chart.dart';

void main() {
  testWidgets('le graphique affiche 7 valeurs, la moyenne et le pic', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: SimpleBarChart(
            values: [5.4, 6.1, 4.8, 7.2, 5.9, 6.0, 5.5],
            labels: ['L', 'M', 'M', 'J', 'V', 'S', 'D'],
            color: AppColors.electric,
            average: 5.8,
          ),
        ),
      ),
    );

    expect(find.text('7,2'), findsOneWidget);
    expect(find.text('moyenne 5,8'), findsOneWidget);
    expect(find.text('L'), findsOneWidget);
    expect(find.text('D'), findsOneWidget);
  });

  test('les nombres et les dates sont en français', () {
    expect(formatKwh(5.4), '5,4');
    expect(formatJours(1), '1 jour');
    expect(formatJours(9), '9 jours');
    expect(formatDateCourte(DateTime(2026, 11, 24)), '24/11/2026');
    expect(formatDateLongue(DateTime(2026, 11, 24)), '24 novembre');
    expect(formatReliability('normal'), 'Prévision fiable');
  });
}
