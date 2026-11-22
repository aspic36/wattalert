import 'dart:convert';

import 'package:shared_preferences/shared_preferences.dart';

class OfflineCache {
  static const _key = 'wattalert_last_meters';
  static bool isOffline = false;

  static Future<void> saveMeters(List<Map<String, dynamic>> meters) async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setString(_key, jsonEncode(meters));
    isOffline = false;
  }

  static Future<List<Map<String, dynamic>>?> readMeters() async {
    final preferences = await SharedPreferences.getInstance();
    final raw = preferences.getString(_key);

    if (raw == null) return null;

    isOffline = true;
    final decoded = jsonDecode(raw) as List<dynamic>;

    return decoded.cast<Map<String, dynamic>>();
  }
}
