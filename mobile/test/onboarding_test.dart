import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:wattalert_mobile/features/onboarding/screens/onboarding_screen.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('l onboarding est affiché une seule fois', () async {
    SharedPreferences.setMockInitialValues({});

    expect(await OnboardingScreen.isDone(), isFalse);

    final preferences = await SharedPreferences.getInstance();
    await preferences.setBool(OnboardingScreen.doneKey, true);

    expect(await OnboardingScreen.isDone(), isTrue);
  });
}
