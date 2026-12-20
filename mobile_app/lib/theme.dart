import 'package:flutter/material.dart';

/// Design tokens. The web side uses the same values in public/css/app.css, so
/// the two halves of the product read as one thing.
class Tokens {
  static const ink950 = Color(0xFF060A12);
  static const ink900 = Color(0xFF0A1020);
  static const ink850 = Color(0xFF0D1526);
  static const ink800 = Color(0xFF111B2F);
  static const ink750 = Color(0xFF16223A);
  static const line = Color(0x22169BB4); // rgba(148,163,184,0.13) on dark
  static const text = Color(0xFFE9EEF8);
  static const textMuted = Color(0xFF9AA8C0);
  static const textDim = Color(0xFF6D7B95);

  static const primary = Color(0xFF5B8CFF);
  static const primary2 = Color(0xFF7C5CFF);
  static const mint = Color(0xFF35D0A5);
  static const amber = Color(0xFFF5B544);
  static const rose = Color(0xFFF2708A);
  static const violet = Color(0xFFA78BFA);

  static const radiusSm = 11.0;
  static const radiusMd = 16.0;
  static const radiusLg = 22.0;
  static const radiusXl = 30.0;

  static const gap1 = 4.0;
  static const gap2 = 8.0;
  static const gap3 = 12.0;
  static const gap4 = 16.0;
  static const gap5 = 20.0;
  static const gap6 = 24.0;
  static const gap7 = 32.0;

  static const surfaceGradient = LinearGradient(
    begin: Alignment.topCenter,
    end: Alignment.bottomCenter,
    colors: [Color(0xF2111B2F), Color(0xF20A1020)],
  );
}

class AppTheme {
  static ThemeData build(String fontFamily) {
    final base = ThemeData(
      useMaterial3: true,
      brightness: Brightness.dark,
      fontFamily: fontFamily,
    );

    final scheme = const ColorScheme.dark(
      primary: Tokens.primary,
      onPrimary: Colors.white,
      secondary: Tokens.mint,
      onSecondary: Color(0xFF06251C),
      surface: Tokens.ink850,
      onSurface: Tokens.text,
      error: Tokens.rose,
      onError: Colors.white,
    );

    return base.copyWith(
      colorScheme: scheme,
      scaffoldBackgroundColor: Tokens.ink950,
      canvasColor: Tokens.ink900,
      splashFactory: InkSparkle.splashFactory,
      textTheme: base.textTheme
          .apply(bodyColor: Tokens.text, displayColor: Tokens.text, fontFamily: fontFamily)
          .copyWith(
            displaySmall: const TextStyle(
              fontSize: 34,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.6,
              color: Tokens.text,
            ),
            headlineSmall: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.w700,
              letterSpacing: -0.4,
              color: Tokens.text,
            ),
            titleLarge: const TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: Tokens.text,
            ),
            titleMedium: const TextStyle(
              fontSize: 15.5,
              fontWeight: FontWeight.w600,
              color: Tokens.text,
            ),
            bodyMedium: const TextStyle(fontSize: 14.5, color: Tokens.text, height: 1.6),
            bodySmall: const TextStyle(fontSize: 12.5, color: Tokens.textMuted, height: 1.55),
            labelSmall: const TextStyle(fontSize: 11.5, color: Tokens.textDim),
          ),
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.transparent,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(
          fontSize: 16,
          fontWeight: FontWeight.w600,
          color: Tokens.textMuted,
        ),
        iconTheme: IconThemeData(color: Tokens.textMuted),
      ),
      cardTheme: CardThemeData(
        color: Tokens.ink800.withValues(alpha: 0.86),
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(Tokens.radiusLg),
          side: const BorderSide(color: Tokens.line),
        ),
        margin: EdgeInsets.zero,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: Tokens.primary,
          foregroundColor: Colors.white,
          minimumSize: const Size(0, 50),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
          textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: Tokens.text,
          minimumSize: const Size(0, 46),
          side: const BorderSide(color: Color(0x33169BB4)),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Tokens.ink950.withValues(alpha: 0.55),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        hintStyle: const TextStyle(color: Tokens.textDim, fontSize: 14),
        labelStyle: const TextStyle(color: Tokens.textMuted, fontSize: 13.5),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(Tokens.radiusSm),
          borderSide: const BorderSide(color: Color(0x33169BB4)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(Tokens.radiusSm),
          borderSide: const BorderSide(color: Color(0x33169BB4)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(Tokens.radiusSm),
          borderSide: const BorderSide(color: Tokens.primary, width: 1.4),
        ),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: Tokens.ink900.withValues(alpha: 0.96),
        indicatorColor: Tokens.primary.withValues(alpha: 0.18),
        surfaceTintColor: Colors.transparent,
        height: 68,
        labelTextStyle: WidgetStateProperty.all(
          const TextStyle(fontSize: 11.5, color: Tokens.textMuted),
        ),
      ),
      dividerTheme: const DividerThemeData(color: Tokens.line, space: 1, thickness: 1),
      chipTheme: ChipThemeData(
        backgroundColor: Colors.white.withValues(alpha: 0.06),
        side: BorderSide.none,
        labelStyle: const TextStyle(fontSize: 11.5, color: Tokens.textMuted),
        shape: const StadiumBorder(),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: Tokens.ink900,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(Tokens.radiusXl)),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        backgroundColor: Tokens.ink750,
        contentTextStyle: const TextStyle(color: Tokens.text),
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(Tokens.radiusSm)),
      ),
    );
  }
}

/// The calm backdrop used behind every screen.
class AppBackdrop extends StatelessWidget {
  const AppBackdrop({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: Tokens.ink950,
        gradient: RadialGradient(
          center: Alignment(0.9, -1.0),
          radius: 1.4,
          colors: [Color(0x337C5CFF), Colors.transparent],
        ),
      ),
      child: child,
    );
  }
}
