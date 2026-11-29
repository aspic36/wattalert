import 'package:material_ui/material_ui.dart';

import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/utils/format.dart';
import '../../../shared/widgets/app_back_button.dart';
import '../../../shared/widgets/offline_banner.dart';
import '../data/profile_repository.dart';
import '../models/personal_stats.dart';

class PersonalStatsScreen extends StatefulWidget {
  const PersonalStatsScreen({super.key});

  @override
  State<PersonalStatsScreen> createState() => _PersonalStatsScreenState();
}

class _PersonalStatsScreenState extends State<PersonalStatsScreen> {
  late Future<PersonalStats> _stats;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _stats = ProfileRepository(AppScope.of(context).api).stats();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Statistiques personnelles'),
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          setState(() {
            _stats = ProfileRepository(AppScope.of(context).api).stats();
          });
          await _stats;
        },
        child: FutureBuilder<PersonalStats>(
          future: _stats,
          builder: (context, snapshot) {
            if (!snapshot.hasData) {
              return const Center(child: CircularProgressIndicator());
            }

            final stats = snapshot.data!;

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
              children: [
                const OfflineBanner(),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      children: [
                        Text(
                          '${formatKwh(stats.totalConsumptionKwh)} kWh',
                          style: const TextStyle(
                            fontSize: 36,
                            fontWeight: FontWeight.bold,
                            color: AppColors.electric,
                          ),
                        ),
                        const Text(
                          'consommation totale sur 30 jours',
                          style: TextStyle(color: AppColors.muted),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                _MetricCard(
                  icon: Icons.schedule,
                  label: 'Autonomie moyenne',
                  value: stats.averageAutonomyDays == null
                      ? 'Indéterminée'
                      : formatJours(stats.averageAutonomyDays!),
                ),
                _MetricCard(
                  icon: Icons.notifications_active_outlined,
                  label: 'Alertes reçues',
                  value: '${stats.alertsReceived}',
                ),
                _MetricCard(
                  icon: Icons.electrical_services_outlined,
                  label: 'Compteurs associés',
                  value: '${stats.metersCount}',
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _MetricCard extends StatelessWidget {
  const _MetricCard({required this.icon, required this.label, required this.value});

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: ListTile(
        leading: Icon(icon, color: AppColors.electric),
        title: Text(label),
        trailing: Text(
          value,
          style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
        ),
      ),
    );
  }
}
