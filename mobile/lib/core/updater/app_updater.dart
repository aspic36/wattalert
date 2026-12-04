import 'dart:async';
import 'dart:convert';
import 'dart:io';

class UpdateInfo {
  const UpdateInfo({
    required this.versionCode,
    required this.url,
    required this.sha256,
    required this.mandatory,
  });

  final int versionCode;
  final String url;
  final String sha256;
  final bool mandatory;
}

class AppUpdater {
  const AppUpdater({
    this.versionUrl = _defaultVersionUrl,
    this.currentVersion = _defaultVersion,
  });

  static const _defaultVersionUrl = 'http://192.168.147.195:8002/version.json';
  static const _defaultVersion = 7;
  static const _allowedHosts = String.fromEnvironment(
    'UPDATE_HOSTS',
    defaultValue: '192.168.147.195',
  );
  static const _allowHttp = bool.fromEnvironment(
    'ALLOW_INSECURE_UPDATES',
    defaultValue: true,
  );

  final String versionUrl;
  final int currentVersion;

  Future<UpdateInfo?> check() async {
    try {
      final endpoint = Uri.parse(versionUrl);

      if (!_isTrusted(endpoint)) {
        return null;
      }

      final client = HttpClient();
      final request = await client.getUrl(endpoint);
      final response = await request.close().timeout(const Duration(seconds: 5));
      final body = await response.transform(utf8.decoder).join();
      client.close();

      final data = jsonDecode(body) as Map<String, dynamic>;
      final remoteVersion = (data['versionCode'] as num?)?.toInt() ?? 0;
      final url = data['url'] as String?;
      final sha256 = data['sha256'] as String?;

      if (remoteVersion <= currentVersion ||
          url == null ||
          sha256 == null ||
          !RegExp(r'^[a-f0-9]{64}$').hasMatch(sha256)) {
        return null;
      }

      final apkUri = Uri.parse(url);

      if (!_isTrusted(apkUri)) {
        return null;
      }

      return UpdateInfo(
        versionCode: remoteVersion,
        url: url,
        sha256: sha256,
        mandatory: data['mandatory'] == true || data['mandatory'] == '1',
      );
    } catch (_) {
      return null;
    }
  }

  bool _isTrusted(Uri uri) {
    final hosts = _allowedHosts.split(',').map((host) => host.trim()).toList();

    if (uri.scheme == 'https') {
      return hosts.contains(uri.host);
    }

    return _allowHttp && uri.scheme == 'http' && hosts.contains(uri.host);
  }

  static Future<UpdateInfo?> scheduledCheck() =>
      Future<UpdateInfo?>.delayed(
        const Duration(seconds: 2),
        () => const AppUpdater().check(),
      );
}
