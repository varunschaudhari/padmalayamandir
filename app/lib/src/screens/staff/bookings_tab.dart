import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// The day's pooja list for the priests: the next 7 days at a glance, each
/// booking with names, gotra and occasion, and a tick when it is done.
class BookingsTab extends StatefulWidget {
  const BookingsTab({super.key});

  @override
  State<BookingsTab> createState() => _BookingsTabState();
}

class _BookingsTabState extends State<BookingsTab> with AutomaticKeepAliveClientMixin {
  String _date = ymd(istToday());
  late Future<BookingsDay> _future = _load();
  final Map<int, bool> _done = {};

  @override
  bool get wantKeepAlive => true;

  Future<BookingsDay> _load() => AppScope.read(context).api.bookings(_date);

  void _show(String date) => setState(() {
        _date = date;
        _done.clear();
        _future = _load();
      });

  Future<void> _toggle(Booking b, bool done) async {
    setState(() => _done[b.itemId] = done);
    try {
      final saved = await AppScope.read(context).api.setDone(b.itemId, done);
      if (mounted) setState(() => _done[b.itemId] = saved);
    } on Exception catch (e) {
      if (!mounted) return;
      setState(() => _done.remove(b.itemId));
      await handleStaffError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return RefreshIndicator(
      onRefresh: () async {
        _show(_date);
        try {
          await _future;
        } on Exception {
          // shown below
        }
      },
      child: Loader<BookingsDay>(
        future: _future,
        onRetry: () => _show(_date),
        builder: (context, day) {
          final groups = <String, int>{};
          for (final b in day.bookings) {
            groups[b.pooja] = (groups[b.pooja] ?? 0) + 1;
          }
          return ListView(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
            children: [
              SizedBox(
                height: 64,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    for (final (i, d) in day.days.indexed)
                      Padding(
                        padding: const EdgeInsets.only(right: 8),
                        child: ChoiceChip(
                          selected: d.date == day.date,
                          onSelected: (_) => _show(d.date),
                          label: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(i == 0 ? t.today : shortDate(lang, parseYmd(d.date)), style: const TextStyle(fontSize: 13)),
                              Text('${d.count}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                            ],
                          ),
                        ),
                      ),
                    IconButton(
                      tooltip: t.chooseDate,
                      icon: const Icon(Icons.event),
                      onPressed: () async {
                        final picked = await showDatePicker(
                          context: context,
                          locale: Locale(lang),
                          initialDate: parseYmd(_date),
                          firstDate: istToday().subtract(const Duration(days: 365)),
                          lastDate: istToday().add(const Duration(days: 366)),
                        );
                        if (picked != null) _show(ymd(picked));
                      },
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              Text(longDate(lang, parseYmd(day.date)), style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              if (groups.isNotEmpty)
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final e in groups.entries)
                      Chip(label: Text('${e.key} · ${e.value}', style: const TextStyle(fontWeight: FontWeight.w600))),
                  ],
                ),
              const SizedBox(height: 8),
              if (day.bookings.isEmpty)
                Padding(padding: const EdgeInsets.all(24), child: Text(t.noBookings, textAlign: TextAlign.center, style: const TextStyle(color: muted)))
              else
                for (final b in day.bookings) ...[
                  _BookingCard(booking: b, done: _done[b.itemId] ?? b.done, onDone: (v) => _toggle(b, v)),
                  const SizedBox(height: 8),
                ],
            ],
          );
        },
      ),
    );
  }
}

class _BookingCard extends StatelessWidget {
  const _BookingCard({required this.booking, required this.done, required this.onDone});

  final Booking booking;
  final bool done;
  final ValueChanged<bool> onDone;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final b = booking;
    return Card(
      color: done ? const Color(0xFFF1F6F2) : null,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 8, 12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(b.pooja, style: const TextStyle(color: saffronText, fontWeight: FontWeight.w700)),
                  Text(b.names, style: Theme.of(context).textTheme.titleMedium?.copyWith(decoration: done ? TextDecoration.lineThrough : null)),
                  if (b.gotra.isNotEmpty) Text('${t.lGotra}: ${b.gotra}', style: const TextStyle(color: muted)),
                  if (b.sankalp.isNotEmpty) Text('${t.lSankalp}: ${b.sankalp}', style: const TextStyle(color: muted)),
                  Text(b.mode == 'absentia' ? t.modeAbsentia : t.modeAttend,
                      style: TextStyle(color: b.mode == 'absentia' ? saffronText : openGreen, fontWeight: FontWeight.w600)),
                  const SizedBox(height: 4),
                  Wrap(
                    crossAxisAlignment: WrapCrossAlignment.center,
                    spacing: 6,
                    children: [
                      Text(t.bookedBy(b.devotee), style: const TextStyle(fontSize: 13, color: muted)),
                      Text(t.receiptNo(b.receipt), style: const TextStyle(fontSize: 13, color: muted)),
                      if (b.phone.isNotEmpty)
                        InkWell(
                          onTap: () => launchUrl(Uri(scheme: 'tel', path: b.phone.replaceAll(' ', ''))),
                          child: Padding(
                            padding: const EdgeInsets.symmetric(vertical: 4),
                            child: Row(mainAxisSize: MainAxisSize.min, children: [
                              const Icon(Icons.call, size: 16, color: saffronText),
                              const SizedBox(width: 4),
                              Text(b.phone, style: const TextStyle(fontSize: 13, color: saffronText, fontWeight: FontWeight.w600)),
                            ]),
                          ),
                        ),
                    ],
                  ),
                ],
              ),
            ),
            Column(
              children: [
                Checkbox(value: done, onChanged: (v) => onDone(v ?? false), activeColor: openGreen),
                Text(t.markDone, style: const TextStyle(fontSize: 12, color: muted)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
