import 'package:flutter/material.dart';

// The website's palette ("modern devotional").
const Color saffron = Color(0xFFC4501A);
const Color saffronText = Color(0xFFB4471A);
const Color maroon = Color(0xFF4A1E14);
const Color gold = Color(0xFFC9A24A);
const Color goldLight = Color(0xFFE9C77B);
const Color ivory = Color(0xFFFBF7F0);
const Color sand = Color(0xFFF4EBDC);
const Color paper = Color(0xFFFFFDF9);
const Color ink = Color(0xFF2B211C);
const Color muted = Color(0xFF6B5D52);
const Color line = Color(0xFFE8DCC8);
const Color night = Color(0xFF26130D);
const Color openGreen = Color(0xFF2F6B4F);

const String headingFont = 'Tiro';

ThemeData buildTheme() {
  final scheme = ColorScheme.fromSeed(
    seedColor: saffron,
    primary: saffron,
    onPrimary: Colors.white,
    secondary: gold,
    surface: ivory,
    onSurface: ink,
  );
  final base = ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    fontFamily: 'Mukta',
    scaffoldBackgroundColor: ivory,
  );
  final text = base.textTheme.apply(bodyColor: ink, displayColor: maroon);

  TextStyle? heading(TextStyle? s) => s?.copyWith(fontFamily: headingFont, color: maroon, fontWeight: FontWeight.w400);

  return base.copyWith(
    textTheme: text.copyWith(
      displaySmall: heading(text.displaySmall),
      headlineLarge: heading(text.headlineLarge),
      headlineMedium: heading(text.headlineMedium),
      headlineSmall: heading(text.headlineSmall),
      titleLarge: heading(text.titleLarge),
      titleMedium: text.titleMedium?.copyWith(fontWeight: FontWeight.w600, color: maroon),
      bodyLarge: text.bodyLarge?.copyWith(height: 1.45),
      bodyMedium: text.bodyMedium?.copyWith(height: 1.45),
    ),
    appBarTheme: AppBarTheme(
      backgroundColor: ivory,
      foregroundColor: maroon,
      elevation: 0,
      scrolledUnderElevation: 1,
      titleTextStyle: TextStyle(fontFamily: headingFont, fontSize: 22, color: maroon),
    ),
    cardTheme: CardThemeData(
      color: paper,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(color: line),
      ),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: paper,
      indicatorColor: saffron.withValues(alpha: 0.14),
      labelTextStyle: WidgetStatePropertyAll(const TextStyle(fontFamily: 'Mukta', fontSize: 13, fontWeight: FontWeight.w600, color: maroon)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: saffron,
        foregroundColor: Colors.white,
        minimumSize: const Size(64, 52),
        textStyle: const TextStyle(fontFamily: 'Mukta', fontSize: 17, fontWeight: FontWeight.w700),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: saffronText,
        minimumSize: const Size(64, 48),
        side: const BorderSide(color: saffron),
        textStyle: const TextStyle(fontFamily: 'Mukta', fontSize: 16, fontWeight: FontWeight.w600),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: paper,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: line)),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: line)),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: saffron, width: 2)),
    ),
    chipTheme: base.chipTheme.copyWith(
      backgroundColor: paper,
      selectedColor: saffron.withValues(alpha: 0.16),
      side: const BorderSide(color: line),
      labelStyle: const TextStyle(fontFamily: 'Mukta', fontSize: 15, color: ink),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(999)),
    ),
    dividerTheme: const DividerThemeData(color: line, space: 1),
  );
}
