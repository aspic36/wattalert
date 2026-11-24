import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../meters/data/meter_repository.dart';
import '../../meters/models/alert_setting_model.dart';
import '../../meters/models/meter_model.dart';
import '../../../shared/widgets/meter_selector.dart';
import '../../../shared/widgets/simulation_badge.dart';

class SettingsTab extends StatefulWidget {
  const SettingsTab({super.key});

  @override
  State<SettingsTab> createState() => _SettingsTabState();
}

class _SettingsTabState extends State<SettingsTab> {
  late Future<List<MeterModel>> _meters;
  late Future<Map<String, dynamic>> _publicSettings;
  MeterModel? _selected;

  bool _loaded = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_loaded) {
      return;
    }
    _loaded = true;
    final api = AppScope.of(context).api;
    _meters = MeterRepository(api).list();
    _publicSettings = api.get('/settings').then(
      (value) => (value as Map<String, dynamic>?) ?? <String, dynamic>{},
    );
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
          return const Center(child: Text('Ajoutez un compteur pour régler ses alertes.'));
        }

        _selected ??= meters.first;
        final meter = meters.firstWhere(
          (item) => item.id == _selected!.id,
          orElse: () => meters.first,
        );

        return ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
          children: [
            MeterSelector(
              meters: meters,
              selectedId: meter.id,
              onChanged: (id) => setState(() => _selected = meters.firstWhere((m) => m.id == id)),
            ),
            const SizedBox(height: 16),
            Text(
              'SEUILS D’ALERTE',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: AppColors.muted,
              ),
            ),
            const SizedBox(height: 8),
            _ThresholdForm(meter: meter),
            const SizedBox(height: 20),
            Text(
              'NOTIFICATIONS',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: AppColors.muted,
              ),
            ),
            const SizedBox(height: 8),
            FutureBuilder<Map<String, dynamic>>(
              future: _publicSettings,
              builder: (context, settingsSnapshot) {
                final settings = settingsSnapshot.data ?? const <String, dynamic>{};

                return Column(
                  children: [
                    SwitchListTile(
                      value: settings['notifications_enabled'] == '1',
                      onChanged: null,
                      title: const Text('Notifications push'),
                      subtitle: const Text('Activées par l’administrateur'),
                    ),
                    ListTile(
                      leading: const Icon(Icons.schedule, color: AppColors.electric),
                      title: const Text('Rappel quotidien (urgent)'),
                      subtitle: Text((settings['daily_reminder_time'] ?? '08:00').toString()),
                    ),
                    ListTile(
                      leading: const Icon(Icons.calculate_outlined, color: AppColors.electric),
                      title: const Text('Fenêtre de calcul'),
                      subtitle: Text('${settings['forecast_window_days'] ?? '7'} jours'),
                    ),
                    ListTile(
                      leading: const Icon(Icons.sync, color: AppColors.electric),
                      title: const Text('Fréquence de synchronisation'),
                      subtitle: Text('${settings['sync_frequency_minutes'] ?? '15'} minutes'),
                    ),
                    if (settings['show_simulation_badge'] == '1')
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 8),
                        child: Center(child: SimulationBadge()),
                      ),
                  ],
                );
              },
            ),
            const SizedBox(height: 24),
            Text(
              'APPARENCE',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: AppColors.muted,
              ),
            ),
            const SizedBox(height: 8),
            SegmentedButton<ThemeMode>(
              segments: const [
                ButtonSegment(value: ThemeMode.light, label: Text('Clair')),
                ButtonSegment(value: ThemeMode.dark, label: Text('Sombre')),
                ButtonSegment(value: ThemeMode.system, label: Text('Système')),
              ],
              selected: {AppScope.of(context).theme.mode},
              onSelectionChanged: (values) => AppScope.of(context).theme.set(values.first),
            ),
            const SizedBox(height: 24),
            OutlinedButton.icon(
              onPressed: () async {
                final auth = AppScope.of(context).auth;
                await auth.signOut();
                if (!context.mounted) return;
                context.go('/login');
              },
              icon: const Icon(Icons.logout),
              label: const Text('Se déconnecter'),
              style: OutlinedButton.styleFrom(
                foregroundColor: AppColors.critical,
                minimumSize: const Size.fromHeight(48),
              ),
            ),
          ],
        );
      },
    );
  }
}

class _ThresholdForm extends StatefulWidget {
  const _ThresholdForm({required this.meter});

  final MeterModel meter;

  @override
  State<_ThresholdForm> createState() => _ThresholdFormState();
}

class _ThresholdFormState extends State<_ThresholdForm> {
  late Future<AlertSettingModel> _settings;
  AlertSettingModel? _current;
  bool _saving = false;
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
    _settings = MeterRepository(AppScope.of(context).api).alertSettings(widget.meter.id);
  }

  Future<void> _save() async {
    if (_current == null) return;

    setState(() {
      _saving = true;
      _error = null;
    });

    final api = AppScope.of(context).api;

    try {
      final updated = await MeterRepository(api)
          .updateAlertSettings(widget.meter.id, _current!);
      if (!mounted) return;
      setState(() => _current = updated);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Seuils enregistrés.')),
      );
    } on ApiException catch (exception) {
      if (!mounted) return;
      setState(() => _error = exception.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<AlertSettingModel>(
      future: _settings,
      builder: (context, snapshot) {
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }

        _current ??= snapshot.data!;
        final settings = _current!;

        return Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Text(_error!, style: const TextStyle(color: AppColors.critical)),
                  ),
                _thresholdSlider(
                  label: 'Information',
                  value: settings.infoPct,
                  color: AppColors.info,
                  onChanged: (value) => setState(
                    () => _current = AlertSettingModel(
                      infoPct: value.toInt(),
                      warningPct: settings.warningPct,
                      urgentPct: settings.urgentPct,
                      criticalPct: settings.criticalPct,
                      dailyReminderTime: settings.dailyReminderTime,
                    ),
                  ),
                ),
                _thresholdSlider(
                  label: 'Avertissement',
                  value: settings.warningPct,
                  color: AppColors.warning,
                  onChanged: (value) => setState(
                    () => _current = AlertSettingModel(
                      infoPct: settings.infoPct,
                      warningPct: value.toInt(),
                      urgentPct: settings.urgentPct,
                      criticalPct: settings.criticalPct,
                      dailyReminderTime: settings.dailyReminderTime,
                    ),
                  ),
                ),
                _thresholdSlider(
                  label: 'Urgent',
                  value: settings.urgentPct,
                  color: AppColors.urgent,
                  onChanged: (value) => setState(
                    () => _current = AlertSettingModel(
                      infoPct: settings.infoPct,
                      warningPct: settings.warningPct,
                      urgentPct: value.toInt(),
                      criticalPct: settings.criticalPct,
                      dailyReminderTime: settings.dailyReminderTime,
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                ListTile(
                  contentPadding: EdgeInsets.zero,
                  leading: const Icon(Icons.access_time, color: AppColors.electric),
                  title: const Text('Heure du rappel urgent'),
                  trailing: TextButton(
                    onPressed: () async {
                      final parts = settings.dailyReminderTime.split(':');
                      final time = TimeOfDay(
                        hour: int.tryParse(parts.first) ?? 8,
                        minute: int.tryParse(parts.last) ?? 0,
                      );
                      final picked = await showTimePicker(
                        context: context,
                        initialTime: time,
                      );
                      if (picked == null || !mounted) return;
                      setState(() => _current = AlertSettingModel(
                            infoPct: settings.infoPct,
                            warningPct: settings.warningPct,
                            urgentPct: settings.urgentPct,
                            criticalPct: settings.criticalPct,
                            dailyReminderTime:
                                '${picked.hour.toString().padLeft(2, '0')}:'
                                '${picked.minute.toString().padLeft(2, '0')}',
                          ));
                    },
                    child: Text(settings.dailyReminderTime),
                  ),
                ),
                const SizedBox(height: 8),
                FilledButton(
                  onPressed: _saving ? null : _save,
                  child: _saving
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Text('Enregistrer les seuils'),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _thresholdSlider({
    required String label,
    required int value,
    required Color color,
    required ValueChanged<double> onChanged,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label),
            Text('$value %', style: TextStyle(fontWeight: FontWeight.bold, color: color)),
          ],
        ),
        Slider(
          value: value.toDouble(),
          min: 1,
          max: 99,
          divisions: 98,
          activeColor: color,
          onChanged: onChanged,
        ),
      ],
    );
  }
}
