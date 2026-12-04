import 'dart:async';

import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'app.dart';
import 'core/api/api_client.dart';
import 'core/auth/auth_notifier.dart';
import 'core/di/app_scope.dart';
import 'core/notifications/push_service.dart';
import 'core/updater/app_updater.dart';
import 'core/updater/update_gate.dart';
import 'shared/widgets/update_dialog.dart';
import 'core/router/app_router.dart';
import 'core/storage/token_storage.dart';
import 'core/theme/theme_notifier.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final storage = TokenStorage();
  final auth = AuthNotifier(storage);
  await auth.initialize();

  final theme = ThemeNotifier(await SharedPreferences.getInstance());
  await theme.initialize();

  final api = ApiClient(auth: auth);
  final router = createRouter(auth);

  try {
    await PushService(api).initialize();
  } catch (_) {}

  runApp(
    AppScope(
      auth: auth,
      api: api,
      theme: theme,
      child: WattAlertApp(router: router, theme: theme),
    ),
  );

  unawaited(
    AppUpdater.scheduledCheck().then((info) {
      if (info == null) {
        return;
      }

      final context = rootNavigatorKey.currentContext;

      if (info.mandatory) {
        UpdateGate.require(info);
        context?.go('/update-required');
        return;
      }

      if (context != null && context.mounted) {
        UpdateDialog.show(context, info);
      }
    }),
  );
}
