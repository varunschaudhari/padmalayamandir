import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';

/// Donations for a date range: total, count, totals by purpose and the list.
class DonationsTab extends StatefulWidget {
  const DonationsTab({super.key});

  @override
  State<DonationsTab> createState() => _DonationsTabState();
}

class _DonationsTabState extends State<DonationsTab> with AutomaticKeepAliveClientMixin {
  late DateTimeRange _range = _thisMonth();
  late Future<DonationReport> _future = _load();

  @override
  bool get wantKeepAlive => true;

  static DateTimeRange _thisMonth() {
    final today = istToday();
    return DateTimeRange(start: DateTime(today.year, today.month, 1), end: today);
  }

  static DateTimeRange _lastMonth() {
    final today = istToday();
    final start = DateTime(today.year, today.month - 1, 1);
    return DateTimeRange(start: start, end: DateTime(today.year, today.month, 0));
  }

  Future<DonationReport> _load() => AppScope.read(context).api.donations(ymd(_range.start), ymd(_range.end));

  void _show(DateTimeRange range) => setState(() {
        _range = range;
        _future = _load();
      });

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final thisMonth = _thisMonth();
    final lastMonth = _lastMonth();
    return RefreshIndicator(
      onRefresh: () async {
        _show(_range);
        try {
          await _future;
        } on Exception {
          // shown below
        }
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              ChoiceChip(label: Text(t.thisMonth), selected: _range == thisMonth, onSelected: (_) => _show(thisMonth)),
              ChoiceChip(label: Text(t.lastMonth), selected: _range == lastMonth, onSelected: (_) => _show(lastMonth)),
              ActionChip(
                avatar: const Icon(Icons.date_range, size: 18),
                label: Text(t.chooseRange),
                onPressed: () async {
                  final picked = await showDateRangePicker(
                    context: context,
                    locale: Locale(lang),
                    firstDate: DateTime(2024),
                    lastDate: istToday(),
                    initialDateRange: _range,
                  );
                  if (picked != null) _show(picked);
                },
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text('${shortDate(lang, _range.start)} – ${shortDate(lang, _range.end)}', style: const TextStyle(color: muted)),
          const SizedBox(height: 12),
          Loader<DonationReport>(
            future: _future,
            onRetry: () => _show(_range),
            builder: (context, r) {
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Expanded(child: _Stat(label: t.totalReceived, value: money(r.total))),
                      const SizedBox(width: 10),
                      Expanded(child: _Stat(label: t.donationsLabel, value: '${r.count}')),
                    ],
                  ),
                  if (r.byPurpose.isNotEmpty) ...[
                    const SizedBox(height: 16),
                    Text(t.byPurpose, style: Theme.of(context).textTheme.titleLarge),
                    const SizedBox(height: 8),
                    Card(
                      child: Column(
                        children: [
                          for (final e in r.byPurpose)
                            ListTile(
                              dense: true,
                              title: Text(e.key, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                              trailing: Text(money(e.value), style: const TextStyle(fontWeight: FontWeight.w700)),
                            ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  if (r.donations.isEmpty)
                    Padding(padding: const EdgeInsets.all(24), child: Text(t.noDonations, textAlign: TextAlign.center, style: const TextStyle(color: muted)))
                  else
                    for (final d in r.donations) ...[
                      Card(
                        child: ListTile(
                          title: Text(d.donor, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                          subtitle: Text(
                            [d.purpose, if (d.onBehalf.isNotEmpty) d.onBehalf, d.date, t.receiptNo(d.receipt)].join('\n'),
                            style: const TextStyle(height: 1.4),
                          ),
                          isThreeLine: true,
                          trailing: Text(money(d.amount), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: saffronText)),
                        ),
                      ),
                      const SizedBox(height: 8),
                    ],
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}

class _Stat extends StatelessWidget {
  const _Stat({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(value, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w700, color: maroon)),
            Text(label, style: const TextStyle(color: muted)),
          ],
        ),
      ),
    );
  }
}
