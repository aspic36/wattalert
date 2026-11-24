import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';

class SimpleBarChart extends StatelessWidget {
  const SimpleBarChart({
    required this.values,
    required this.labels,
    this.color = AppColors.electric,
    this.average,
    this.height = 220,
    this.showValues = true,
    super.key,
  });

  final List<double> values;
  final List<String> labels;
  final Color color;
  final double? average;
  final double height;
  final bool showValues;

  @override
  Widget build(BuildContext context) {
    if (values.isEmpty) {
      return SizedBox(
        height: height,
        child: const Center(child: Text('Aucune donnée sur cette période.')),
      );
    }

    final max = values.reduce((a, b) => a > b ? a : b);
    final maxY = max <= 0 ? 1.0 : max * 1.2;
    final peakIndex = values.indexOf(max);
    const valueHeight = 20.0;
    const labelHeight = 20.0;
    final chartHeight = height - valueHeight - labelHeight;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SizedBox(
          height: chartHeight,
          child: Stack(
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  for (var i = 0; i < values.length; i++)
                    Expanded(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 2),
                        child: Stack(
                          alignment: Alignment.bottomCenter,
                          children: [
                            Container(
                              height: values[i] / maxY * chartHeight,
                              decoration: BoxDecoration(
                                color: i == peakIndex ? AppColors.warning : color,
                                borderRadius: const BorderRadius.vertical(top: Radius.circular(4)),
                              ),
                            ),
                            if (showValues)
                              Positioned(
                                bottom: values[i] / maxY * chartHeight + 2,
                                child: FittedBox(
                                  child: Text(
                                    values[i].toStringAsFixed(1).replaceAll('.', ','),
                                    style: TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w600,
                                      color: i == peakIndex ? AppColors.warning : AppColors.ink,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
              if (average != null && average! > 0)
                Positioned(
                  top: chartHeight - (average! / maxY * chartHeight).clamp(0, chartHeight),
                  left: 0,
                  right: 0,
                  child: Row(
                    children: [
                      for (var i = 0; i < 100; i++)
                        Expanded(
                          child: Container(
                            height: 2,
                            color: i.isEven ? AppColors.urgent : Colors.transparent,
                          ),
                        ),
                    ],
                  ),
                ),
            ],
          ),
        ),
        SizedBox(
          height: labelHeight,
          child: Row(
            children: [
              for (var i = 0; i < labels.length && i < values.length; i++)
                Expanded(
                  child: FittedBox(
                    child: Text(
                      labels[i],
                      style: const TextStyle(fontSize: 10, color: AppColors.muted),
                    ),
                  ),
                ),
            ],
          ),
        ),
        if (average != null)
          Align(
            alignment: Alignment.centerRight,
            child: Text(
              'moyenne ${average!.toStringAsFixed(1).replaceAll('.', ',')}',
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: AppColors.urgent,
              ),
            ),
          ),
      ],
    );
  }
}
