import 'package:flutter/services.dart';

class ShareService {
  static const _channel = MethodChannel('wattalert/sharing');

  static Future<void> file(String path, String mimeType) {
    return _channel.invokeMethod<void>('shareFile', <String, dynamic>{
      'path': path,
      'mime': mimeType,
    });
  }
}
