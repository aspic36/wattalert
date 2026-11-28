import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/api/api_exception.dart';
import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../data/notification_repository.dart';
import '../models/notification_model.dart';
import '../../../shared/widgets/offline_banner.dart';
import '../../../shared/widgets/app_back_button.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  late Future<List<NotificationModel>> _notifications;
  int _filter = 0;

  static const _colors = {
    'info': AppColors.info,
    'warning': AppColors.warning,
    'urgent': AppColors.urgent,
    'critical': AppColors.critical,
  };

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
    _notifications = NotificationRepository(AppScope.of(context).api).list();
  }

  Future<void> _markAsRead(NotificationModel notification) async {
    try {
      final updated = await NotificationRepository(AppScope.of(context).api)
          .markAsRead(notification.id);
      if (!mounted) return;
      _load();
      await _notifications;
      if (!mounted) return;
      context.go('/meters/${updated.meterId}');
    } on ApiException catch (exception) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(exception.message)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope<Object?>(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop && mounted) {
          AppBackButton.goBack(context, '/home');
        }
      },
      child: Scaffold(
      appBar: AppBar(
        leading: const AppBackButton(),
        title: const Text('Notifications'),
      ),
      body: FutureBuilder<List<NotificationModel>>(
        future: _notifications,
        builder: (context, snapshot) {
          if (!snapshot.hasData) {
            return const Center(child: CircularProgressIndicator());
          }

          final all = snapshot.data!;
          final items = _filter == 0 ? all : all.where((item) => !item.isRead).toList();

          if (items.isEmpty) {
            return Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(Icons.notifications_off_outlined, size: 56, color: AppColors.muted),
                  const SizedBox(height: 16),
                  Text(
                    _filter == 0
                        ? 'Aucune alerte. Votre crédit est confortable.'
                        : 'Aucune alerte non lue.',
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: () async {
              _load();
              await _notifications;
              if (mounted) setState(() {});
            },
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
              children: [
                const OfflineBanner(),
                SegmentedButton<int>(
                  segments: const [
                    ButtonSegment(value: 0, label: Text('Toutes')),
                    ButtonSegment(value: 1, label: Text('Non lues')),
                  ],
                  selected: {_filter},
                  onSelectionChanged: (values) => setState(() => _filter = values.first),
                ),
                const SizedBox(height: 12),
                for (final item in items)
                  Card(
                    child: ListTile(
                      onTap: () => _markAsRead(item),
                      leading: CircleAvatar(
                        backgroundColor: (_colors[item.threshold] ?? AppColors.muted)
                            .withValues(alpha: 0.15),
                        child: Icon(
                          Icons.notifications_active_outlined,
                          color: _colors[item.threshold] ?? AppColors.muted,
                        ),
                      ),
                      title: Text(
                        item.title,
                        style: TextStyle(
                          fontWeight: item.isRead ? FontWeight.normal : FontWeight.bold,
                        ),
                      ),
                      subtitle: Text(item.body),
                      trailing: Text(
                        '${item.createdAt.day}/${item.createdAt.month} '
                        '${item.createdAt.hour.toString().padLeft(2, '0')}:'
                        '${item.createdAt.minute.toString().padLeft(2, '0')}',
                        style: const TextStyle(fontSize: 11, color: AppColors.muted),
                      ),
                    ),
                  ),
              ],
            ),
          );
        },
      ),
      ),
    );
  }
}
