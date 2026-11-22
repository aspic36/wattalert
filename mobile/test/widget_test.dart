import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:wattalert_mobile/core/theme/app_colors.dart';
import 'package:wattalert_mobile/shared/widgets/simulation_badge.dart';

void main() {
  testWidgets('le badge de simulation est affiché', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(body: SimulationBadge()),
      ),
    );

    expect(find.text('SIMULATION'), findsOneWidget);
    expect(AppColors.alert('critical'), AppColors.critical);
  });
}
