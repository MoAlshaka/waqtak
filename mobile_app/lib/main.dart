import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'screens.dart';
import 'store.dart';
import 'strings.dart';
import 'theme.dart';

void main() {
  runApp(const WaqtakApp());
}

/// Hands the single AppState down the tree without a third-party state package.
class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  static AppState of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<AppScope>();
    assert(scope != null, 'AppScope is missing from the widget tree');
    return scope!.notifier!;
  }
}

class WaqtakApp extends StatefulWidget {
  const WaqtakApp({super.key});

  @override
  State<WaqtakApp> createState() => _WaqtakAppState();
}

class _WaqtakAppState extends State<WaqtakApp> {
  final AppState _state = AppState();

  @override
  void initState() {
    super.initState();
    _state.boot();
  }

  @override
  void dispose() {
    _state.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AppScope(
      state: _state,
      child: AnimatedBuilder(
        animation: _state,
        builder: (context, _) {
          final locale = _state.locale;

          return MaterialApp(
            title: 'Waqtak',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.build('PlexArabic'),
            locale: Locale(locale),
            supportedLocales: const [Locale('ar'), Locale('en')],
            localizationsDelegates: const [
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            builder: (context, child) => Directionality(
              textDirection: locale == 'ar' ? TextDirection.rtl : TextDirection.ltr,
              child: child ?? const SizedBox.shrink(),
            ),
            home: _state.booting
                ? const _BootScreen()
                : (_state.signedIn ? const HomeShell() : const LoginScreen()),
          );
        },
      ),
    );
  }
}

class _BootScreen extends StatelessWidget {
  const _BootScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      backgroundColor: Tokens.ink950,
      body: Center(
        child: SizedBox(
          width: 26,
          height: 26,
          child: CircularProgressIndicator(strokeWidth: 2.4, color: Tokens.primary),
        ),
      ),
    );
  }
}

/// Convenience for the screens: strings come from the signed-in user's language,
/// which is the same value that drives the MaterialApp locale.
class AppStrings {
  static S of(BuildContext context) => S(AppScope.of(context).locale);
}
