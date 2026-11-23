import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class OfflineCache {
  static const _prefix = 'wattalert_cache_';
  static bool isOffline = false;

  static Future<void> saveList(String key, List<Map<String, dynamic>> items) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString('$_prefix$key', jsonEncode(items));
    isOffline = false;
  }

  static Future<List<Map<String, dynamic>>?> readList(String key) async {
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString('$_prefix$key');

    if (raw == null) return null;

    isOffline = true;
    final decoded = jsonDecode(raw) as List<dynamic>;

    return decoded.cast<Map<String, dynamic>>();
  }
}
