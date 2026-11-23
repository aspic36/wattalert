import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import 'core/theme/app_theme.dart';
import 'core/theme/theme_notifier.dart';

class WattAlertApp extends StatelessWidget {
  const WattAlertApp({required this.router, required this.theme, super.key});

  final GoRouter router;
  final ThemeNotifier theme;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: theme,
      builder: (context, _) {
        return MaterialApp.router(
          title: 'WattAlert',
          debugShowCheckedModeBanner: false,
          theme: AppTheme.light,
          darkTheme: AppTheme.dark,
          themeMode: theme.mode,
          routerConfig: router,
        );
      },
    );
  }
}
