import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import 'app_colors.dart';

TextStyle _poppins(double size, [FontWeight weight = FontWeight.normal]) {
  return GoogleFonts.poppins(fontSize: size, fontWeight: weight);
}

class AppTheme {
  static ThemeData get light => _build(Brightness.light);

  static ThemeData get dark => _build(Brightness.dark);

  static ThemeData _build(Brightness brightness) {
    final isDark = brightness == Brightness.dark;

    final textTheme = TextTheme(
      displayLarge: _poppins(40, FontWeight.bold),
      displayMedium: _poppins(32, FontWeight.bold),
      headlineLarge: _poppins(24, FontWeight.bold),
      headlineMedium: _poppins(20, FontWeight.w600),
      titleLarge: _poppins(18, FontWeight.w600),
      titleMedium: _poppins(16, FontWeight.w600),
      bodyLarge: _poppins(16),
      bodyMedium: _poppins(14),
      bodySmall: _poppins(12),
      labelLarge: _poppins(14, FontWeight.w600),
      labelMedium: _poppins(12, FontWeight.w500),
    );

    final colorScheme = ColorScheme.fromSeed(
      seedColor: AppColors.electric,
      brightness: brightness,
      primary: AppColors.electric,
      onPrimary: Colors.white,
      secondary: isDark ? AppColors.spark : AppColors.night,
      surface: isDark ? AppColors.night : Colors.white,
      error: AppColors.critical,
    );

    return ThemeData(
      useMaterial3: true,
      brightness: brightness,
      colorScheme: colorScheme,
      scaffoldBackgroundColor: isDark ? const Color(0xFF08152B) : AppColors.canvas,
      textTheme: isDark
          ? textTheme
          : textTheme.apply(bodyColor: AppColors.ink, displayColor: AppColors.ink),
      appBarTheme: AppBarTheme(
        backgroundColor: isDark ? AppColors.deep : AppColors.night,
        foregroundColor: Colors.white,
        centerTitle: true,
        titleTextStyle: GoogleFonts.poppins(
          fontSize: 20,
          fontWeight: FontWeight.w600,
          color: Colors.white,
        ),
      ),
      cardTheme: CardThemeData(
        color: isDark ? AppColors.deep : Colors.white,
        elevation: 1,
        margin: const EdgeInsets.all(8),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: isDark ? const Color(0x22FFFFFF) : const Color(0xFFDDE3EE)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.electric,
          foregroundColor: Colors.white,
          minimumSize: const Size.fromHeight(48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          textStyle: GoogleFonts.poppins(fontWeight: FontWeight.w600, fontSize: 14),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: isDark ? const Color(0xFF112A50) : Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0x1A000000)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0x1A000000)),
        ),
      ),
    );
  }
}
