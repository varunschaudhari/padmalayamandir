import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';
import 'web_page_screen.dart';

/// Today's darshan hours and the daily aartis, with the next one highlighted.
class DarshanScreen extends StatefulWidget {
  const DarshanScreen({super.key});

  @override
  State<DarshanScreen> createState() => _DarshanScreenState();
}

class _DarshanScreenState extends State<DarshanScreen> {
  late Future<AppData> _future = DataCache.instance.app(AppScope.read(context).api);

  void _reload() => setState(() => _future = DataCache.instance.app(AppScope.read(context).api, refresh: true));

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.quickDarshan)),
      body: Loader<AppData>(
        future: _future,
        onRetry: _reload,
        builder: (context, data) {
          final timings = data.timings;
          final now = istMinutes();
          final state = timings.stateAt(now);
          final next = timings.nextAarti(now);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                kicker: t.templeHours,
                leading: StatusDot(open: state == 'open'),
                title: '${clock(timings.open)} – ${clock(timings.close)}',
                lines: [
                  Text(
                    switch (state) {
                      'open' => t.stateOpen,
                      'before' => t.stateBefore(clock(timings.open)),
                      _ => t.stateAfter,
                    },
                    style: TextStyle(color: state == 'open' ? openGreen : muted, fontWeight: FontWeight.w600),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Kicker(t.dailyAartis),
              const SizedBox(height: 8),
              Card(
                child: Column(
                  children: [
                    for (final (i, a) in timings.aartis.indexed) ...[
                      if (i > 0) const Divider(height: 1),
                      ListTile(
                        leading: Icon(
                          a == next ? Icons.notifications_active : Icons.wb_twilight,
                          color: a == next ? saffron : gold,
                        ),
                        title: Text(a.name, style: TextStyle(fontWeight: a == next ? FontWeight.w700 : FontWeight.w500, color: maroon)),
                        subtitle: a == next ? Text(t.nextAarti, style: const TextStyle(color: saffronText)) : null,
                        trailing: Text(clock(a.time), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
                      ),
                    ],
                  ],
                ),
              ),
              if (timings.note.isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(timings.note, style: const TextStyle(color: saffronText, fontWeight: FontWeight.w600)),
              ],
              const SizedBox(height: 8),
              Text(t.timesIst, style: const TextStyle(color: muted, fontSize: 13)),
              const SizedBox(height: 20),
              OutlinedButton.icon(
                icon: const Icon(Icons.menu_book),
                label: Text(t.fullDarshanPage),
                onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(
                  builder: (_) => WebPageScreen(title: t.quickDarshan, url: data.pages['darshan'] ?? ''),
                )),
              ),
            ],
          );
        },
      ),
    );
  }
}
