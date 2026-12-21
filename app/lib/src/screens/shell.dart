import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../mantra.dart';
import '../reminders.dart';
import 'calendar_screen.dart';
import 'home_screen.dart';
import 'more_screen.dart';
import 'seva_screen.dart';

/// Bottom navigation: Home, Seva, Calendar, More. Starts the mantra when the
/// app opens and pauses it while the app is in the background.
class Shell extends StatefulWidget {
  const Shell({super.key});

  @override
  State<Shell> createState() => _ShellState();
}

class _ShellState extends State<Shell> with WidgetsBindingObserver {
  int _tab = 0;
  bool _started = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_started) return;
    _started = true;
    final state = AppScope.read(context);
    if (state.mantraAutoplay) Mantra.instance.play();
    if (state.reminders) refreshReminders(context);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState lifecycle) {
    if (lifecycle == AppLifecycleState.paused) {
      Mantra.instance.pauseForBackground();
    } else if (lifecycle == AppLifecycleState.resumed) {
      Mantra.instance.resumeFromBackground();
    }
  }

  void go(int tab) => setState(() => _tab = tab);

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Scaffold(
      body: IndexedStack(
        index: _tab,
        children: [
          HomeScreen(onOpenTab: go),
          const SevaScreen(),
          const CalendarScreen(),
          const MoreScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tab,
        onDestinationSelected: go,
        destinations: [
          NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home), label: t.navHome),
          NavigationDestination(icon: const Icon(Icons.volunteer_activism_outlined), selectedIcon: const Icon(Icons.volunteer_activism), label: t.navSeva),
          NavigationDestination(icon: const Icon(Icons.calendar_month_outlined), selectedIcon: const Icon(Icons.calendar_month), label: t.navCalendar),
          NavigationDestination(icon: const Icon(Icons.menu), label: t.navMore),
        ],
      ),
    );
  }
}

/// Re-schedules the Sankashti and festival reminders from the latest calendar.
Future<int> refreshReminders(BuildContext context) async {
  final state = AppScope.read(context);
  final t = L.of(context);
  try {
    final list = await DataCache.instance.festivals(state.api, refresh: true);
    return await Reminders.schedule(
      list,
      channelName: t.reminderChannel,
      morning: (f) => (
        title: t.reminderMorningTitle(f.title),
        body: f.isSankashti && f.moonrise.isNotEmpty ? t.reminderMorningBody(clock(f.moonrise)) : t.reminderFestivalBody,
      ),
      moonrise: (f) => (title: t.reminderMoonTitle, body: t.reminderMoonBody(f.title, clock(f.moonrise))),
    );
  } on Exception catch (e) {
    debugPrint('Reminders not scheduled: $e');
    return 0;
  }
}
