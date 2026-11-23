import 'package:flutter/widgets.dart';

import '../api/api_client.dart';
import '../auth/auth_notifier.dart';
import '../theme/theme_notifier.dart';

class AppScope extends InheritedWidget {
  const AppScope({
    required this.auth,
    required this.api,
    required this.theme,
    required super.child,
    super.key,
  });

  final AuthNotifier auth;
  final ApiClient api;
  final ThemeNotifier theme;

  static AppScope of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<AppScope>();
    assert(scope != null, 'AppScope absent de l’arbre de widgets');
    return scope!;
  }

  @override
  bool updateShouldNotify(AppScope oldWidget) => false;
}
