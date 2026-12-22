import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

/// One receipt, fetched fresh from the website (the order key is the proof).
class ReceiptScreen extends StatefulWidget {
  const ReceiptScreen({super.key, required this.saved, this.initial});

  final SavedReceipt saved;
  final Receipt? initial;

  @override
  State<ReceiptScreen> createState() => _ReceiptScreenState();
}

class _ReceiptScreenState extends State<ReceiptScreen> {
  late Future<Receipt> _future =
      widget.initial != null ? Future.value(widget.initial!) : AppScope.read(context).api.receipt(widget.saved.orderId, widget.saved.orderKey);

  void _reload() => setState(() => _future = AppScope.read(context).api.receipt(widget.saved.orderId, widget.saved.orderKey));

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return Scaffold(
      appBar: AppBar(title: Text(t.receiptTitle)),
      body: Loader<Receipt>(
        future: _future,
        onRetry: _reload,
        builder: (context, r) {
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Container(
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: r.paid ? openGreen.withValues(alpha: 0.08) : sand,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: r.paid ? openGreen.withValues(alpha: 0.3) : line),
                ),
                child: Column(
                  children: [
                    Icon(r.paid ? Icons.check_circle : Icons.hourglass_top, color: r.paid ? openGreen : muted, size: 48),
                    const SizedBox(height: 8),
                    Text(
                      r.paid ? t.thankYou : t.notPaid,
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    const SizedBox(height: 4),
                    Text(t.receiptNo(r.number), style: const TextStyle(color: muted, fontSize: 15)),
                    if (r.created != null)
                      Text(longDate(lang, r.created!.toLocal()), style: const TextStyle(color: muted, fontSize: 14)),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              for (final item in r.items.where((i) => i.type != 'fee')) ...[
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(item.type == 'prasad' ? '${item.qty} × ${item.name}' : item.name, style: Theme.of(context).textTheme.titleLarge),
                            ),
                            Text(money(item.amount), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                          ],
                        ),
                        const SizedBox(height: 8),
                        if (item.date.isNotEmpty) _Row(t.lPoojaDate, longDate(lang, parseYmd(item.date))),
                        if (item.names.isNotEmpty) _Row(t.lNames, item.names),
                        if (item.gotra.isNotEmpty) _Row(t.lGotra, item.gotra),
                        if (item.sankalp.isNotEmpty) _Row(t.lSankalp, item.sankalp),
                        if (item.mode.isNotEmpty) _Row(t.lAttendance, item.mode == 'absentia' ? t.modeAbsentia : t.modeAttend),
                        if (item.purpose.isNotEmpty) _Row(t.lPurpose, item.purpose),
                        if (item.onBehalf.isNotEmpty) _Row(t.lOnBehalf, item.onBehalf),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 10),
              ],
              if (r.prasad != null) ...[_PrasadCard(info: r.prasad!, paid: r.paid), const SizedBox(height: 10)],
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    children: [
                      _Row(t.devotee, r.devotee),
                      for (final fee in r.items.where((i) => i.type == 'fee')) _Row(fee.name, money(fee.amount)),
                      if (r.paymentMethod.isNotEmpty) _Row(t.paidWith, r.paymentMethod),
                      if (r.transactionId.isNotEmpty) _Row(t.transaction, r.transactionId),
                      const Divider(height: 20),
                      Row(
                        children: [
                          Expanded(child: Text(t.total, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700))),
                          Text(money(r.total), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: saffronText)),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 20),
              Text(t.jai, textAlign: TextAlign.center, style: const TextStyle(fontFamily: headingFont, fontSize: 18, color: saffronText)),
            ],
          );
        },
      ),
    );
  }
}

/// When and how the prasad reaches the devotee, and whether it has.
class _PrasadCard extends StatelessWidget {
  const _PrasadCard({required this.info, required this.paid});

  final PrasadDelivery info;
  final bool paid;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final status = info.byPost
        ? (info.done ? t.prasadPosted : t.prasadToPost)
        : (info.done ? t.prasadHandedOver : t.prasadBeingPrepared);
    return Card(
      color: sand,
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(info.byPost ? Icons.local_shipping_outlined : Icons.storefront, color: saffronText),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(info.byPost ? t.prasadPost : t.prasadPickup, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: maroon)),
                ),
              ],
            ),
            const SizedBox(height: 8),
            if (!info.byPost && info.pickup.isNotEmpty) _Row(t.lCollectOn, longDate(lang, parseYmd(info.pickup))),
            if (info.byPost && info.address.isNotEmpty) _Row(t.lAddress, info.address),
            if (paid) _Row(t.lStatus, status),
            if (info.tracking.isNotEmpty) _Row(t.lTracking, info.tracking),
            if (!info.byPost && !info.done) ...[
              const SizedBox(height: 6),
              Text(t.prasadShowReceipt, style: const TextStyle(color: maroon, fontWeight: FontWeight.w600)),
            ],
          ],
        ),
      ),
    );
  }
}

class _Row extends StatelessWidget {
  const _Row(this.label, this.value);

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 120, child: Text(label, style: const TextStyle(color: muted))),
          Expanded(child: Text(value, style: const TextStyle(fontWeight: FontWeight.w600))),
        ],
      ),
    );
  }
}

/// Receipts of offerings made from this phone.
class ReceiptsScreen extends StatelessWidget {
  const ReceiptsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final state = AppScope.of(context);
    final lang = state.lang;
    final list = state.receipts;
    return Scaffold(
      appBar: AppBar(title: Text(t.myReceipts)),
      body: list.isEmpty
          ? Center(child: Padding(padding: const EdgeInsets.all(32), child: Text(t.noReceipts, textAlign: TextAlign.center)))
          : ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, i) {
                final s = list[i];
                final when = DateTime.tryParse(s.created);
                return Card(
                  child: ListTile(
                    leading: const Icon(Icons.receipt_long, color: saffronText),
                    title: Text(s.title, style: const TextStyle(fontWeight: FontWeight.w600, color: maroon)),
                    subtitle: Text([t.receiptNo(s.number), if (when != null) shortDate(lang, when.toLocal())].join(' · ')),
                    trailing: Text(money(s.total), style: const TextStyle(fontWeight: FontWeight.w700)),
                    onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => ReceiptScreen(saved: s))),
                  ),
                );
              },
            ),
    );
  }
}
