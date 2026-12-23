import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../mantra.dart';
import '../models.dart';
import '../reminders.dart';
import '../theme.dart';
import 'darshan_screen.dart';
import 'live_screen.dart';
import 'receipt_screen.dart';
import 'shell.dart';
import 'staff/staff_home_screen.dart';
import 'staff/staff_login_screen.dart';
import 'web_page_screen.dart';

/// The version shown under About, set by CI as "1.0.0 (42)" from pubspec and the run number.
const String appVersion = String.fromEnvironment('APP_VERSION', defaultValue: 'dev');

/// More: the website's pages, receipts, settings, the temple office and credits.
class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final state = AppScope.of(context);

    void push(Widget screen) => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

    Future<void> openPage(String key, String title) async {
      try {
        final AppData app = await DataCache.instance.app(state.api);
        final url = app.pages[key] ?? '';
        if (context.mounted && url.isNotEmpty) push(WebPageScreen(title: title, url: url));
      } on Exception {
        if (context.mounted) push(WebPageScreen(title: title, url: ''));
      }
    }

    Widget tile(IconData icon, String title, VoidCallback onTap, {String? subtitle}) => ListTile(
          leading: Icon(icon, color: saffronText),
          title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
          subtitle: subtitle == null ? null : Text(subtitle),
          trailing: const Icon(Icons.chevron_right, color: muted),
          onTap: onTap,
        );

    return Scaffold(
      appBar: AppBar(title: Text(t.moreTitle)),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
        children: [
          Card(
            child: Column(
              children: [
                tile(Icons.schedule, t.quickDarshan, () => push(const DarshanScreen())),
                const Divider(height: 1),
                tile(Icons.live_tv, t.quickLive, () => push(const LiveScreen())),
                const Divider(height: 1),
                tile(Icons.auto_stories, t.quickHistory, () => openPage('history', t.quickHistory)),
                const Divider(height: 1),
                tile(Icons.directions, t.quickVisit, () => openPage('visit', t.quickVisit)),
                const Divider(height: 1),
                tile(Icons.photo_library, t.quickGallery, () => openPage('gallery', t.quickGallery)),
                const Divider(height: 1),
                tile(Icons.campaign, t.quickNews, () => openPage('news', t.quickNews)),
                const Divider(height: 1),
                tile(Icons.receipt_long, t.myReceipts, () => push(const ReceiptsScreen())),
                const Divider(height: 1),
                tile(Icons.privacy_tip_outlined, t.privacyPolicy, () => openPage('privacy', t.privacyPolicy)),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Padding(padding: const EdgeInsets.only(left: 4, bottom: 8), child: Text(t.settings, style: Theme.of(context).textTheme.titleLarge)),
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.translate, color: saffronText),
                  title: Text(t.language, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                  trailing: SegmentedButton<String>(
                    showSelectedIcon: false,
                    segments: const [
                      ButtonSegment(value: 'mr', label: Text('मराठी')),
                      ButtonSegment(value: 'en', label: Text('English')),
                    ],
                    selected: {state.lang},
                    onSelectionChanged: (s) async {
                      await state.setLang(s.first);
                      if (state.reminders && context.mounted) await refreshReminders(context);
                    },
                  ),
                ),
                const Divider(height: 1),
                SwitchListTile(
                  secondary: const Icon(Icons.music_note, color: saffronText),
                  title: Text(t.mantraOnOpen, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                  value: state.mantraAutoplay,
                  onChanged: (v) {
                    state.setMantraAutoplay(v);
                    if (!v) Mantra.instance.stop();
                  },
                ),
                const Divider(height: 1),
                SwitchListTile(
                  secondary: const Icon(Icons.notifications, color: saffronText),
                  title: Text(t.reminders, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                  subtitle: Text(state.reminders ? t.remindersOn : t.remindersOff),
                  value: state.reminders,
                  onChanged: (v) async {
                    if (v) {
                      final allowed = await Reminders.requestPermission();
                      if (!allowed) return;
                      await state.setReminders(true);
                      if (context.mounted) await refreshReminders(context);
                    } else {
                      await state.setReminders(false);
                      await Reminders.cancelAll();
                    }
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Card(
            child: ListTile(
              leading: const Icon(Icons.admin_panel_settings, color: saffronText),
              title: Text(t.templeOffice, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
              subtitle: Text(state.staff == null ? t.templeOfficeHint : t.signedInAs(state.staff!.name)),
              trailing: const Icon(Icons.chevron_right, color: muted),
              onTap: () => push(state.staff == null ? const StaffLoginScreen() : const StaffHomeScreen()),
            ),
          ),
          const SizedBox(height: 20),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Image.asset('assets/images/logo.png', width: 48, height: 48),
                      const SizedBox(width: 12),
                      Expanded(child: Text(t.appName, style: Theme.of(context).textTheme.titleLarge)),
                    ],
                  ),
                  const SizedBox(height: 10),
                  FutureBuilder<AppData>(
                    future: DataCache.instance.app(state.api),
                    builder: (context, snap) => snap.data?.demo == true
                        ? Padding(
                            padding: const EdgeInsets.only(bottom: 10),
                            child: Text(t.demoNote, style: const TextStyle(color: muted)),
                          )
                        : const SizedBox.shrink(),
                  ),
                  Text(t.credits, style: const TextStyle(fontWeight: FontWeight.w700, color: maroon)),
                  const SizedBox(height: 4),
                  Text(t.creditsBody, style: const TextStyle(color: muted, fontSize: 13.5)),
                  const SizedBox(height: 8),
                  const Text('v$appVersion', style: TextStyle(color: muted, fontSize: 12)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
