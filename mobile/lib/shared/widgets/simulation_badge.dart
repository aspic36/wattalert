import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';

class SimulationBadge extends StatelessWidget {
  const SimulationBadge({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: AppColors.spark,
        borderRadius: BorderRadius.circular(999),
      ),
      child: const Text(
        'SIMULATION',
        style: TextStyle(
          color: AppColors.night,
          fontWeight: FontWeight.bold,
          fontSize: 12,
          letterSpacing: 0.6,
        ),
      ),
    );
  }
}
