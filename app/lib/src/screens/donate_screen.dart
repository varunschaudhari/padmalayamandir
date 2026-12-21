import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../checkout.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

class DonateScreen extends StatefulWidget {
  const DonateScreen({super.key});

  @override
  State<DonateScreen> createState() => _DonateScreenState();
}

class _DonateScreenState extends State<DonateScreen> {
  late Future<AppData> _future = DataCache.instance.app(AppScope.read(context).api);
  final _form = GlobalKey<FormState>();
  final _devotee = GlobalKey<DevoteeFieldsState>();
  final _other = TextEditingController();
  final _behalf = TextEditingController();
  int? _amount;
  String? _purpose;

  @override
  void dispose() {
    _other.dispose();
    _behalf.dispose();
    super.dispose();
  }

  int get _chosen => int.tryParse(_other.text.trim()) ?? _amount ?? 0;

  Future<void> _submit(SevaSettings seva) async {
    final t = L.of(context);
    if (!_form.currentState!.validate()) return;
    if (_chosen < seva.min) {
      showMessage(context, t.amountMin(money(seva.min)));
      return;
    }
    final state = AppScope.read(context);
    final devotee = _devotee.currentState!.value;
    await state.saveDevotee(devotee);
    if (!mounted) return;
    await checkout(context, {
      'type': 'donation',
      'amount': _chosen,
      'purpose': _purpose ?? seva.purposes.first.value,
      'on_behalf': _behalf.text.trim(),
      ...devotee.toJson(),
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.donateTitle)),
      body: Loader<AppData>(
        future: _future,
        onRetry: () => setState(() => _future = DataCache.instance.app(AppScope.read(context).api, refresh: true)),
        builder: (context, app) {
          final seva = app.seva;
          if (seva == null || !app.paymentsOn) {
            return Padding(padding: const EdgeInsets.all(24), child: Text(t.paymentsOff, style: Theme.of(context).textTheme.bodyLarge));
          }
          _amount ??= seva.amounts.length > 2 ? seva.amounts[2] : seva.amounts.first;
          _purpose ??= seva.purposes.first.value;
          return Form(
            key: _form,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
              children: [
                if (app.demo) ...[const DemoNote(), const SizedBox(height: 16)],
                Text(t.donateIntro, style: const TextStyle(color: muted)),
                const SizedBox(height: 20),
                Text(t.amount, style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final a in seva.amounts)
                      ChoiceChip(
                        label: Text(money(a), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600)),
                        selected: _other.text.isEmpty && _amount == a,
                        onSelected: (_) => setState(() {
                          _amount = a;
                          _other.clear();
                        }),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _other,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(labelText: t.otherAmount, prefixText: '₹ '),
                  onChanged: (_) => setState(() {}),
                ),
                const SizedBox(height: 20),
                DropdownButtonFormField<String>(
                  initialValue: _purpose,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: t.purpose),
                  items: [
                    for (final p in seva.purposes) DropdownMenuItem(value: p.value, child: Text(p.label, overflow: TextOverflow.ellipsis)),
                  ],
                  onChanged: (v) => setState(() => _purpose = v),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _behalf,
                  decoration: InputDecoration(labelText: t.inTheNameOf, hintText: t.inTheNameOfHint),
                ),
                const SizedBox(height: 28),
                DevoteeFields(key: _devotee, initial: AppScope.read(context).devotee),
                const SizedBox(height: 28),
                FilledButton(
                  onPressed: () => _submit(seva),
                  child: Text(t.offerAmount(money(_chosen))),
                ),
                const SizedBox(height: 12),
                const Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.lock_outline, size: 16, color: muted),
                    SizedBox(width: 6),
                    Text('Razorpay · UPI · Cards · Netbanking', style: TextStyle(color: muted, fontSize: 13)),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}
