import 'dart:async';
import 'dart:convert';
import 'dart:io';

class UpdateInfo {
  const UpdateInfo({
    required this.versionCode,
    required this.url,
    required this.mandatory,
  });

  final int versionCode;
  final String url;
  final bool mandatory;
}

class AppUpdater {
  const AppUpdater({
    this.versionUrl = _defaultVersionUrl,
    this.currentVersion = _defaultVersion,
  });

  static const _defaultVersionUrl = 'http://192.168.147.195:8002/version.json';
  static const _defaultVersion = 7;

  final String versionUrl;
  final int currentVersion;

  Future<UpdateInfo?> check() async {
    try {
      final client = HttpClient();
      final request = await client.getUrl(Uri.parse(versionUrl));
      final response = await request.close().timeout(const Duration(seconds: 5));
      final body = await response.transform(utf8.decoder).join();
      client.close();

      final data = jsonDecode(body) as Map<String, dynamic>;
      final remoteVersion = (data['versionCode'] as num?)?.toInt() ?? 0;
      final url = data['url'] as String?;

      if (remoteVersion <= currentVersion || url == null || url.isEmpty) {
        return null;
      }

      return UpdateInfo(
        versionCode: remoteVersion,
        url: url,
        mandatory: data['mandatory'] == true || data['mandatory'] == '1',
      );
    } catch (_) {
      return null;
    }
  }

  static Future<UpdateInfo?> scheduledCheck() =>
      Future<UpdateInfo?>.delayed(
        const Duration(seconds: 2),
        () => const AppUpdater().check(),
      );
}
