import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/app_back_button.dart';
import '../../../shared/widgets/offline_banner.dart';
import '../data/profile_repository.dart';
import '../models/device_model.dart';

class DevicesScreen extends StatefulWidget {
  const DevicesScreen({super.key});

  @override
  State<DevicesScreen> createState() => _DevicesScreenState();
}

class _DevicesScreenState extends State<DevicesScreen> {
  late Future<List<DeviceModel>> _devices;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _devices = ProfileRepository(AppScope.of(context).api).devices();
  }

  Future<void> _disconnectAll() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Déconnecter tous les appareils ?'),
        content: const Text(
          'Les notifications push ne seront plus reçues sur ces appareils '
          'tant qu’ils ne seront pas réenregistrés.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Annuler'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Déconnecter'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    final repository = ProfileRepository(AppScope.of(context).api);

    try {
      await repository.disconnectAllDevices();
      if (!mounted) return;
      setState(() {
        _devices = repository.devices();
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Appareils déconnectés.')),
      );
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Appareils connectés'),
      ),
      body: FutureBuilder<List<DeviceModel>>(
        future: _devices,
        builder: (context, snapshot) {
          if (!snapshot.hasData) {
            return const Center(child: CircularProgressIndicator());
          }

          final devices = snapshot.data!;

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
            children: [
              const OfflineBanner(),
              if (devices.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(32),
                  child: Text(
                    'Aucun appareil enregistré pour ce compte.',
                    textAlign: TextAlign.center,
                  ),
                ),
              for (final device in devices)
                Card(
                  child: ListTile(
                    leading: Icon(
                      device.platform == 'ios' ? Icons.phone_iphone : Icons.phone_android,
                      color: AppColors.electric,
                    ),
                    title: Text(
                      device.platform == 'ios' ? 'iPhone' : 'Téléphone Android',
                    ),
                    subtitle: Text(
                      'Jeton ${device.tokenPreview} · '
                      '${device.lastSeenAt == null ? 'jamais vu' : 'vu le ${device.lastSeenAt!.day}/${device.lastSeenAt!.month}/${device.lastSeenAt!.year}'}',
                    ),
                  ),
                ),
              const SizedBox(height: 24),
              if (devices.isNotEmpty)
                OutlinedButton.icon(
                  onPressed: _disconnectAll,
                  icon: const Icon(Icons.logout),
                  label: const Text('Déconnecter tous les appareils'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppColors.critical,
                    minimumSize: const Size.fromHeight(48),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}
