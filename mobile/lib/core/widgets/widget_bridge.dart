import 'package:flutter/services.dart';

import '../../features/meters/models/meter_model.dart';

class WidgetBridge {
  static const _channel = MethodChannel('wattalert/widget');

  static Future<void> clear() async {
    try {
      await _channel.invokeMethod<void>('clearWidget');
    } catch (_) {
      return;
    }
  }

  static Future<void> update(MeterModel meter) async {
    try {
      await _channel.invokeMethod<void>('updateWidget', <String, dynamic>{
        'label': meter.label,
        'credit': meter.creditKwh,
        'percent': meter.forecast.percent,
        'daysLeft': meter.forecast.daysLeft,
        'level': meter.forecast.alertState,
      });
    } catch (_) {
      return;
    }
  }
}
