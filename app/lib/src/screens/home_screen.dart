import 'dart:async';

import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../mantra.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';
import 'darshan_screen.dart';
import 'donate_screen.dart';
import 'live_screen.dart';
import 'prasad_screen.dart';
import 'volunteer_screen.dart';
import 'web_page_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, required this.onOpenTab});

  final ValueChanged<int> onOpenTab;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  Future<AppData>? _future;
  String? _lang;
  Timer? _tick;

  @override
  void initState() {
    super.initState();
    // Open/closed and the next aarti change with the clock.
    _tick = Timer.periodic(const Duration(minutes: 1), (_) {
      if (mounted) setState(() {});
    });
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    if (_lang != state.lang) {
      _lang = state.lang;
      _future = DataCache.instance.app(state.api);
    }
  }

  @override
  void dispose() {
    _tick?.cancel();
    super.dispose();
  }

  void _reload() {
    setState(() => _future = DataCache.instance.app(AppScope.read(context).api, refresh: true));
  }

  Future<void> _refresh() async {
    _reload();
    try {
      await _future;
    } on Exception {
      // The error is shown in the page.
    }
  }

  void _push(Widget screen) => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: CustomScrollView(
          slivers: [
            const _Hero(),
            SliverToBoxAdapter(
              child: Loader<AppData>(
                future: _future!,
                onRetry: _reload,
                builder: (context, data) => _content(context, data),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _content(BuildContext context, AppData data) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final now = istMinutes();
    final timings = data.timings;
    final state = timings.stateAt(now);
    final next = timings.nextAarti(now);
    final sankashti = data.nextSankashti;
    final angarki = data.nextAngarki;

    final stateText = switch (state) {
      'open' => t.stateOpen,
      'before' => t.stateBefore(clock(timings.open)),
      _ => t.stateAfter,
    };

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          if (data.demo) ...[const DemoNote(), const SizedBox(height: 16)],
          InfoCard(
            kicker: t.darshanToday,
            leading: StatusDot(open: state == 'open'),
            title: stateText,
            lines: [Text('${clock(timings.open)} – ${clock(timings.close)}', style: const TextStyle(color: muted))],
            onTap: () => _push(const DarshanScreen()),
          ),
          const SizedBox(height: 12),
          InfoCard(
            kicker: t.nextAarti,
            title: next?.name ?? t.aartisOver,
            lines: [
              if (next != null) Text(clock(next.time), style: const TextStyle(color: muted, fontSize: 16)),
            ],
            onTap: () => _push(const DarshanScreen()),
          ),
          if (sankashti != null) ...[
            const SizedBox(height: 12),
            InfoCard(
              kicker: t.nextSankashti,
              title: longDate(lang, sankashti.day),
              lines: [
                Text(
                  [
                    t.inDays(daysUntil(sankashti.day)),
                    if (sankashti.moonrise.isNotEmpty) t.moonriseAt(clock(sankashti.moonrise)),
                  ].join(' · '),
                  style: const TextStyle(color: muted),
                ),
                if (angarki != null && angarki.date != sankashti.date)
                  Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(t.nextAngarkiOn(shortDate(lang, angarki.day)),
                        style: const TextStyle(color: saffronText, fontWeight: FontWeight.w600)),
                  ),
              ],
              onTap: () => widget.onOpenTab(2),
            ),
          ],
          const SizedBox(height: 20),
          GridView.count(
            crossAxisCount: 3,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            mainAxisSpacing: 10,
            crossAxisSpacing: 10,
            childAspectRatio: 0.95,
            children: [
              _Action(icon: Icons.volunteer_activism, label: t.quickDonate, onTap: () => _push(const DonateScreen())),
              _Action(icon: Icons.local_florist, label: t.quickPooja, onTap: () => widget.onOpenTab(1)),
              _Action(icon: Icons.rice_bowl_outlined, label: t.quickPrasad, onTap: () => _push(const PrasadScreen())),
              _Action(icon: Icons.live_tv, label: t.quickLive, onTap: () => _push(const LiveScreen())),
              _Action(icon: Icons.schedule, label: t.quickDarshan, onTap: () => _push(const DarshanScreen())),
              _Action(icon: Icons.event_note, label: t.quickCalendar, onTap: () => widget.onOpenTab(2)),
              _Action(
                icon: Icons.auto_stories,
                label: t.quickHistory,
                onTap: () => _push(WebPageScreen(title: t.quickHistory, url: data.pages['history'] ?? '')),
              ),
              _Action(
                icon: Icons.directions,
                label: t.quickVisit,
                onTap: () => _push(WebPageScreen(title: t.quickVisit, url: data.pages['visit'] ?? '')),
              ),
              _Action(icon: Icons.groups_2_outlined, label: t.quickVolunteer, onTap: () => _push(const VolunteerScreen())),
            ],
          ),
          const SizedBox(height: 28),
          Text(t.jai, textAlign: TextAlign.center, style: const TextStyle(fontFamily: headingFont, fontSize: 20, color: saffronText)),
        ],
      ),
    );
  }
}

class _Hero extends StatelessWidget {
  const _Hero();

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return SliverAppBar(
      expandedHeight: 320,
      backgroundColor: night,
      foregroundColor: Colors.white,
      actions: const [MantraButton(), SizedBox(width: 8)],
      flexibleSpace: FlexibleSpaceBar(
        background: Stack(
          fit: StackFit.expand,
          children: [
            Image.asset('assets/images/shikhara.jpg', fit: BoxFit.cover, alignment: const Alignment(0, -0.4)),
            DecoratedBox(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [night.withValues(alpha: 0.15), night.withValues(alpha: 0.85)],
                ),
              ),
            ),
            Positioned(
              left: 20,
              right: 20,
              bottom: 22,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Image.asset('assets/images/logo.png', width: 64, height: 64),
                  const SizedBox(height: 10),
                  Text(t.jai, style: const TextStyle(fontFamily: headingFont, color: goldLight, fontSize: 16)),
                  Text(t.appName, style: const TextStyle(fontFamily: headingFont, color: Colors.white, fontSize: 34, height: 1.2)),
                  Text(t.appTagline, style: const TextStyle(color: Color(0xFFEFE2CF), fontSize: 15)),
                ],
              ),
            ),
            Positioned(
              right: 8,
              bottom: 4,
              child: Text(t.photoCredit, style: const TextStyle(color: Color(0xB3FFFFFF), fontSize: 10)),
            ),
          ],
        ),
      ),
    );
  }
}

class _Action extends StatelessWidget {
  const _Action({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              CircleAvatar(
                radius: 24,
                backgroundColor: saffron.withValues(alpha: 0.12),
                child: Icon(icon, color: saffronText),
              ),
              const SizedBox(height: 8),
              Text(
                label,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w600, color: maroon, height: 1.2),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// ॐ button: plays or pauses the mantra.
class MantraButton extends StatelessWidget {
  const MantraButton({super.key});

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return ListenableBuilder(
      listenable: Mantra.instance,
      builder: (context, _) {
        final playing = Mantra.instance.playing;
        return Tooltip(
          message: playing ? t.mantraPause : t.mantraPlay,
          child: Material(
            color: playing ? saffron : night.withValues(alpha: 0.55),
            shape: const CircleBorder(side: BorderSide(color: gold, width: 1.5)),
            child: InkWell(
              customBorder: const CircleBorder(),
              onTap: Mantra.instance.toggle,
              child: SizedBox(
                width: 44,
                height: 44,
                child: Center(
                  child: Text(
                    'ॐ',
                    semanticsLabel: playing ? t.mantraPause : t.mantraPlay,
                    style: const TextStyle(fontFamily: headingFont, fontSize: 24, color: goldLight, height: 1.1),
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}
