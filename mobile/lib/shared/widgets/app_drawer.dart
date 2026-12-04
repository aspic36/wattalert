import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api/api_exception.dart';
import '../../core/di/app_scope.dart';
import '../../core/theme/app_colors.dart';
import '../../core/updater/app_updater.dart';
import '../../features/meters/data/meter_repository.dart';
import '../../features/profile/data/profile_repository.dart';
import 'update_dialog.dart';

class AppDrawer extends StatefulWidget {
  const AppDrawer({required this.onSelectTab, super.key});

  final ValueChanged<int> onSelectTab;

  @override
  State<AppDrawer> createState() => _AppDrawerState();
}

class _AppDrawerState extends State<AppDrawer> {
  late Future<int> _meterCount;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _meterCount = MeterRepository(AppScope.of(context).api)
        .list()
        .then((meters) => meters.length)
        .catchError((_) => 0);
  }

  void _close() => Navigator.pop(context);

  Future<void> _checkUpdate() async {
    final info = await AppUpdater().check();

    if (!mounted) return;
    _close();

    if (info == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Vous utilisez la dernière version.')),
      );
      return;
    }

    UpdateDialog.show(context, info);
  }

  Future<void> _deleteAccount() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Supprimer mon compte ?'),
        content: const Text(
          'Cette action est définitive : vos compteurs, relevés, recharges et '
          'notifications seront supprimés.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Annuler'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            style: FilledButton.styleFrom(backgroundColor: AppColors.critical),
            child: const Text('Supprimer'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    final scope = AppScope.of(context);

    try {
      await ProfileRepository(scope.api).deleteAccount();
      await scope.api.logoutRemote();
      if (!mounted) return;
      context.go('/login');
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = AppScope.of(context).auth.user;

    return Drawer(
      child: Column(
        children: [
          Container(
            width: double.infinity,
            color: AppColors.night,
            padding: const EdgeInsets.fromLTRB(20, 40, 20, 20),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 26,
                  backgroundColor: AppColors.electric,
                  child: Text(
                    (user?.name ?? 'W').substring(0, 1).toUpperCase(),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 22,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user?.name ?? 'Utilisateur',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        user?.phone ?? '',
                        style: const TextStyle(color: Colors.white70, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 8),
              children: [
                _tile(
                  icon: Icons.system_update,
                  title: 'Vérifier les mises à jour',
                  subtitle: 'Contrôler la version de l’application',
                  onTap: _checkUpdate,
                ),
                FutureBuilder<int>(
                  future: _meterCount,
                  builder: (context, snapshot) => _tile(
                    icon: Icons.electrical_services_outlined,
                    title: 'Mes compteurs',
                    subtitle: snapshot.hasData
                        ? '${snapshot.data} compteur${snapshot.data == 1 ? '' : 's'}'
                        : 'Accéder à mes compteurs',
                    onTap: () {
                      _close();
                      context.go('/meters');
                    },
                  ),
                ),
                _tile(
                  icon: Icons.bar_chart_outlined,
                  title: 'Statistiques personnelles',
                  subtitle: 'Consommation, autonomie, alertes',
                  onTap: () {
                    _close();
                    context.go('/profile/stats');
                  },
                ),
                _tile(
                  icon: Icons.devices_other_outlined,
                  title: 'Appareils connectés',
                  subtitle: 'Jetons de notification enregistrés',
                  onTap: () {
                    _close();
                    context.go('/profile/devices');
                  },
                ),
                const Divider(),
                _tile(
                  icon: Icons.tune,
                  title: 'Préférences',
                  subtitle: 'Seuils et thème',
                  onTap: () {
                    _close();
                    widget.onSelectTab(3);
                  },
                ),
                _tile(
                  icon: Icons.person_outline,
                  title: 'Compte',
                  subtitle: 'Informations et mot de passe',
                  onTap: () {
                    _close();
                    context.go('/profile');
                  },
                ),
                _tile(
                  icon: Icons.help_outline,
                  title: 'Aide et confidentialité',
                  subtitle: 'Conditions, données, contact',
                  onTap: () {
                    _close();
                    context.go('/help');
                  },
                ),
                const Divider(),
                _tile(
                  icon: Icons.delete_outline,
                  title: 'Supprimer mon compte',
                  subtitle: 'Avec confirmation',
                  color: AppColors.critical,
                  onTap: _deleteAccount,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  ListTile _tile({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
    Color? color,
  }) {
    return ListTile(
      leading: Icon(icon, color: color ?? AppColors.electric),
      title: Text(title, style: TextStyle(color: color)),
      subtitle: Text(subtitle),
      onTap: onTap,
    );
  }
}
