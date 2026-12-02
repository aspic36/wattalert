import 'dart:io';

import 'package:material_ui/material_ui.dart';

import '../../../core/di/app_scope.dart';
import '../../../core/sharing/share_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../meters/data/meter_repository.dart';
import '../../meters/models/meter_model.dart';
import '../../meters/models/reading_model.dart';
import '../../meters/models/recharge_model.dart';
import '../../../shared/widgets/meter_selector.dart';
import '../../../shared/widgets/offline_banner.dart';
import '../../../shared/utils/format.dart';

class HistoryTab extends StatefulWidget {
  const HistoryTab({super.key});

  @override
  State<HistoryTab> createState() => _HistoryTabState();
}

class _HistoryTabState extends State<HistoryTab> {
  late Future<List<MeterModel>> _meters;
  final _searchController = TextEditingController();
  MeterModel? _selected;
  int _filter = 0;
  DateTimeRange? _period;

  static const _filters = ['Tout', 'Recharges', 'Conso.'];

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

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _load() {
    _meters = MeterRepository(AppScope.of(context).api).list();
  }

  Future<void> _pickPeriod() async {
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime.now().subtract(const Duration(days: 365)),
      lastDate: DateTime.now(),
      initialDateRange: _period,
    );

    if (picked != null && mounted) {
      setState(() => _period = picked);
    }
  }

  Future<void> _exportCsv(MeterModel meter) async {
    final repository = MeterRepository(AppScope.of(context).api);
    final readings = await repository.readings(meter.id, '90d');
    final recharges = await repository.recharges(meter.id);

    final buffer = StringBuffer('Type;Date;Valeur (kWh)\n');

    for (final reading in readings.where((item) => item.consumptionKwh > 0)) {
      buffer.writeln(
        'Consommation;${formatDateCourte(reading.readingAt)};${formatKwh(-reading.consumptionKwh)}',
      );
    }

    for (final recharge in recharges) {
      buffer.writeln(
        'Recharge;${formatDateCourte(recharge.rechargedAt)};${formatKwh(recharge.amountKwh)}',
      );
    }

    final file = File('${Directory.systemTemp.path}/wattalert_historique.csv');
    await file.writeAsString(buffer.toString());

    await ShareService.file(file.path, 'text/csv');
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
          return const Center(child: Text('Ajoutez un compteur pour voir l’historique.'));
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
              const SizedBox(height: 12),
              TextField(
                controller: _searchController,
                decoration: const InputDecoration(
                  labelText: 'Rechercher',
                  hintText: 'Consommation, recharge…',
                  prefixIcon: Icon(Icons.search),
                ),
                onChanged: (_) => setState(() {}),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: SegmentedButton<int>(
                      segments: [
                        for (var i = 0; i < _filters.length; i++)
                          ButtonSegment(value: i, label: Text(_filters[i])),
                      ],
                      selected: {_filter},
                      onSelectionChanged: (values) => setState(() => _filter = values.first),
                    ),
                  ),
                  IconButton(
                    tooltip: 'Choisir une période',
                    icon: const Icon(Icons.date_range),
                    onPressed: _pickPeriod,
                  ),
                ],
              ),
              if (_period != null)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Text(
                    'Du ${formatDateCourte(_period!.start)} au ${formatDateCourte(_period!.end)}',
                    style: const TextStyle(fontSize: 12, color: AppColors.muted),
                  ),
                ),
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerRight,
                child: OutlinedButton.icon(
                  onPressed: () => _exportCsv(meter),
                  icon: const Icon(Icons.file_download_outlined),
                  label: const Text('Exporter CSV'),
                ),
              ),
              const SizedBox(height: 16),
              _HistoryList(
                meter: meter,
                filter: _filter,
                query: _searchController.text,
                period: _period,
              ),
            ],
          ),
        );
      },
    );
  }
}

class _HistoryList extends StatelessWidget {
  const _HistoryList({
    required this.meter,
    required this.filter,
    required this.query,
    required this.period,
  });

  final MeterModel meter;
  final int filter;
  final String query;
  final DateTimeRange? period;

  @override
  Widget build(BuildContext context) {
    final repository = MeterRepository(AppScope.of(context).api);

    return FutureBuilder(
      future: Future.wait([
        repository.readings(meter.id, '90d'),
        repository.recharges(meter.id),
      ]),
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }

        final results = snapshot.data!;
        final readings = results[0] as List<ReadingModel>;
        final recharges = results[1] as List<RechargeModel>;

        final items = <_HistoryItem>[
          if (filter != 1)
            for (final reading in readings)
              if (reading.consumptionKwh > 0)
                _HistoryItem(
                  date: reading.readingAt,
                  label: 'Consommation',
                  value: '-${formatKwh(reading.consumptionKwh)} kWh',
                  recharge: false,
                ),
          if (filter != 2)
            for (final recharge in recharges)
              _HistoryItem(
                date: recharge.rechargedAt,
                label: 'Recharge (${recharge.source})',
                value: '+${formatKwh(recharge.amountKwh)} kWh',
                recharge: true,
              ),
        ]..sort((a, b) => b.date.compareTo(a.date));

        final filtered = items.where((item) {
          final matchesQuery = query.trim().isEmpty ||
              item.label.toLowerCase().contains(query.trim().toLowerCase()) ||
              item.value.contains(query.trim());

          final matchesPeriod = period == null ||
              (!item.date.isBefore(period!.start) &&
                  !item.date.isAfter(period!.end.add(const Duration(days: 1))));

          return matchesQuery && matchesPeriod;
        }).toList();

        if (filtered.isEmpty) {
          return const Center(child: Text('Aucune donnée sur cette période.'));
        }

        return Column(
          children: [
            for (final item in filtered)
              Card(
                child: ListTile(
                  leading: CircleAvatar(
                    backgroundColor: item.recharge
                        ? AppColors.comfortable.withValues(alpha: 0.15)
                        : AppColors.info.withValues(alpha: 0.15),
                    child: Icon(
                      item.recharge ? Icons.add : Icons.bolt,
                      color: item.recharge ? AppColors.comfortable : AppColors.electric,
                    ),
                  ),
                  title: Text(item.label),
                  subtitle: Text(
                    '${item.date.day}/${item.date.month}/${item.date.year} · '
                    '${item.date.hour.toString().padLeft(2, '0')}:${item.date.minute.toString().padLeft(2, '0')}',
                  ),
                  trailing: Text(
                    item.value,
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: item.recharge ? AppColors.comfortable : AppColors.electric,
                    ),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}

class _HistoryItem {
  const _HistoryItem({
    required this.date,
    required this.label,
    required this.value,
    required this.recharge,
  });

  final DateTime date;
  final String label;
  final String value;
  final bool recharge;
}
