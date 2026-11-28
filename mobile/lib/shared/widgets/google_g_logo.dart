import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

class GoogleGLogo extends StatelessWidget {
  const GoogleGLogo({this.size = 20, super.key});

  final double size;

  @override
  Widget build(BuildContext context) {
    return CustomPaint(
      size: Size.square(size),
      painter: const _GoogleGPainter(),
    );
  }
}

class _GoogleGPainter extends CustomPainter {
  const _GoogleGPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2 - 1;
    final rect = Rect.fromCircle(center: center, radius: radius);

    Paint segment(Color color) => Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = radius * 0.42
      ..color = color;

    canvas.drawArc(rect, math.pi, math.pi * 0.5, false, segment(const Color(0xFFEA4335)));
    canvas.drawArc(rect, math.pi * 1.5, math.pi * 0.5, false, segment(const Color(0xFFFBBC05)));
    canvas.drawArc(rect, 0, math.pi * 0.45, false, segment(const Color(0xFF34A853)));
    canvas.drawArc(rect, math.pi * 0.45, math.pi * 0.55, false, segment(const Color(0xFF4285F4)));

    final bar = Paint()..color = const Color(0xFF4285F4);
    canvas.drawRect(
      Rect.fromLTWH(center.dx, center.dy - radius * 0.21, radius, radius * 0.42),
      bar,
    );
  }

  @override
  bool shouldRepaint(_GoogleGPainter oldDelegate) => false;
}
