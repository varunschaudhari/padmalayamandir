import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// The prasad counter: what to prepare and hand over each day, and the
/// parcels waiting to be posted.
class PrasadTab extends StatefulWidget {
  const PrasadTab({super.key});

  @override
  State<PrasadTab> createState() => _PrasadTabState();
}

class _PrasadTabState extends State<PrasadTab> with AutomaticKeepAliveClientMixin {
  String _date = ymd(istToday());
  String _view = 'pickup';
  late Future<PrasadBoard> _future = _load();
  final Map<int, bool> _done = {};

  @override
  bool get wantKeepAlive => true;

  Future<PrasadBoard> _load() => AppScope.read(context).api.prasadBoard(_date);

  void _reload({String? date}) => setState(() {
        _date = date ?? _date;
        _done.clear();
        _future = _load();
      });

  Future<void> _handOver(PrasadOrder o, bool done) async {
    setState(() => _done[o.orderId] = done);
    try {
      final saved = await AppScope.read(context).api.setPrasadDone(o.orderId, done);
      if (mounted) setState(() => _done[o.orderId] = saved.done);
    } on Exception catch (e) {
      if (!mounted) return;
      setState(() => _done.remove(o.orderId));
      await handleStaffError(context, e);
    }
  }

  Future<void> _post(PrasadOrder o, {required bool done}) async {
    final t = L.of(context);
    var tracking = '';
    if (done) {
      final controller = TextEditingController();
      final ok = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text('${t.markPosted} · ${t.receiptNo(o.receipt)}'),
          content: TextField(
            controller: controller,
            autofocus: true,
            textCapitalization: TextCapitalization.characters,
            decoration: InputDecoration(labelText: t.trackingOptional),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(dialogContext).pop(false), child: Text(t.cancel)),
            FilledButton(onPressed: () => Navigator.of(dialogContext).pop(true), child: Text(t.markPosted)),
          ],
        ),
      );
      tracking = controller.text.trim();
      controller.dispose();
      if (ok != true || !mounted) return;
    }
    try {
      await AppScope.read(context).api.setPrasadDone(o.orderId, done, tracking: tracking);
      if (mounted) _reload();
    } on Exception catch (e) {
      if (mounted) await handleStaffError(context, e);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    return RefreshIndicator(
      onRefresh: () async {
        _reload();
        try {
          await _future;
        } on Exception {
          // shown below
        }
      },
      child: Loader<PrasadBoard>(
        future: _future,
        onRetry: _reload,
        builder: (context, board) {
          final t = L.of(context);
          return ListView(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
            children: [
              SegmentedButton<String>(
                segments: [
                  ButtonSegment(value: 'pickup', label: Text(t.prasadCollectTab), icon: const Icon(Icons.storefront)),
                  ButtonSegment(
                    value: 'post',
                    label: Text('${t.prasadPostTab} (${board.pending.length})'),
                    icon: const Icon(Icons.local_shipping_outlined),
                  ),
                ],
                selected: {_view},
                onSelectionChanged: (s) => setState(() => _view = s.first),
              ),
              const SizedBox(height: 12),
              ...(_view == 'pickup' ? _pickups(context, board) : _posts(context, board)),
            ],
          );
        },
      ),
    );
  }

  List<Widget> _pickups(BuildContext context, PrasadBoard board) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return [
      SizedBox(
        height: 64,
        child: ListView(
          scrollDirection: Axis.horizontal,
          children: [
            for (final (i, d) in board.days.indexed)
              Padding(
                padding: const EdgeInsets.only(right: 8),
                child: ChoiceChip(
                  selected: d.date == board.date,
                  onSelected: (_) => _reload(date: d.date),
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
                if (picked != null) _reload(date: ymd(picked));
              },
            ),
          ],
        ),
      ),
      const SizedBox(height: 8),
      Text(longDate(lang, parseYmd(board.date)), style: Theme.of(context).textTheme.titleLarge),
      if (board.totals.isNotEmpty) ...[const SizedBox(height: 8), _Totals(label: t.toPrepare, lines: board.totals)],
      const SizedBox(height: 8),
      if (board.pickups.isEmpty)
        Padding(padding: const EdgeInsets.all(24), child: Text(t.noPickups, textAlign: TextAlign.center, style: const TextStyle(color: muted)))
      else
        for (final o in board.pickups) ...[
          _OrderCard(
            order: o,
            trailing: Column(
              children: [
                Checkbox(value: _done[o.orderId] ?? o.done, onChanged: (v) => _handOver(o, v ?? false), activeColor: openGreen),
                Text(t.handedOver, style: const TextStyle(fontSize: 12, color: muted)),
              ],
            ),
            done: _done[o.orderId] ?? o.done,
          ),
          const SizedBox(height: 8),
        ],
    ];
  }

  List<Widget> _posts(BuildContext context, PrasadBoard board) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return [
      if (board.pendingTotals.isNotEmpty) ...[_Totals(label: t.toPack, lines: board.pendingTotals), const SizedBox(height: 8)],
      if (board.pending.isEmpty)
        Padding(padding: const EdgeInsets.all(24), child: Text(t.noPending, textAlign: TextAlign.center, style: const TextStyle(color: muted)))
      else
        for (final o in board.pending) ...[
          _OrderCard(
            order: o,
            subtitle: o.ordered == null ? null : t.orderedOn(shortDate(lang, o.ordered!.toLocal())),
            footer: Align(
              alignment: Alignment.centerRight,
              child: FilledButton.icon(
                icon: const Icon(Icons.local_shipping_outlined, size: 18),
                label: Text(t.markPosted),
                onPressed: () => _post(o, done: true),
              ),
            ),
          ),
          const SizedBox(height: 8),
        ],
      if (board.sent.isNotEmpty) ...[
        const SizedBox(height: 16),
        Text(t.recentlyPosted, style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        for (final o in board.sent) ...[
          _OrderCard(
            order: o,
            done: true,
            subtitle: [
              if (o.doneAt != null) t.postedOn(shortDate(lang, o.doneAt!.toLocal())),
              if (o.tracking.isNotEmpty) '${t.lTracking} ${o.tracking}',
            ].join(' · '),
            footer: Align(
              alignment: Alignment.centerRight,
              child: TextButton(onPressed: () => _post(o, done: false), child: Text(t.undo)),
            ),
          ),
          const SizedBox(height: 8),
        ],
      ],
    ];
  }
}

class _Totals extends StatelessWidget {
  const _Totals({required this.label, required this.lines});

  final String label;
  final List<PrasadLine> lines;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: const TextStyle(fontWeight: FontWeight.w700, color: maroon)),
        const SizedBox(height: 6),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final l in lines) Chip(label: Text('${l.qty} × ${l.name}', style: const TextStyle(fontWeight: FontWeight.w600))),
          ],
        ),
      ],
    );
  }
}

class _OrderCard extends StatelessWidget {
  const _OrderCard({required this.order, this.trailing, this.footer, this.subtitle, this.done = false});

  final PrasadOrder order;
  final Widget? trailing;
  final Widget? footer;
  final String? subtitle;
  final bool done;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final o = order;
    return Card(
      color: done ? const Color(0xFFF1F6F2) : null,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 8, 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(t.receiptNo(o.receipt), style: const TextStyle(color: saffronText, fontWeight: FontWeight.w700)),
                      for (final l in o.items)
                        Text(
                          '${l.qty} × ${l.name}',
                          style: Theme.of(context).textTheme.titleMedium?.copyWith(decoration: done ? TextDecoration.lineThrough : null),
                        ),
                      if (o.address.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(o.address, style: const TextStyle(color: ink)),
                      ],
                      if (o.note.isNotEmpty) Text(o.note, style: const TextStyle(color: muted, fontStyle: FontStyle.italic)),
                      if (subtitle != null && subtitle!.isNotEmpty) Text(subtitle!, style: const TextStyle(fontSize: 13, color: muted)),
                      const SizedBox(height: 4),
                      Wrap(
                        crossAxisAlignment: WrapCrossAlignment.center,
                        spacing: 8,
                        children: [
                          Text(o.devotee, style: const TextStyle(fontSize: 13, color: muted)),
                          if (o.phone.isNotEmpty)
                            InkWell(
                              onTap: () => launchUrl(Uri(scheme: 'tel', path: o.phone.replaceAll(' ', ''))),
                              child: Padding(
                                padding: const EdgeInsets.symmetric(vertical: 4),
                                child: Row(mainAxisSize: MainAxisSize.min, children: [
                                  const Icon(Icons.call, size: 16, color: saffronText),
                                  const SizedBox(width: 4),
                                  Text(o.phone, style: const TextStyle(fontSize: 13, color: saffronText, fontWeight: FontWeight.w600)),
                                ]),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
                if (trailing != null) trailing!,
              ],
            ),
            if (footer != null) footer!,
          ],
        ),
      ),
    );
  }
}
