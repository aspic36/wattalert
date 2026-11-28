import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/simulation_badge.dart';
import '../data/meter_repository.dart';
import '../models/meter_model.dart';
import '../../../shared/widgets/app_back_button.dart';

class MeterDetailsScreen extends StatefulWidget {
  const MeterDetailsScreen({required this.meterId, super.key});

  final int meterId;

  @override
  State<MeterDetailsScreen> createState() => _MeterDetailsScreenState();
}

class _MeterDetailsScreenState extends State<MeterDetailsScreen> {
  late Future<MeterModel> _meter;
  bool _syncing = false;
  String? _error;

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
    _meter = MeterRepository(AppScope.of(context).api).show(widget.meterId);
  }

  Future<void> _sync() async {
    final scope = AppScope.of(context);
    final messenger = ScaffoldMessenger.of(context);
    setState(() => _syncing = true);

    try {
      await MeterRepository(scope.api).sync(widget.meterId);
      if (!context.mounted) return;
      _load();
      await _meter;
      if (!mounted) return;
      messenger.showSnackBar(
        const SnackBar(content: Text('Synchronisation terminée.')),
      );
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => _error = exception.message);
    } finally {
      if (mounted) setState(() => _syncing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Compteur'),
      ),
      body: FutureBuilder<MeterModel>(
        future: _meter,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }

          if (snapshot.hasError || !snapshot.hasData) {
            return Center(child: Text(_error ?? 'Compteur introuvable.'));
          }

          final meter = snapshot.data!;
          final forecast = meter.forecast;
          final color = AppColors.alert(forecast.alertState);

          return RefreshIndicator(
            onRefresh: () async {
              _load();
              await _meter;
              if (mounted) setState(() {});
            },
            child: ListView(
              padding: const EdgeInsets.all(24),
              children: [
                Text(
                  meter.label,
                  style: Theme.of(context).textTheme.headlineMedium,
                ),
                const SizedBox(height: 4),
                Text(meter.meterNumber, style: const TextStyle(color: AppColors.muted)),
                const SizedBox(height: 24),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(20),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(
                          '${meter.creditKwh.toStringAsFixed(1)} kWh',
                          style: TextStyle(fontSize: 36, fontWeight: FontWeight.bold, color: color),
                        ),
                        Text(
                          '${forecast.percent.toStringAsFixed(0)} % du crédit de référence',
                          style: const TextStyle(color: AppColors.muted),
                        ),
                        const SizedBox(height: 16),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(999),
                          child: LinearProgressIndicator(
                            value: (forecast.percent / 100).clamp(0, 1),
                            minHeight: 12,
                            backgroundColor: AppColors.canvas,
                            color: color,
                          ),
                        ),
                        const SizedBox(height: 20),
                        Row(
                          children: [
                            Expanded(
                              child: _Stat(
                                label: 'Autonomie',
                                value: forecast.daysLeft == null
                                    ? '?'
                                    : '${forecast.daysLeft!.toInt()} j',
                              ),
                            ),
                            Expanded(
                              child: _Stat(
                                label: 'Conso. moyenne',
                                value: '${forecast.avgDailyKwh.toStringAsFixed(1)} kWh/j',
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Text(
                          forecast.depletionDate == null
                              ? 'Épuisement indéterminé'
                              : 'Épuisement estimé le ${forecast.depletionDate!.day}/${forecast.depletionDate!.month}/${forecast.depletionDate!.year}',
                          style: const TextStyle(color: AppColors.muted),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                FilledButton.icon(
                  onPressed: _syncing ? null : _sync,
                  icon: _syncing
                      ? const SizedBox(
                          height: 16,
                          width: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(Icons.sync),
                  label: const Text('Synchroniser maintenant'),
                ),
                const SizedBox(height: 24),
                if (meter.isSimulated) const Center(child: SimulationBadge()),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
        const SizedBox(height: 4),
        Text(value, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold)),
      ],
    );
  }
}
