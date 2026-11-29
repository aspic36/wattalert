import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/app_drawer.dart';
import '../../history/screens/history_tab.dart';
import '../../settings/screens/settings_tab.dart';
import '../../stats/screens/stats_tab.dart';
import 'home_tab.dart';

class MainShell extends StatefulWidget {
  const MainShell({super.key});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _index = 0;
  DateTime? _lastBackAt;

  static const _titles = ['WattAlert', 'Consommation', 'Historique', 'Réglages'];

  void _handleBack() {
    if (_index != 0) {
      setState(() => _index = 0);
      return;
    }

    final now = DateTime.now();

    if (_lastBackAt != null && now.difference(_lastBackAt!).inSeconds < 2) {
      SystemNavigator.pop();
      return;
    }

    _lastBackAt = now;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Appuyez à nouveau pour quitter.'),
        duration: Duration(seconds: 2),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return PopScope<Object?>(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) {
          _handleBack();
        }
      },
      child: Scaffold(
      appBar: AppBar(
        leading: Builder(
          builder: (context) => IconButton(
            icon: const Icon(Icons.menu),
            tooltip: 'Menu',
            onPressed: () => Scaffold.of(context).openDrawer(),
          ),
        ),
        title: Text(_titles[_index]),
      ),
      drawer: AppDrawer(
        onSelectTab: (index) => setState(() => _index = index),
      ),
      body: IndexedStack(
        index: _index,
        children: [
          const HomeTab(),
          const StatsTab(),
          const HistoryTab(),
          const SettingsTab(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (index) => setState(() => _index = index),
        indicatorColor: Colors.transparent,
        labelTextStyle: WidgetStateProperty.resolveWith((states) {
          final selected = states.contains(WidgetState.selected);
          return TextStyle(
            color: selected ? AppColors.electric : AppColors.muted,
            fontSize: 12,
            fontWeight: selected ? FontWeight.w600 : FontWeight.normal,
          );
        }),
        destinations: [
          _destination(
            index: 0,
            icon: Icons.home_outlined,
            selectedIcon: Icons.home,
            label: 'Accueil',
          ),
          _destination(
            index: 1,
            icon: Icons.bar_chart_outlined,
            selectedIcon: Icons.bar_chart,
            label: 'Stats',
          ),
          _destination(
            index: 2,
            icon: Icons.history,
            selectedIcon: Icons.history,
            label: 'Historique',
          ),
          _destination(
            index: 3,
            icon: Icons.settings_outlined,
            selectedIcon: Icons.settings,
            label: 'Réglages',
          ),
        ],
      ),
      ),
    );
  }

  NavigationDestination _destination({
    required int index,
    required IconData icon,
    required IconData selectedIcon,
    required String label,
  }) {
    final selected = _index == index;
    final color = selected ? AppColors.electric : AppColors.muted;

    return NavigationDestination(
      icon: Icon(icon, color: color),
      selectedIcon: Icon(selectedIcon, color: color),
      label: label,
    );
  }
}
