import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';

class AppBackButton extends StatelessWidget {
  const AppBackButton({this.fallbackRoute = '/home', super.key});

  final String fallbackRoute;

  static void goBack(BuildContext context, [String fallback = '/home']) {
    if (context.canPop()) {
      context.pop();
      return;
    }

    context.go(fallback);
  }

  @override
  Widget build(BuildContext context) {
    return IconButton(
      icon: const Icon(Icons.arrow_back),
      tooltip: 'Retour',
      onPressed: () => goBack(context, fallbackRoute),
    );
  }
}
