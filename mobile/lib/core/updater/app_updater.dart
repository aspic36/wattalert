import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart';

class AppUpdater {
  const AppUpdater({
    this.versionUrl = _defaultVersionUrl,
    this.currentVersion = _defaultVersion,
  });

  static const _channel = MethodChannel('wattalert/updater');
  static const _defaultVersionUrl = 'http://192.168.12.195:8002/version.json';
  static const _defaultVersion = 2;

  final String versionUrl;
  final int currentVersion;

  Future<void> checkAndOpenUpdate() async {
    try {
      final client = HttpClient();
      final request = await client.getUrl(Uri.parse(versionUrl));
      final response = await request.close().timeout(const Duration(seconds: 5));
      final body = await response.transform(utf8.decoder).join();
      client.close();

      final data = jsonDecode(body) as Map<String, dynamic>;
      final remoteVersion = (data['versionCode'] as num?)?.toInt() ?? 0;
      final url = data['url'] as String?;

      if (remoteVersion > currentVersion && url != null) {
        await _channel.invokeMethod<void>('openUrl', <String, dynamic>{'url': url});
      }
    } catch (_) {
      return;
    }
  }

  static void schedule() {
    unawaited(
      Future<void>.delayed(
        const Duration(seconds: 3),
        () => const AppUpdater().checkAndOpenUpdate(),
      ),
    );
  }
}
