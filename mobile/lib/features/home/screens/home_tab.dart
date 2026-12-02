import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/models/app_user.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/widget_bridge.dart';
import '../../auth/data/auth_repository.dart';
import '../../meters/data/meter_repository.dart';
import '../../meters/models/meter_model.dart';
import '../../meters/models/forecast_model.dart';
import '../../../shared/utils/format.dart';
import '../../../shared/widgets/credit_gauge.dart';
import '../../../shared/widgets/simulation_badge.dart';
import '../../../shared/widgets/offline_banner.dart';

class HomeTab extends StatefulWidget {
  const HomeTab({super.key});

  @override
  State<HomeTab> createState() => _HomeTabState();
}

class _HomeTabState extends State<HomeTab> {
  late Future<List<MeterModel>> _meters;
  MeterModel? _selected;
  AppUser? _user;
  bool _busy = false;

  bool _loaded = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_loaded) {
      return;
    }
    _loaded = true;
    _load();
    _loadUser();

    _meters.then((meters) {
      if (meters.isNotEmpty) {
        WidgetBridge.update(meters.first);
      }
    }).catchError((_) {});
  }

  void _load() {
    _meters = MeterRepository(AppScope.of(context).api).list();
  }

  Future<void> _loadUser() async {
    final auth = AppScope.of(context).auth;
    if (auth.user != null) {
      setState(() => _user = auth.user);
      return;
    }

    try {
      final user = await AuthRepository(AppScope.of(context).api).me();
      auth.setUser(user);
      if (mounted) setState(() => _user = user);
    } on ApiException {
      return;
    }
  }

  Future<void> _refresh() async {
    _load();
    final meters = await _meters;
    if (!mounted) return;
    setState(() {
      if (_selected != null) {
        _selected = meters.where((meter) => meter.id == _selected!.id).firstOrNull;
      }
      _selected ??= meters.firstOrNull;
    });

    if (_selected != null) {
      WidgetBridge.update(_selected!);
    }
  }

  Future<void> _sync(MeterModel meter) async {
    setState(() => _busy = true);
    final api = AppScope.of(context).api;

    try {
      await MeterRepository(api).sync(meter.id);
      await _refresh();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Synchronisation terminée.')),
      );
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _showRechargeDialog(MeterModel meter) async {
    final amountController = TextEditingController(text: '70');
    final formKey = GlobalKey<FormState>();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Enregistrer une recharge'),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: amountController,
            autofocus: true,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(
              labelText: 'Crédit acheté (kWh)',
              prefixIcon: Icon(Icons.bolt),
            ),
            validator: (value) {
              final amount = double.tryParse(value ?? '');
              if (amount == null || amount <= 0) return 'Quantité invalide.';
              return null;
            },
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Annuler'),
          ),
          FilledButton(
            onPressed: () {
              if (!formKey.currentState!.validate()) return;
              Navigator.pop(dialogContext, true);
            },
            child: const Text('Enregistrer'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    final api = AppScope.of(context).api;

    try {
      await MeterRepository(api).recharge(meter.id, double.parse(amountController.text));
      amountController.dispose();
      if (!mounted) return;
      await _refresh();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Recharge enregistrée. Nouveau cycle d’alertes.')),
      );
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    } finally {
      amountController.dispose();
    }
  }

  @override
  Widget build(BuildContext context) {
    final firstName = _user?.name.split(' ').first ?? 'vous';

    return RefreshIndicator(
      onRefresh: _refresh,
      child: FutureBuilder<List<MeterModel>>(
        future: _meters,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting && _selected == null) {
            return const Center(child: CircularProgressIndicator());
          }

          final meters = snapshot.data ?? const <MeterModel>[];

          if (meters.isEmpty && !snapshot.hasData) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(
                  snapshot.hasError ? 'Impossible de charger les compteurs.' : 'Chargement…',
                  textAlign: TextAlign.center,
                ),
              ),
            );
          }

          if (meters.isEmpty) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.electrical_services_outlined, size: 64, color: AppColors.muted),
                  const SizedBox(height: 16),
                  const Text('Aucun compteur associé.', textAlign: TextAlign.center),
                  const SizedBox(height: 16),
                  FilledButton(
                    onPressed: () => context.go('/meters/add'),
                    child: const Text('Ajouter un compteur'),
                  ),
                ],
              ),
            );
          }

          _selected ??= meters.first;
          final meter = meters.firstWhere(
            (item) => item.id == _selected!.id,
            orElse: () => meters.first,
          );
          final forecast = meter.forecast;
          final color = AppColors.alert(forecast.alertState);

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 32),
            children: [
              const OfflineBanner(),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Bonjour, $firstName',
                          style: Theme.of(context).textTheme.headlineMedium,
                        ),
                      ],
                    ),
                  ),
                  if (meter.isSimulated) const SimulationBadge(),
                  const SizedBox(width: 8),
                  IconButton(
                    icon: const Icon(Icons.notifications_none),
                    tooltip: 'Notifications',
                    onPressed: () => context.go('/notifications'),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              DropdownButtonFormField<int>(
                initialValue: meter.id,
                decoration: const InputDecoration(
                  labelText: 'Compteur',
                  prefixIcon: Icon(Icons.electrical_services_outlined),
                ),
                items: [
                  for (final item in meters)
                    DropdownMenuItem(value: item.id, child: Text(item.label)),
                ],
                onChanged: (value) => setState(
                  () => _selected = meters.firstWhere((item) => item.id == value),
                ),
              ),
              const SizedBox(height: 16),
              _ComparisonCard(meters: meters),
              const SizedBox(height: 8),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.lightbulb_outline, color: AppColors.warning),
                  title: const Text('Conseil de recharge'),
                  subtitle: Text(_rechargeAdvice(meter)),
                ),
              ),
              const SizedBox(height: 8),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      CreditGauge(
                        percent: forecast.percent,
                        creditKwh: meter.creditKwh,
                        color: color,
                      ),
                      const SizedBox(height: 16),
                      Row(
                        children: [
                          Expanded(
                            child: _Stat(
                              icon: Icons.schedule,
                              label: 'Autonomie',
                              value: forecast.daysLeft == null
                                  ? '?'
                                  : formatJours(forecast.daysLeft!),
                            ),
                          ),
                          Expanded(
                            child: _Stat(
                              icon: Icons.show_chart,
                              label: 'Conso. moyenne',
                              value: '${formatKwh(forecast.avgDailyKwh)} kWh/j',
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 8),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.event_outlined, color: AppColors.electric),
                  title: const Text('Épuisement estimé'),
                  subtitle: Text(
                    forecast.depletionDate == null
                        ? 'Autonomie indéterminée'
                        : 'Le ${formatDateLongue(forecast.depletionDate!)}',
                  ),
                  trailing: Text(
                    formatReliability(forecast.reliability),
                    style: const TextStyle(fontSize: 11, color: AppColors.muted),
                  ),
                ),
              ),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.notifications_active_outlined, color: AppColors.warning),
                  title: const Text('Prochaine alerte'),
                  subtitle: Text(_nextAlertLabel(meter, forecast)),
                ),
              ),
              const SizedBox(height: 8),
              ListTile(
                leading: Icon(Icons.sync, color: AppColors.electric),
                title: Text(
                  meter.lastSyncedAt == null
                      ? 'Jamais synchronisé'
                      : 'Sync. il y a ${DateTime.now().difference(meter.lastSyncedAt!).inMinutes} min',
                ),
                trailing: _busy
                    ? const SizedBox(
                        height: 18,
                        width: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : IconButton(
                        icon: const Icon(Icons.refresh),
                        onPressed: () => _sync(meter),
                      ),
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: () => _showRechargeDialog(meter),
                icon: const Icon(Icons.add),
                label: const Text('Enregistrer une recharge'),
              ),
            ],
          );
        },
      ),
    );
  }
}

String _rechargeAdvice(MeterModel meter) {
  final daysLeft = meter.forecast.daysLeft;

  if (daysLeft == null || meter.forecast.avgDailyKwh <= 0) {
    return 'Historique insuffisant pour donner un conseil.';
  }

  final weekday = DateTime.now().weekday;

  if (daysLeft <= 1) {
    return 'Rechargez aujourd’hui : la coupure est imminente.';
  }

  if ((weekday == 4 || weekday == 5) && daysLeft <= 4) {
    return 'Rechargez avant le week-end pour éviter une coupure.';
  }

  if (daysLeft <= 7) {
    return 'Prévoyez une recharge dans les prochains jours.';
  }

  return 'Votre autonomie est confortable, aucune recharge urgente.';
}

class _ComparisonCard extends StatelessWidget {
  const _ComparisonCard({required this.meters});

  final List<MeterModel> meters;

  @override
  Widget build(BuildContext context) {
    if (meters.length < 2) {
      return const SizedBox.shrink();
    }

    final ranked = [...meters]
      ..sort((a, b) => b.forecast.avgDailyKwh.compareTo(a.forecast.avgDailyKwh));

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.compare_arrows, color: AppColors.electric),
                const SizedBox(width: 8),
                Text(
                  'Comparaison des compteurs',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ],
            ),
            const SizedBox(height: 8),
            for (var i = 0; i < ranked.length; i++)
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: CircleAvatar(
                  backgroundColor: i == 0
                      ? AppColors.warning.withValues(alpha: 0.2)
                      : AppColors.canvas,
                  child: Icon(
                    i == 0 ? Icons.trending_up : Icons.electrical_services_outlined,
                    color: i == 0 ? AppColors.warning : AppColors.muted,
                    size: 18,
                  ),
                ),
                title: Text(ranked[i].label),
                subtitle: Text(
                  '${formatKwh(ranked[i].forecast.avgDailyKwh)} kWh/jour',
                ),
                trailing: i == 0
                    ? const Text(
                        'Consomme le plus',
                        style: TextStyle(
                          fontSize: 11,
                          color: AppColors.warning,
                          fontWeight: FontWeight.bold,
                        ),
                      )
                    : Text('${ranked[i].forecast.percent.toStringAsFixed(0)} %'),
              ),
          ],
        ),
      ),
    );
  }
}

String _nextAlertLabel(MeterModel meter, ForecastModel forecast) {
  const thresholds = [50, 25, 10, 5];

  for (final threshold in thresholds) {
    if (forecast.percent <= threshold) {
      continue;
    }

    final targetKwh = meter.referenceCreditKwh * threshold / 100;

    if (forecast.avgDailyKwh <= 0 || meter.creditKwh <= targetKwh) {
      return 'Prochaine alerte à $threshold % (imminente)';
    }

    final days = (meter.creditKwh - targetKwh) / forecast.avgDailyKwh;

    return 'Prochaine alerte à $threshold % (dans ${formatJours(days)})';
  }

  return 'Alerte critique atteinte';
}

class _Stat extends StatelessWidget {
  const _Stat({required this.icon, required this.label, required this.value});

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 20, color: AppColors.electric),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
              const SizedBox(height: 4),
              Text(value, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600)),
            ],
          ),
        ),
      ],
    );
  }
}
