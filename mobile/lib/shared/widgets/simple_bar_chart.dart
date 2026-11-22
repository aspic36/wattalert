import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';

class SimpleBarChart extends StatelessWidget {
  const SimpleBarChart({
    required this.values,
    required this.color,
    this.labels = const [],
    this.height = 180,
    super.key,
  });

  final List<double> values;
  final Color color;
  final List<String> labels;
  final double height;

  @override
  Widget build(BuildContext context) {
    if (values.isEmpty) {
      return SizedBox(
        height: height,
        child: const Center(child: Text('Aucune donnée sur cette période.')),
      );
    }

    final max = values.reduce((a, b) => a > b ? a : b);
    final safeMax = max <= 0 ? 1.0 : max;

    return SizedBox(
      height: height,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          for (var i = 0; i < values.length; i++)
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 2),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    Container(
                      height: (values[i] / safeMax * (height - 28)).clamp(4.0, height - 28),
                      decoration: BoxDecoration(
                        color: color,
                        borderRadius: const BorderRadius.vertical(top: Radius.circular(6)),
                      ),
                    ),
                    if (labels.isNotEmpty && i < labels.length)
                      FittedBox(
                        child: Text(
                          labels[i],
                          style: const TextStyle(fontSize: 10, color: AppColors.muted),
                        ),
                      ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
