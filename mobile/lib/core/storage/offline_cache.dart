import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class OfflineCache {
  static const _prefix = 'wattalert_cache_';
  static bool isOffline = false;
  static int? _userId;

  static void setUser(int? userId) => _userId = userId;

  static String _key(String key) => '$_prefix${_userId ?? 'anonymous'}_$key';

  static Future<void> clearAll() async {
    SharedPreferences? preferences;

    try {
      preferences = await SharedPreferences.getInstance();
    } catch (_) {
      preferences = null;
    }

    if (preferences != null) {
      for (final key in preferences.getKeys().where((key) => key.startsWith(_prefix))) {
        await preferences.remove(key);
      }
    }

    isOffline = false;
  }

  static Future<void> saveList(String key, List<Map<String, dynamic>> items) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_key(key), jsonEncode(items));
    isOffline = false;
  }

  static Future<List<Map<String, dynamic>>?> readList(String key) async {
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString(_key(key));

    if (raw == null) return null;

    isOffline = true;
    final decoded = jsonDecode(raw) as List<dynamic>;

    return decoded.cast<Map<String, dynamic>>();
  }
}
