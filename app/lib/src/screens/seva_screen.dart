import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';
import 'donate_screen.dart';
import 'pooja_screen.dart';
import 'prasad_screen.dart';
import 'receipt_screen.dart';
import 'volunteer_screen.dart';

/// Seva tab: donate, prasad, volunteering, the list of poojas, and the devotee's receipts.
class SevaScreen extends StatefulWidget {
  const SevaScreen({super.key});

  @override
  State<SevaScreen> createState() => _SevaScreenState();
}

class _SevaScreenState extends State<SevaScreen> {
  Future<(AppData, List<Pooja>)>? _future;
  String? _lang;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    if (_lang != state.lang) {
      _lang = state.lang;
      _future = _load(false);
    }
  }

  Future<(AppData, List<Pooja>)> _load(bool refresh) async {
    final api = AppScope.read(context).api;
    final results = await Future.wait([
      DataCache.instance.app(api, refresh: refresh),
      DataCache.instance.poojas(api, refresh: refresh),
    ]);
    return (results[0] as AppData, results[1] as List<Pooja>);
  }

  void _reload() => setState(() => _future = _load(true));

  void _push(Widget screen) => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text(t.sevaTitle),
        actions: [
          IconButton(
            tooltip: t.myReceipts,
            icon: const Icon(Icons.receipt_long),
            onPressed: () => _push(const ReceiptsScreen()),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: () async {
          _reload();
          try {
            await _future;
          } on Exception {
            // shown in the page
          }
        },
        child: Loader<(AppData, List<Pooja>)>(
          future: _future!,
          onRetry: _reload,
          builder: (context, data) {
            final (app, poojas) = data;
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
              children: [
                if (!app.paymentsOn) ...[
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(color: sand, borderRadius: BorderRadius.circular(14), border: Border.all(color: line)),
                    child: Text(t.paymentsOff, style: const TextStyle(color: maroon)),
                  ),
                  const SizedBox(height: 14),
                ],
                _SevaTile(
                  icon: Icons.volunteer_activism,
                  title: t.donateTitle,
                  text: t.donateIntro,
                  onTap: () => _push(const DonateScreen()),
                ),
                const SizedBox(height: 10),
                _SevaTile(
                  icon: Icons.rice_bowl_outlined,
                  title: t.prasadTitle,
                  text: t.sevaPrasadIntro,
                  onTap: () => _push(const PrasadScreen()),
                ),
                const SizedBox(height: 10),
                _SevaTile(
                  icon: Icons.groups_2_outlined,
                  title: t.volunteerTitle,
                  text: t.sevaVolunteerIntro,
                  onTap: () => _push(const VolunteerScreen()),
                ),
                const SizedBox(height: 24),
                Text(t.poojasTitle, style: Theme.of(context).textTheme.headlineSmall),
                const SizedBox(height: 4),
                Text(t.poojasIntro, style: const TextStyle(color: muted)),
                const SizedBox(height: 12),
                for (final p in poojas) ...[
                  _PoojaCard(pooja: p, onTap: () => _push(PoojaScreen(pooja: p))),
                  const SizedBox(height: 10),
                ],
              ],
            );
          },
        ),
      ),
    );
  }
}

class _SevaTile extends StatelessWidget {
  const _SevaTile({required this.icon, required this.title, required this.text, required this.onTap});

  final IconData icon;
  final String title;
  final String text;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Row(
            children: [
              CircleAvatar(
                radius: 26,
                backgroundColor: saffron.withValues(alpha: 0.12),
                child: Icon(icon, color: saffronText, size: 26),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: Theme.of(context).textTheme.titleLarge),
                    const SizedBox(height: 4),
                    Text(text, style: const TextStyle(color: muted)),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: muted),
            ],
          ),
        ),
      ),
    );
  }
}

class _PoojaCard extends StatelessWidget {
  const _PoojaCard({required this.pooja, required this.onTap});

  final Pooja pooja;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(18, 16, 18, 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(child: Text(pooja.name, style: Theme.of(context).textTheme.titleLarge)),
                  const SizedBox(width: 12),
                  Text(money(pooja.price), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: saffronText)),
                ],
              ),
              if (pooja.sankashtiOnly)
                Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                    decoration: BoxDecoration(color: sand, borderRadius: BorderRadius.circular(999)),
                    child: Text(t.sankashtiOnly, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: maroon)),
                  ),
                ),
              if (pooja.description.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text(pooja.description, style: const TextStyle(color: muted)),
              ],
              const SizedBox(height: 10),
              Align(
                alignment: Alignment.centerRight,
                child: Text('${t.bookThisPooja} →', style: const TextStyle(color: saffronText, fontWeight: FontWeight.w700)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
