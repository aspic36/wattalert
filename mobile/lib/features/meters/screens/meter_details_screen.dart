import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/utils/format.dart';
import '../../../shared/widgets/simulation_badge.dart';
import '../../notifications/models/notification_model.dart';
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
  late Future<List<NotificationModel>> _alerts;
  late Future<List<Map<String, dynamic>>> _shares;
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
    final repository = MeterRepository(AppScope.of(context).api);
    _meter = repository.show(widget.meterId);
    _alerts = repository
        .notifications(widget.meterId)
        .then((items) => items.map(NotificationModel.fromJson).toList());
    _shares = repository.shares(widget.meterId);
  }

  Future<void> _share() async {
    final phoneController = TextEditingController();
    String role = 'viewer';

    final saved = await showDialog<bool>(
      context: context,
      builder: (context) => StatefulBuilder(
        builder: (context, setState) => AlertDialog(
          title: const Text('Partager le compteur'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: phoneController,
                keyboardType: TextInputType.phone,
                decoration: const InputDecoration(labelText: 'Téléphone'),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: role,
                decoration: const InputDecoration(labelText: 'Accès'),
                items: const [
                  DropdownMenuItem(value: 'viewer', child: Text('Lecture')),
                  DropdownMenuItem(value: 'editor', child: Text('Modification')),
                ],
                onChanged: (value) => setState(() => role = value ?? 'viewer'),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: const Text('Annuler'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(context, true),
              child: const Text('Partager'),
            ),
          ],
        ),
      ),
    );

    if (saved != true || !mounted) return;

    try {
      await MeterRepository(AppScope.of(context).api)
          .share(widget.meterId, phoneController.text, role);
      phoneController.dispose();
      if (!mounted) return;
      setState(() => _load());
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Compteur partagé.')),
      );
    } on ApiException catch (exception) {
      phoneController.dispose();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    }
  }

  Future<void> _unshare(int userId) async {
    try {
      await MeterRepository(AppScope.of(context).api).unshare(widget.meterId, userId);
      if (!mounted) return;
      setState(() => _load());
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    }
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
                          '${formatKwh(meter.creditKwh)} kWh',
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
                                value: '${formatKwh(forecast.avgDailyKwh)} kWh/j',
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Text(
                          forecast.depletionDate == null
                              ? 'Épuisement indéterminé'
                              : 'Épuisement estimé le ${formatDateLongue(forecast.depletionDate!)}',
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
                Text(
                  'ALERTES DU COMPTEUR',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: AppColors.muted,
                  ),
                ),
                const SizedBox(height: 8),
                FutureBuilder<List<NotificationModel>>(
                  future: _alerts,
                  builder: (context, snapshot) {
                    final alerts = snapshot.data ?? const <NotificationModel>[];

                    if (alerts.isEmpty) {
                      return const Card(
                        child: Padding(
                          padding: EdgeInsets.all(16),
                          child: Text('Aucune alerte pour ce compteur.'),
                        ),
                      );
                    }

                    return Column(
                      children: [
                        for (final alert in alerts.take(8))
                          Card(
                            child: ListTile(
                              leading: Icon(
                                Icons.notifications_active_outlined,
                                color: AppColors.alert(alert.threshold),
                              ),
                              title: Text(alert.body),
                              subtitle: Text(
                                '${alert.createdAt.day}/${alert.createdAt.month} '
                                '${alert.createdAt.hour.toString().padLeft(2, '0')}:'
                                '${alert.createdAt.minute.toString().padLeft(2, '0')}',
                              ),
                            ),
                          ),
                      ],
                    );
                  },
                ),
                const SizedBox(height: 24),
                Text(
                  'PARTAGE DU COMPTEUR',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: AppColors.muted,
                  ),
                ),
                const SizedBox(height: 8),
                FutureBuilder<List<Map<String, dynamic>>>(
                  future: _shares,
                  builder: (context, snapshot) {
                    final shares = snapshot.data ?? const [];

                    return Column(
                      children: [
                        for (final share in shares)
                          Card(
                            child: ListTile(
                              leading: const Icon(Icons.person_outline),
                              title: Text(share['name']?.toString() ?? ''),
                              subtitle: Text(share['role'] == 'editor'
                                  ? 'Peut modifier'
                                  : 'Lecture seule'),
                              trailing: IconButton(
                                icon: const Icon(Icons.person_remove),
                                onPressed: () => _unshare((share['id'] as num).toInt()),
                              ),
                            ),
                          ),
                        const SizedBox(height: 8),
                        OutlinedButton.icon(
                          onPressed: _share,
                          icon: const Icon(Icons.share),
                          label: const Text('Partager ce compteur'),
                        ),
                      ],
                    );
                  },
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
