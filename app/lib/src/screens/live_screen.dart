import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

/// Live darshan: opens the temple's YouTube stream, or says it is coming.
class LiveScreen extends StatefulWidget {
  const LiveScreen({super.key});

  @override
  State<LiveScreen> createState() => _LiveScreenState();
}

class _LiveScreenState extends State<LiveScreen> {
  late Future<AppData> _future = DataCache.instance.app(AppScope.read(context).api);

  void _reload() => setState(() => _future = DataCache.instance.app(AppScope.read(context).api, refresh: true));

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return Scaffold(
      appBar: AppBar(title: Text(t.liveTitle)),
      body: Loader<AppData>(
        future: _future,
        onRetry: _reload,
        builder: (context, data) {
          final live = data.liveWatchUrl.isNotEmpty;
          final next = data.nextSankashti;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(22),
                  gradient: const LinearGradient(colors: [Color(0xFF5A2416), night], begin: Alignment.topLeft, end: Alignment.bottomRight),
                ),
                child: Column(
                  children: [
                    Icon(live ? Icons.live_tv : Icons.videocam_outlined, color: goldLight, size: 56),
                    const SizedBox(height: 12),
                    Text(
                      live ? t.liveTitle : t.liveSoon,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontFamily: headingFont, fontSize: 26, color: Colors.white),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      live ? t.liveIntro : t.liveSoonBody,
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Color(0xFFEFE2CF), fontSize: 15, height: 1.45),
                    ),
                    if (live) ...[
                      const SizedBox(height: 20),
                      FilledButton.icon(
                        icon: const Icon(Icons.play_arrow),
                        label: Text(t.liveWatch),
                        onPressed: () => launchUrl(Uri.parse(data.liveWatchUrl), mode: LaunchMode.externalApplication),
                      ),
                    ],
                  ],
                ),
              ),
              if (next != null) ...[
                const SizedBox(height: 16),
                InfoCard(
                  kicker: t.nextSankashti,
                  title: longDate(lang, next.day),
                  lines: [
                    if (next.moonrise.isNotEmpty) Text(t.moonriseAt(clock(next.moonrise)), style: const TextStyle(color: muted)),
                  ],
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}
