import 'package:flutter/foundation.dart';

import 'app_updater.dart';

class UpdateGate {
  UpdateGate._();

  static final required = ValueNotifier<bool>(false);
  static UpdateInfo? pendingInfo;

  static void require(UpdateInfo info) {
    pendingInfo = info;
    required.value = true;
  }
}
