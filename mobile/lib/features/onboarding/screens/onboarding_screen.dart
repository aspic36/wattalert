import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/simulation_badge.dart';

class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key});

  static const doneKey = 'wattalert_onboarding_done';

  static Future<bool> isDone() async {
    final preferences = await SharedPreferences.getInstance();
    return preferences.getBool(doneKey) ?? false;
  }

  @override
  State<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends State<OnboardingScreen> {
  final _controller = PageController();
  int _page = 0;

  static const _pages = [
    (
      icon: Icons.bolt,
      title: 'Suivez votre crédit',
      text: 'WattAlert affiche le crédit restant de vos compteurs prépayés '
          'et estime le nombre de jours avant la coupure.',
    ),
    (
      icon: Icons.notifications_active_outlined,
      title: 'Soyez prévenu à temps',
      text: 'Recevez des alertes à 50 %, 25 % et 10 % pour recharger '
          'avant que votre crédit ne soit épuisé.',
    ),
    (
      icon: Icons.science_outlined,
      title: 'Mode démonstration',
      text: 'Toutes les données des compteurs sont simulées par l’API. '
          'Aucune connexion réelle à la SBEE n’est effectuée.',
    ),
  ];

  Future<void> _finish() async {
    final preferences = await SharedPreferences.getInstance();
    await preferences.setBool(OnboardingScreen.doneKey, true);

    if (!mounted) return;

    final auth = AppScope.of(context).auth;
    context.go(auth.isLoggedIn ? '/home' : '/login');
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: PageView.builder(
                controller: _controller,
                itemCount: _pages.length,
                onPageChanged: (index) => setState(() => _page = index),
                itemBuilder: (context, index) {
                  final page = _pages[index];

                  return Padding(
                    padding: const EdgeInsets.all(32),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(page.icon, size: 88, color: AppColors.electric),
                        const SizedBox(height: 32),
                        Text(
                          page.title,
                          textAlign: TextAlign.center,
                          style: Theme.of(context).textTheme.headlineMedium,
                        ),
                        const SizedBox(height: 16),
                        Text(
                          page.text,
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: AppColors.muted),
                        ),
                        const SizedBox(height: 24),
                        const SimulationBadge(),
                      ],
                    ),
                  );
                },
              ),
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 0; i < _pages.length; i++)
                  Container(
                    margin: const EdgeInsets.symmetric(horizontal: 4),
                    width: 8,
                    height: 8,
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      color: i == _page ? AppColors.electric : AppColors.muted.withValues(alpha: 0.3),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 24),
            Padding(
              padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
              child: FilledButton(
                onPressed: () {
                  if (_page < _pages.length - 1) {
                    _controller.nextPage(
                      duration: const Duration(milliseconds: 300),
                      curve: Curves.easeInOut,
                    );
                    return;
                  }

                  _finish();
                },
                child: Text(_page < _pages.length - 1 ? 'Suivant' : 'Commencer'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
