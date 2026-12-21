import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../reminders.dart';
import '../theme.dart';
import '../widgets.dart';
import 'shell.dart';

/// Upcoming Sankashti and festivals, grouped by month, with moonrise times
/// and an on-phone reminder switch.
class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key});

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  Future<(List<Festival>, AppData)>? _future;
  String? _lang;
  String _filter = '';

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    if (_lang != state.lang) {
      _lang = state.lang;
      _future = _load(false);
    }
  }

  Future<(List<Festival>, AppData)> _load(bool refresh) async {
    final api = AppScope.read(context).api;
    final festivals = DataCache.instance.festivals(api, refresh: refresh);
    final app = DataCache.instance.app(api, refresh: refresh);
    return (await festivals, await app);
  }

  void _reload() => setState(() => _future = _load(true));

  Future<void> _toggleReminders(bool on) async {
    final state = AppScope.read(context);
    final t = L.of(context);
    if (on) {
      final allowed = await Reminders.requestPermission();
      if (!mounted) return;
      if (!allowed) {
        showMessage(context, t.remindersDenied);
        return;
      }
      await state.setReminders(true);
      if (!mounted) return;
      await refreshReminders(context);
    } else {
      await state.setReminders(false);
      await Reminders.cancelAll();
    }
  }

  /// Subscribes Google Calendar to the temple's calendar feed.
  void _addToCalendar(String feed) {
    final webcal = feed.replaceFirst(RegExp(r'^https?://'), 'webcal://');
    final uri = Uri.parse('https://calendar.google.com/calendar/render?cid=${Uri.encodeComponent(webcal)}');
    launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final state = AppScope.of(context);
    final lang = state.lang;
    return Scaffold(
      appBar: AppBar(title: Text(t.calendarTitle)),
      body: RefreshIndicator(
        onRefresh: () async {
          _reload();
          try {
            await _future;
          } on Exception {
            // shown in the page
          }
        },
        child: Loader<(List<Festival>, AppData)>(
          future: _future!,
          onRetry: _reload,
          builder: (context, data) {
            final (all, app) = data;
            final list = _filter.isEmpty ? all : all.where((f) => f.kind == _filter).toList();
            final children = <Widget>[
              Card(
                child: SwitchListTile(
                  value: state.reminders,
                  onChanged: _toggleReminders,
                  secondary: Icon(state.reminders ? Icons.notifications_active : Icons.notifications_none, color: saffronText),
                  title: Text(t.remindMe, style: const TextStyle(fontWeight: FontWeight.w700, color: maroon)),
                  subtitle: Text(state.reminders ? t.remindersOn : t.remindersOff),
                ),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                children: [
                  for (final (value, label) in [('', t.filterAll), ('sankashti', t.filterSankashti), ('festival', t.filterFestivals)])
                    ChoiceChip(label: Text(label), selected: _filter == value, onSelected: (_) => setState(() => _filter = value)),
                ],
              ),
            ];

            String? month;
            for (final f in list) {
              final m = monthYear(lang, f.day);
              if (m != month) {
                month = m;
                children.add(Padding(
                  padding: const EdgeInsets.fromLTRB(4, 20, 4, 8),
                  child: Text(m, style: Theme.of(context).textTheme.titleLarge),
                ));
              }
              children.add(Padding(padding: const EdgeInsets.only(bottom: 10), child: _FestivalTile(festival: f, lang: lang)));
            }

            if (app.calendarFeed.isNotEmpty) {
              children.add(const SizedBox(height: 8));
              children.add(OutlinedButton.icon(
                icon: const Icon(Icons.event_available),
                label: Text(t.addToCalendar),
                onPressed: () => _addToCalendar(app.calendarFeed),
              ));
            }

            return ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 24), children: children);
          },
        ),
      ),
    );
  }
}

class _FestivalTile extends StatelessWidget {
  const _FestivalTile({required this.festival, required this.lang});

  final Festival festival;
  final String lang;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final f = festival;
    final days = daysUntil(f.day);
    final highlight = f.isAngarki;
    return Card(
      color: highlight ? const Color(0xFFFFF4EA) : null,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 64,
              padding: const EdgeInsets.symmetric(vertical: 8),
              decoration: BoxDecoration(
                color: highlight ? saffron : sand,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Column(
                children: [
                  Text('${f.day.day}', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w700, color: highlight ? Colors.white : maroon, height: 1.1)),
                  Text(monthShort(lang, f.day), style: TextStyle(fontSize: 13, color: highlight ? Colors.white : maroon)),
                  Text(shortDate(lang, f.day).split(',').first, style: TextStyle(fontSize: 12, color: highlight ? Colors.white70 : muted)),
                ],
              ),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (f.isAngarki)
                    Text(t.angarki, style: const TextStyle(color: saffronText, fontWeight: FontWeight.w700, fontSize: 13))
                  else
                    Text(f.isSankashti ? t.filterSankashti : t.filterFestivals,
                        style: const TextStyle(color: saffronText, fontWeight: FontWeight.w700, fontSize: 13)),
                  Text(f.title, style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 2),
                  Text(
                    [t.inDays(days), if (f.moonrise.isNotEmpty) t.moonriseAt(clock(f.moonrise))].join(' · '),
                    style: const TextStyle(color: muted),
                  ),
                  if (f.excerpt.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(f.excerpt, style: const TextStyle(color: muted, fontSize: 13.5)),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
