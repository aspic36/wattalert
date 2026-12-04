import 'package:material_ui/material_ui.dart';

import '../../core/theme/app_colors.dart';
import '../../core/updater/update_gate.dart';
import 'update_dialog.dart';

class UpdateRequiredScreen extends StatelessWidget {
  const UpdateRequiredScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final info = UpdateGate.pendingInfo;

    return PopScope<Object?>(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {},
      child: Scaffold(
        body: SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(
                  Icons.system_update,
                  size: 64,
                  color: AppColors.electric,
                ),
                const SizedBox(height: 24),
                const Text(
                  'Mise à jour obligatoire',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 12),
                const Text(
                  'Cette version n’est plus utilisable. Téléchargez la '
                  'nouvelle version pour continuer.',
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 32),
                FilledButton.icon(
                  onPressed: info == null
                      ? null
                      : () => UpdateDialog.install(context, info),
                  icon: const Icon(Icons.download),
                  label: const Text('Mettre à jour'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
