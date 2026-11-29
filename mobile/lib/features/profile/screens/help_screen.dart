import 'package:material_ui/material_ui.dart';

import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/app_back_button.dart';

class HelpScreen extends StatelessWidget {
  const HelpScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Aide et confidentialité'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.description_outlined, color: AppColors.electric),
                      const SizedBox(width: 8),
                      Text(
                        'Conditions d’utilisation',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'WattAlert est une application de projet de fin d’études. '
                    'Les données des compteurs sont simulées par l’API et ne '
                    'proviennent pas de la SBEE. L’application est destinée à '
                    'un usage personnel et à la démonstration.',
                  ),
                ],
              ),
            ),
          ),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.privacy_tip_outlined, color: AppColors.electric),
                      const SizedBox(width: 8),
                      Text(
                        'Politique de confidentialité',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Les données collectées sont limitées : nom, téléphone, '
                    'e-mail facultatif, numéro de compteur et jeton de '
                    'notification. Le jeton de connexion est conservé dans le '
                    'stockage sécurisé du téléphone. Vous pouvez supprimer votre '
                    'compte depuis le menu latéral.',
                  ),
                ],
              ),
            ),
          ),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.school_outlined, color: AppColors.electric),
                      const SizedBox(width: 8),
                      Text(
                        'Contact encadrant',
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'Coordonnées de l’encadrant à renseigner par l’étudiant '
                    'avant la soutenance.',
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          const Center(
            child: Text(
              'WattAlert v1.0 · données simulées',
              style: TextStyle(fontSize: 12, color: AppColors.muted),
            ),
          ),
        ],
      ),
    );
  }
}
