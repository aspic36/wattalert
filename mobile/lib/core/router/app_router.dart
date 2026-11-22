import 'package:material_ui/material_ui.dart';
import 'package:go_router/go_router.dart';

import '../auth/auth_notifier.dart';
import '../di/app_scope.dart';
import '../theme/app_colors.dart';
import '../../features/auth/screens/splash_screen.dart';

class PlaceholderScreen extends StatelessWidget {
  const PlaceholderScreen({required this.title, super.key});

  final String title;

  @override
  Widget build(BuildContext context) {
    final auth = AppScope.of(context).auth;

    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: auth.isLoggedIn ? auth.signOut : null,
          ),
        ],
      ),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            const Icon(Icons.construction_outlined, size: 56, color: AppColors.electric),
            const SizedBox(height: 16),
            Text(title, style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: 8),
            const Text('Écran en cours de développement.'),
          ],
        ),
      ),
    );
  }
}

GoRouter createRouter(AuthNotifier auth) {
  return GoRouter(
    initialLocation: '/splash',
    refreshListenable: auth,
    redirect: (context, state) {
      final location = state.matchedLocation;

      if (!auth.isInitialized) {
        return location == '/splash' ? null : '/splash';
      }

      const authRoutes = ['/login', '/register', '/forgot-password'];
      final isAuthRoute = authRoutes.contains(location);

      if (!auth.isLoggedIn && location != '/splash' && !isAuthRoute) {
        return '/login';
      }

      if (auth.isLoggedIn && (location == '/splash' || isAuthRoute)) {
        return '/home';
      }

      return null;
    },
    routes: [
      GoRoute(path: '/splash', builder: (context, state) => const SplashScreen()),
      GoRoute(
        path: '/login',
        builder: (context, state) => const PlaceholderScreen(title: 'Connexion'),
      ),
      GoRoute(
        path: '/register',
        builder: (context, state) => const PlaceholderScreen(title: 'Inscription'),
      ),
      GoRoute(
        path: '/forgot-password',
        builder: (context, state) => const PlaceholderScreen(title: 'Mot de passe oublié'),
      ),
      GoRoute(
        path: '/home',
        builder: (context, state) => const PlaceholderScreen(title: 'Accueil'),
      ),
    ],
  );
}
