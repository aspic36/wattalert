import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import '../../onboarding/screens/onboarding_screen.dart';

import '../../../core/di/app_scope.dart';
import '../../../core/theme/app_colors.dart';
import '../../../shared/widgets/simulation_badge.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  @override
  void initState() {
    super.initState();
    Future<void>.delayed(const Duration(milliseconds: 900), () async {
      final done = await OnboardingScreen.isDone();
      if (!mounted) return;

      if (!done) {
        context.go('/onboarding');
        return;
      }

      final auth = AppScope.of(context).auth;
      context.go(auth.isLoggedIn ? '/home' : '/login');
    });
  }

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.bolt, size: 84, color: AppColors.spark),
            SizedBox(height: 16),
            Text(
              'WattAlert',
              style: TextStyle(
                fontSize: 32,
                fontWeight: FontWeight.bold,
                color: AppColors.night,
              ),
            ),
            SizedBox(height: 8),
            Text(
              'Votre consommation électrique sous contrôle.',
              style: TextStyle(fontSize: 14, color: AppColors.muted),
            ),
            SizedBox(height: 40),
            CircularProgressIndicator(color: AppColors.electric),
            SizedBox(height: 24),
            SimulationBadge(),
          ],
        ),
      ),
    );
  }
}
