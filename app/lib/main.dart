import 'package:flutter/material.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

import 'l10n/app_localizations.dart';
import 'src/app_state.dart';
import 'src/reminders.dart';
import 'src/screens/language_screen.dart';
import 'src/screens/shell.dart';
import 'src/theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('mr');
  await initializeDateFormatting('en');
  // Dates in Marathi with the digits used on the website and in the panchang apps (26, not २६).
  DateFormat.useNativeDigitsByDefaultFor('mr', false);
  final state = await AppState.load();
  await Reminders.init();
  runApp(PadmalayaApp(state: state));
}

class PadmalayaApp extends StatelessWidget {
  const PadmalayaApp({super.key, required this.state});

  final AppState state;

  @override
  Widget build(BuildContext context) {
    return AppScope(
      state: state,
      child: ListenableBuilder(
        listenable: state,
        builder: (context, _) => MaterialApp(
          title: 'Padmalaya',
          debugShowCheckedModeBanner: false,
          theme: buildTheme(),
          locale: Locale(state.lang),
          supportedLocales: L.supportedLocales,
          localizationsDelegates: L.localizationsDelegates,
          home: state.languageChosen ? const Shell() : const LanguageScreen(),
        ),
      ),
    );
  }
}
