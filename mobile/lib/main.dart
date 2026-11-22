import 'package:material_ui/material_ui.dart';

import 'app.dart';
import 'core/api/api_client.dart';
import 'core/auth/auth_notifier.dart';
import 'core/di/app_scope.dart';
import 'core/router/app_router.dart';
import 'core/storage/token_storage.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final storage = TokenStorage();
  final auth = AuthNotifier(storage);
  await auth.initialize();

  final api = ApiClient(auth: auth);
  final router = createRouter(auth);

  runApp(
    AppScope(
      auth: auth,
      api: api,
      child: WattAlertApp(router: router),
    ),
  );
}
