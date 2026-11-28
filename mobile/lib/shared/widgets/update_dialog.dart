import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';
import '../../core/updater/app_updater.dart';

class UpdateDialog extends StatelessWidget {
  const UpdateDialog({required this.info, super.key});

  static const _channel = MethodChannel('wattalert/updater');

  final UpdateInfo info;

  static Future<void> show(BuildContext context, UpdateInfo info) {
    return showDialog<void>(
      context: context,
      barrierDismissible: !info.mandatory,
      builder: (context) => UpdateDialog(info: info),
    );
  }

  Future<void> _install() async {
    await _channel.invokeMethod<void>('openUrl', <String, dynamic>{
      'url': info.url,
    });
  }

  @override
  Widget build(BuildContext context) {
    return PopScope<Object?>(
      canPop: !info.mandatory,
      onPopInvokedWithResult: (didPop, result) {},
      child: AlertDialog(
        title: Row(
          children: [
            const Icon(Icons.system_update, color: AppColors.electric),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                info.mandatory
                    ? 'Mise à jour obligatoire'
                    : 'Mise à jour disponible',
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Une nouvelle version (v${info.versionCode}) est disponible. '
              'Téléchargez-la pour profiter des dernières améliorations.',
            ),
            if (info.mandatory)
              const Padding(
                padding: EdgeInsets.only(top: 12),
                child: Text(
                  'Cette mise à jour est obligatoire pour continuer '
                  'à utiliser l’application.',
                  style: TextStyle(
                    color: AppColors.critical,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
          ],
        ),
        actions: [
          if (!info.mandatory)
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Fermer'),
            ),
          FilledButton.icon(
            onPressed: _install,
            icon: const Icon(Icons.download),
            label: const Text('Mettre à jour'),
          ),
        ],
      ),
    );
  }
}
