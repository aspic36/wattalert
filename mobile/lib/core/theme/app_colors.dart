import 'package:material_ui/material_ui.dart';

class AppColors {
  static const night = Color(0xFF0B2447);
  static const deep = Color(0xFF19376D);
  static const electric = Color(0xFF1E5BFF);
  static const spark = Color(0xFFFFC21A);
  static const canvas = Color(0xFFF4F7FB);
  static const ink = Color(0xFF1B2433);
  static const muted = Color(0xFF667085);
  static const comfortable = Color(0xFF12B76A);
  static const info = Color(0xFF2F80ED);
  static const warning = Color(0xFFF5A623);
  static const urgent = Color(0xFFE8590C);
  static const critical = Color(0xFFC92A2A);

  static const Map<String, Color> alertLevels = {
    'comfortable': comfortable,
    'info': info,
    'warning': warning,
    'urgent': urgent,
    'critical': critical,
  };

  static Color alert(String level) => alertLevels[level] ?? muted;
}
