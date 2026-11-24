import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';
import '../utils/format.dart';

class CreditGauge extends StatelessWidget {
  const CreditGauge({
    required this.percent,
    required this.creditKwh,
    required this.color,
    this.size = 190,
    super.key,
  });

  final double percent;
  final double creditKwh;
  final Color color;
  final double size;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: size,
      height: size,
      child: Stack(
        alignment: Alignment.center,
        children: [
          CustomPaint(
            size: Size.square(size),
            painter: _ArcPainter(
              progress: (percent / 100).clamp(0, 1),
              color: color,
            ),
          ),
          Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                '${percent.toStringAsFixed(0)} %',
                style: TextStyle(
                  fontSize: 36,
                  fontWeight: FontWeight.bold,
                  color: color,
                ),
              ),
              const Text(
                'du crédit',
                style: TextStyle(fontSize: 13, color: AppColors.muted),
              ),
              const SizedBox(height: 8),
              Text(
                '${formatKwh(creditKwh)} kWh',
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
              ),
              const Text(
                'crédit restant',
                style: TextStyle(fontSize: 12, color: AppColors.muted),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _ArcPainter extends CustomPainter {
  const _ArcPainter({required this.progress, required this.color});

  final double progress;
  final Color color;

  static const startAngle = 0.75 * math.pi;
  static const sweepAngle = 1.5 * math.pi;

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Rect.fromCenter(
      center: Offset(size.width / 2, size.height / 2),
      width: size.width - 16,
      height: size.height - 16,
    );

    final background = Paint()
      ..color = const Color(0xFFE3E9F2)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 14
      ..strokeCap = StrokeCap.round;

    final foreground = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 14
      ..strokeCap = StrokeCap.round;

    canvas.drawArc(rect, startAngle, sweepAngle, false, background);

    if (progress > 0) {
      canvas.drawArc(rect, startAngle, sweepAngle * progress, false, foreground);
    }
  }

  @override
  bool shouldRepaint(_ArcPainter oldDelegate) =>
      oldDelegate.progress != progress || oldDelegate.color != color;
}
