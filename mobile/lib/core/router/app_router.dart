import 'package:flutter/widgets.dart';
import 'package:go_router/go_router.dart';

import '../auth/auth_notifier.dart';
import '../updater/update_gate.dart';
import '../../features/auth/screens/forgot_password_screen.dart';
import '../../features/auth/screens/login_screen.dart';
import '../../features/auth/screens/register_screen.dart';
import '../../features/auth/screens/reset_password_screen.dart';
import '../../features/auth/screens/splash_screen.dart';
import '../../features/home/screens/main_shell.dart';
import '../../features/meters/screens/add_meter_screen.dart';
import '../../features/meters/screens/meter_details_screen.dart';
import '../../features/meters/screens/meters_screen.dart';
import '../../features/onboarding/screens/onboarding_screen.dart';
import '../../features/notifications/screens/notifications_screen.dart';
import '../../features/profile/screens/devices_screen.dart';
import '../../features/profile/screens/help_screen.dart';
import '../../features/profile/screens/personal_stats_screen.dart';
import '../../features/profile/screens/profile_screen.dart';
import '../../shared/widgets/update_required_screen.dart';

final rootNavigatorKey = GlobalKey<NavigatorState>();

GoRouter createRouter(AuthNotifier auth) {
  return GoRouter(
    navigatorKey: rootNavigatorKey,
    initialLocation: '/splash',
    refreshListenable: Listenable.merge([auth, UpdateGate.required]),
    redirect: (context, state) {
      final location = state.matchedLocation;

      if (UpdateGate.required.value) {
        return location == '/update-required' ? null : '/update-required';
      }

      if (location == '/update-required') {
        return '/home';
      }

      if (!auth.isInitialized) {
        return location == '/splash' ? null : '/splash';
      }

      const authRoutes = [
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/onboarding',
      ];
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
        path: '/onboarding',
        builder: (context, state) => const OnboardingScreen(),
      ),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(path: '/register', builder: (context, state) => const RegisterScreen()),
      GoRoute(
        path: '/forgot-password',
        builder: (context, state) => const ForgotPasswordScreen(),
      ),
      GoRoute(
        path: '/reset-password',
        builder: (context, state) => ResetPasswordScreen(
          login: state.uri.queryParameters['login'] ?? '',
        ),
      ),
      GoRoute(path: '/home', builder: (context, state) => const MainShell()),
      GoRoute(path: '/meters', builder: (context, state) => const MetersScreen()),
      GoRoute(path: '/meters/add', builder: (context, state) => const AddMeterScreen()),
      GoRoute(
        path: '/meters/:id',
        builder: (context, state) => MeterDetailsScreen(
          meterId: int.parse(state.pathParameters['id'] ?? '0'),
        ),
      ),
      GoRoute(
        path: '/notifications',
        builder: (context, state) => const NotificationsScreen(),
      ),
      GoRoute(path: '/profile', builder: (context, state) => const ProfileScreen()),
      GoRoute(
        path: '/profile/stats',
        builder: (context, state) => const PersonalStatsScreen(),
      ),
      GoRoute(
        path: '/profile/devices',
        builder: (context, state) => const DevicesScreen(),
      ),
      GoRoute(path: '/help', builder: (context, state) => const HelpScreen()),
      GoRoute(
        path: '/update-required',
        builder: (context, state) => const UpdateRequiredScreen(),
      ),
    ],
  );
}
