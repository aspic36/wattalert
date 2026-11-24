import 'package:material_ui/material_ui.dart';

import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../meters/data/meter_repository.dart';
import '../../meters/models/meter_model.dart';
import '../../meters/models/reading_model.dart';
import '../../../shared/widgets/meter_selector.dart';
import '../../../shared/widgets/simple_bar_chart.dart';
import '../../../shared/widgets/offline_banner.dart';

class StatsTab extends StatefulWidget {
  const StatsTab({super.key});

  @override
  State<StatsTab> createState() => _StatsTabState();
}

class _StatsTabState extends State<StatsTab> {
  late Future<List<MeterModel>> _meters;
  MeterModel? _selected;
  int _section = 0;
  String _range = '7d';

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

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<List<MeterModel>>(
      future: _meters,
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }

        final meters = snapshot.data!;

        if (meters.isEmpty) {
          return const Center(child: Text('Ajoutez un compteur pour voir les statistiques.'));
        }

        _selected ??= meters.first;
        final meter = meters.firstWhere(
          (item) => item.id == _selected!.id,
          orElse: () => meters.first,
        );

        return RefreshIndicator(
          onRefresh: () async {
            _load();
            await _meters;
            if (mounted) setState(() {});
          },
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
            children: [
              const OfflineBanner(),
              MeterSelector(
                meters: meters,
                selectedId: meter.id,
                onChanged: (id) => setState(() => _selected = meters.firstWhere((m) => m.id == id)),
              ),
              const SizedBox(height: 16),
              SegmentedButton<int>(
                segments: const [
                  ButtonSegment(value: 0, label: Text('Consommation'), icon: Icon(Icons.bar_chart)),
                  ButtonSegment(value: 1, label: Text('Prévision'), icon: Icon(Icons.trending_down)),
                ],
                selected: {_section},
                onSelectionChanged: (values) => setState(() => _section = values.first),
              ),
              const SizedBox(height: 20),
              if (_section == 0)
                _ConsumptionSection(meter: meter, range: _range, onRangeChanged: (range) {
                  setState(() => _range = range);
                })
              else
                _ForecastSection(meter: meter),
            ],
          ),
        );
      },
    );
  }
}

class _ConsumptionSection extends StatelessWidget {
  const _ConsumptionSection({
    required this.meter,
    required this.range,
    required this.onRangeChanged,
  });

  final MeterModel meter;
  final String range;
  final ValueChanged<String> onRangeChanged;

  @override
  Widget build(BuildContext context) {
    final repository = MeterRepository(AppScope.of(context).api);

    return FutureBuilder<List<ReadingModel>>(
      future: repository.readings(meter.id, range),
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }

        final readings = snapshot.data!;
        final values = readings.map((reading) => reading.consumptionKwh).toList();
        final labels = readings.length <= 10
            ? readings
                .map((reading) => '${reading.readingAt.day}/${reading.readingAt.month}')
                .toList()
            : <String>[];

        final total = values.fold<double>(0, (sum, value) => sum + value);
        final average = values.isEmpty ? 0.0 : total / values.length;
        final peak = values.isEmpty ? 0.0 : values.reduce((a, b) => a > b ? a : b);

        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: '7d', label: Text('7 j')),
                ButtonSegment(value: '30d', label: Text('30 j')),
                ButtonSegment(value: '90d', label: Text('90 j')),
              ],
              selected: {range},
              onSelectionChanged: (values) => onRangeChanged(values.first),
            ),
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: SimpleBarChart(
                  values: values,
                  labels: labels,
                  color: AppColors.electric,
                ),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                _Metric(label: 'Moyenne', value: '${average.toStringAsFixed(1)} kWh/j'),
                _Metric(label: 'Pic', value: '${peak.toStringAsFixed(1)} kWh'),
                _Metric(label: 'Total', value: '${total.toStringAsFixed(1)} kWh'),
              ],
            ),
            const SizedBox(height: 8),
            const Text(
              'Données simulées',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 11, color: AppColors.muted),
            ),
          ],
        );
      },
    );
  }
}

class _ForecastSection extends StatelessWidget {
  const _ForecastSection({required this.meter});

  final MeterModel meter;

  @override
  Widget build(BuildContext context) {
    final repository = MeterRepository(AppScope.of(context).api);

    return FutureBuilder(
      future: repository.forecast(meter.id),
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }

        final forecast = snapshot.data!;
        final daysLeft = forecast.daysLeft;

        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  children: [
                    Text(
                      daysLeft == null ? '?' : '${daysLeft.toInt()}',
                      style: const TextStyle(
                        fontSize: 56,
                        fontWeight: FontWeight.bold,
                        color: AppColors.night,
                      ),
                    ),
                    const Text('jours restants', style: TextStyle(color: AppColors.muted)),
                    const SizedBox(height: 16),
                    Text(
                      forecast.depletionDate == null
                          ? 'Autonomie indéterminée'
                          : 'Épuisement estimé : ${forecast.depletionDate!.day}/${forecast.depletionDate!.month}/${forecast.depletionDate!.year}',
                    ),
                    const SizedBox(height: 8),
                    Text(
                      'Basé sur la moyenne des derniers jours · ${forecast.reliability}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),
            FutureBuilder<List<ReadingModel>>(
              future: repository.readings(meter.id, '7d'),
              builder: (context, readingsSnapshot) {
                final readings = readingsSnapshot.data ?? const <ReadingModel>[];

                return Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        const Text('Descente du crédit'),
                        const SizedBox(height: 12),
                        SimpleBarChart(
                          values: readings.map((r) => r.creditKwh).toList(),
                          color: AppColors.alert(forecast.alertState),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ],
        );
      },
    );
  }
}

class _Metric extends StatelessWidget {
  const _Metric({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: Card(
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            children: [
              Text(label, style: const TextStyle(fontSize: 11, color: AppColors.muted)),
              const SizedBox(height: 4),
              Text(value, style: const TextStyle(fontWeight: FontWeight.bold)),
            ],
          ),
        ),
      ),
    );
  }
}
