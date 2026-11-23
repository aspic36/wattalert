import 'package:material_ui/material_ui.dart';

import '../../core/storage/offline_cache.dart';
import '../../core/theme/app_colors.dart';

class OfflineBanner extends StatelessWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context) {
    if (!OfflineCache.isOffline) {
      return const SizedBox.shrink();
    }

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.warning.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(12),
      ),
      child: const Text(
        'Hors ligne : dernier état enregistré affiché.',
        style: TextStyle(color: Color(0xFF8A5A00)),
      ),
    );
  }
}
