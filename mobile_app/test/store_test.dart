import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:waqtak/main.dart';
import 'package:waqtak/screens.dart';
import 'package:waqtak/screens2.dart';
import 'package:waqtak/store.dart';
import 'package:waqtak/theme.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('server address', () {
    test('a saved address survives a restart', () async {
      SharedPreferences.setMockInitialValues({});

      final first = AppState();
      await first.boot();
      expect(first.baseUrl, 'https://waqtak.wasmer.app');

      final saved = await first.setBaseUrl('  http://192.168.1.10:8000/  ');
      expect(saved, isTrue);
      expect(first.baseUrl, 'http://192.168.1.10:8000');

      // A fresh instance is what the next app launch gets.
      final second = AppState();
      await second.boot();
      expect(second.baseUrl, 'http://192.168.1.10:8000');
    });

    test('an unusable address is refused and nothing is saved', () async {
      SharedPreferences.setMockInitialValues({});
      final state = AppState();
      await state.boot();

      for (final bad in ['', '   ', 'waqtak.wasmer.app', 'ftp://host', 'http://', 'https://host?x=1']) {
        expect(await state.setBaseUrl(bad), isFalse, reason: bad);
      }

      expect(state.baseUrl, 'https://waqtak.wasmer.app');
      final prefs = await SharedPreferences.getInstance();
      expect(prefs.getString('base_url'), isNull);
    });

    test('trailing slashes and surrounding spaces are tolerated', () {
      expect(AppState.normalizeBaseUrl('https://waqtak.wasmer.app//'), 'https://waqtak.wasmer.app');
      expect(AppState.normalizeBaseUrl(' https://example.com/app/ '), 'https://example.com/app');
      expect(AppState.normalizeBaseUrl('http://10.0.2.2:8000'), 'http://10.0.2.2:8000');
      expect(AppState.normalizeBaseUrl('example.com'), isNull);
    });
  });

  testWidgets('the login screen no longer asks for a server', (tester) async {
    // No boot() here: inside the widget-test zone the plugin channels never answer.
    final state = AppState();

    await tester.pumpWidget(
      AppScope(
        state: state,
        child: MaterialApp(
          theme: AppTheme.build('PlexArabic'),
          home: const LoginScreen(),
        ),
      ),
    );
    await tester.pump();

    expect(find.text('عنوان السيرفر'), findsNothing);
    expect(find.text('https://waqtak.wasmer.app'), findsNothing);
    // Email and password are still there, so the form is usable.
    expect(find.byType(TextField), findsNWidgets(2));
  });

  testWidgets('settings shows the server as an editable field', (tester) async {
    final state = AppState();

    await tester.pumpWidget(
      AppScope(
        state: state,
        child: MaterialApp(
          theme: AppTheme.build('PlexArabic'),
          home: const Scaffold(body: SettingsScreen()),
        ),
      ),
    );
    await tester.pump();

    // The address is in a text field now, pre-filled with the current value.
    final field = find.byType(TextField);
    expect(field, findsOneWidget);
    expect((tester.widget<TextField>(field)).controller?.text, 'https://waqtak.wasmer.app');
    // And it can be saved from here.
    expect(find.text('احفظ'), findsOneWidget);
  });
}
