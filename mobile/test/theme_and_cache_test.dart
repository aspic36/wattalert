import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wattalert_mobile/core/storage/offline_cache.dart';
import 'package:wattalert_mobile/core/theme/app_theme.dart';
import 'package:wattalert_mobile/core/theme/theme_notifier.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  test('le cache hors ligne conserve une liste', () async {
    await OfflineCache.saveList('meters', [
      {'id': 1, 'label': 'Maison'},
    ]);

    final cached = await OfflineCache.readList('meters');

    expect(cached, hasLength(1));
    expect(cached!.first['label'], 'Maison');
    expect(OfflineCache.isOffline, isTrue);
  });

  test('le mode sombre est persisté', () async {
    final preferences = await SharedPreferences.getInstance();
    final notifier = ThemeNotifier(preferences);
    await notifier.initialize();

    expect(notifier.mode, ThemeMode.system);

    await notifier.set(ThemeMode.dark);
    expect(notifier.mode, ThemeMode.dark);
    expect(preferences.getString('wattalert_theme_mode'), 'dark');
  });

  test('le thème sombre utilise une couleur de fond distincte', () {
    expect(AppTheme.light.brightness, Brightness.light);
    expect(AppTheme.dark.brightness, Brightness.dark);
    expect(AppTheme.dark.scaffoldBackgroundColor, isNot(AppTheme.light.scaffoldBackgroundColor));
  });
}
