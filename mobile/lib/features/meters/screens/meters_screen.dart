import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/simulation_badge.dart';
import '../../../shared/widgets/app_back_button.dart';
import '../data/meter_repository.dart';
import '../models/meter_model.dart';

class MetersScreen extends StatefulWidget {
  const MetersScreen({super.key});

  @override
  State<MetersScreen> createState() => _MetersScreenState();
}

class _MetersScreenState extends State<MetersScreen> {
  late Future<List<MeterModel>> _meters;

  bool _loaded = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_loaded) {
      return;
    }
    _loaded = true;
    _load();
  }

  void _load() {
    _meters = MeterRepository(AppScope.of(context).api).list();
  }

  Future<void> _refresh() async {
    _load();
    await _meters;
    if (mounted) setState(() {});
  }

  String _syncLabel(DateTime? date) {
    if (date == null) return 'Jamais synchronisé';
    final minutes = DateTime.now().difference(date).inMinutes;
    if (minutes < 1) return 'Sync. à l’instant';
    if (minutes < 60) return 'Sync. il y a $minutes min';
    return 'Sync. il y a ${minutes ~/ 60} h';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Mes compteurs'),
        actions: [
          IconButton(
            icon: const Icon(Icons.person_outline),
            onPressed: () => context.go('/profile'),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.go('/meters/add'),
        backgroundColor: AppColors.electric,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add),
        label: const Text('Ajouter un compteur'),
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<List<MeterModel>>(
          future: _meters,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }

            if (snapshot.hasError) {
              final message = snapshot.error is ApiException
                  ? (snapshot.error as ApiException).message
                  : 'Impossible de charger les compteurs.';

              return Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(message, textAlign: TextAlign.center),
                      const SizedBox(height: 16),
                      FilledButton(
                        onPressed: _refresh,
                        child: const Text('Réessayer'),
                      ),
                    ],
                  ),
                ),
              );
            }

            final meters = snapshot.data ?? [];

            if (meters.isEmpty) {
              return const Center(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Aucun compteur associé. Ajoutez-en un pour suivre votre crédit.',
                    textAlign: TextAlign.center,
                  ),
                ),
              );
            }

            return ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 88),
              itemCount: meters.length,
              itemBuilder: (context, index) {
                final meter = meters[index];
                final color = AppColors.alert(meter.forecast.alertState);

                return Card(
                  child: ListTile(
                    onTap: () => context.go('/meters/${meter.id}'),
                    title: Text(
                      meter.label,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    subtitle: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const SizedBox(height: 4),
                        Text(meter.meterNumber),
                        const SizedBox(height: 8),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(999),
                          child: LinearProgressIndicator(
                            value: (meter.forecast.percent / 100).clamp(0, 1),
                            minHeight: 8,
                            backgroundColor: AppColors.canvas,
                            color: color,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Text(
                              '${meter.forecast.percent.toStringAsFixed(0)} % · '
                              '${meter.forecast.daysLeft == null ? 'autonomie ?' : '${meter.forecast.daysLeft!.toInt()} j'}',
                              style: TextStyle(color: color, fontWeight: FontWeight.w600),
                            ),
                            const Spacer(),
                            Text(
                              _syncLabel(meter.lastSyncedAt),
                              style: const TextStyle(fontSize: 11, color: AppColors.muted),
                            ),
                          ],
                        ),
                        if (meter.isSimulated) const SizedBox(height: 6),
                        if (meter.isSimulated) const SimulationBadge(),
                      ],
                    ),
                    isThreeLine: true,
                  ),
                );
              },
            );
          },
        ),
      ),
    );
  }
}
