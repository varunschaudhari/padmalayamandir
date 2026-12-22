import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../checkout.dart';
import '../data.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

/// Prasad order: how many of each item, then collect at the temple on a day
/// the devotee picks, or have it posted (fresh items can only be collected).
/// The website checks everything again and creates the order.
class PrasadScreen extends StatefulWidget {
  const PrasadScreen({super.key});

  @override
  State<PrasadScreen> createState() => _PrasadScreenState();
}

class _PrasadScreenState extends State<PrasadScreen> {
  Future<(AppData, PrasadCatalog)>? _future;
  final _form = GlobalKey<FormState>();
  final _devotee = GlobalKey<DevoteeFieldsState>();
  final _address = TextEditingController();
  final _city = TextEditingController();
  final _pin = TextEditingController();
  final Map<int, int> _qty = {};
  String _fulfil = 'pickup';
  String? _date;
  String _state = 'MH';

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _future ??= _load(false);
  }

  @override
  void dispose() {
    _address.dispose();
    _city.dispose();
    _pin.dispose();
    super.dispose();
  }

  Future<(AppData, PrasadCatalog)> _load(bool refresh) async {
    final api = AppScope.read(context).api;
    final results = await Future.wait([
      DataCache.instance.app(api, refresh: refresh),
      DataCache.instance.prasad(api, refresh: refresh),
    ]);
    return (results[0] as AppData, results[1] as PrasadCatalog);
  }

  bool _usable(PrasadItem item) => item.available && (_fulfil == 'pickup' || item.postable);

  double _subtotal(PrasadCatalog c) => c.items.fold<double>(0, (sum, i) => sum + i.price * (_qty[i.id] ?? 0));

  int get _count => _qty.values.fold<int>(0, (a, b) => a + b);

  void _setQty(int id, int n) => setState(() {
        if (n > 0) {
          _qty[id] = n;
        } else {
          _qty.remove(id);
        }
      });

  void _setFulfil(String value, PrasadCatalog c) {
    var removed = false;
    setState(() {
      _fulfil = value;
      if (value == 'post') {
        for (final item in c.items) {
          if (!item.postable && (_qty[item.id] ?? 0) > 0) {
            _qty.remove(item.id);
            removed = true;
          }
        }
      }
    });
    if (removed) showMessage(context, L.of(context).prasadFreshRemoved);
  }

  Future<void> _pickDate(PrasadCatalog c) async {
    final lang = AppScope.read(context).lang;
    final first = parseYmd(c.pickupFrom);
    final picked = await showDatePicker(
      context: context,
      locale: Locale(lang),
      firstDate: first,
      lastDate: parseYmd(c.pickupTo),
      initialDate: _date == null ? first : parseYmd(_date!),
    );
    if (picked != null) setState(() => _date = ymd(picked));
  }

  Future<void> _submit(PrasadCatalog c) async {
    final t = L.of(context);
    if (_count == 0) {
      showMessage(context, t.prasadNothing);
      return;
    }
    if (!_form.currentState!.validate()) return;
    if (_fulfil == 'pickup' && _date == null) {
      showMessage(context, t.prasadChooseDay);
      return;
    }
    final state = AppScope.read(context);
    final devotee = _devotee.currentState!.value;
    await state.saveDevotee(devotee);
    if (!mounted) return;
    await checkout(context, {
      'type': 'prasad',
      'items': [
        for (final e in _qty.entries)
          if (e.value > 0) {'id': e.key, 'qty': e.value},
      ],
      'fulfil': _fulfil,
      ...devotee.toJson(),
      if (_fulfil == 'pickup') 'date': _date,
      if (_fulfil == 'post') ...{
        'address': _address.text.trim(),
        'city': _city.text.trim(),
        'state': _state,
        'pincode': _pin.text.trim(),
      },
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(t.prasadTitle)),
      body: Loader<(AppData, PrasadCatalog)>(
        future: _future!,
        onRetry: () => setState(() => _future = _load(true)),
        builder: (context, data) => _body(context, data.$1, data.$2),
      ),
    );
  }

  Widget _body(BuildContext context, AppData app, PrasadCatalog c) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final subtotal = _subtotal(c);
    final fee = _fulfil == 'post' ? c.fee : 0.0;
    final total = _count == 0 ? 0.0 : subtotal + fee;
    String? requiredField(String? v) => (v == null || v.trim().isEmpty) ? t.required : null;

    return Form(
      key: _form,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
        children: [
          if (!app.paymentsOn) ...[
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(color: sand, borderRadius: BorderRadius.circular(14), border: Border.all(color: line)),
              child: Text(t.paymentsOff, style: const TextStyle(color: maroon)),
            ),
            const SizedBox(height: 14),
          ],
          Text(t.prasadIntro, style: const TextStyle(color: muted, fontSize: 15)),
          const SizedBox(height: 20),
          Text(t.prasadChoose, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 10),
          for (final item in c.items) ...[
            _ItemCard(
              item: item,
              qty: _qty[item.id] ?? 0,
              max: c.maxQty,
              enabled: _usable(item),
              onChanged: (n) => _setQty(item.id, n),
            ),
            const SizedBox(height: 10),
          ],
          const SizedBox(height: 14),
          Text(t.prasadHow, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 10),
          if (c.postEnabled)
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'pickup', label: Text(t.prasadPickup), icon: const Icon(Icons.storefront)),
                ButtonSegment(value: 'post', label: Text(t.prasadPost), icon: const Icon(Icons.local_shipping_outlined)),
              ],
              selected: {_fulfil},
              onSelectionChanged: (s) => _setFulfil(s.first, c),
            )
          else
            Text(t.prasadPickup, style: const TextStyle(fontWeight: FontWeight.w600)),
          const SizedBox(height: 14),
          if (_fulfil == 'pickup') ...[
            OutlinedButton.icon(
              icon: const Icon(Icons.event),
              label: Text(_date == null ? t.prasadPickupDay : longDate(lang, parseYmd(_date!))),
              onPressed: () => _pickDate(c),
            ),
            if (c.pickupNote.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(c.pickupNote, style: const TextStyle(color: muted, fontSize: 13.5)),
            ],
          ] else ...[
            Text(t.prasadPostFee(money(c.fee)), style: const TextStyle(color: muted)),
            Text(t.prasadPostNote(c.dispatchDays), style: const TextStyle(color: muted)),
            const SizedBox(height: 12),
            TextFormField(
              controller: _address,
              decoration: InputDecoration(labelText: t.deliveryAddress, hintText: t.deliveryAddressHint),
              minLines: 2,
              maxLines: 3,
              textCapitalization: TextCapitalization.words,
              validator: requiredField,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _city,
              decoration: InputDecoration(labelText: t.deliveryCity),
              textCapitalization: TextCapitalization.words,
              validator: requiredField,
            ),
            const SizedBox(height: 12),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  flex: 3,
                  child: DropdownButtonFormField<String>(
                    initialValue: c.states.any((s) => s.code == _state) ? _state : null,
                    isExpanded: true,
                    decoration: InputDecoration(labelText: t.deliveryState),
                    items: [for (final s in c.states) DropdownMenuItem(value: s.code, child: Text(s.name, overflow: TextOverflow.ellipsis))],
                    onChanged: (v) => setState(() => _state = v ?? _state),
                    validator: (v) => v == null ? t.required : null,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  flex: 2,
                  child: TextFormField(
                    controller: _pin,
                    decoration: InputDecoration(labelText: t.deliveryPin),
                    keyboardType: TextInputType.number,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(6)],
                    validator: (v) => (v ?? '').length != 6 ? t.pinInvalid : null,
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 28),
          DevoteeFields(key: _devotee, initial: AppScope.read(context).devotee),
          const SizedBox(height: 24),
          if (_count > 0)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    _SumRow(t.prasadSubtotal, money(subtotal)),
                    if (fee > 0) _SumRow(t.postage, money(fee)),
                    const Divider(height: 18),
                    _SumRow(t.total, money(total), strong: true),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 16),
          FilledButton(
            onPressed: () => _submit(c),
            child: Text(total > 0 ? t.payAmount(money(total)) : t.prasadTitle),
          ),
        ],
      ),
    );
  }
}

class _ItemCard extends StatelessWidget {
  const _ItemCard({required this.item, required this.qty, required this.max, required this.enabled, required this.onChanged});

  final PrasadItem item;
  final int qty;
  final int max;
  final bool enabled;
  final ValueChanged<int> onChanged;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final chosen = qty > 0;
    return Opacity(
      opacity: enabled ? 1 : 0.5,
      child: Card(
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(color: chosen ? saffron : line, width: chosen ? 1.5 : 1),
        ),
        color: chosen ? const Color(0xFFFFF6EC) : null,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 8, 14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item.name, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: maroon, fontWeight: FontWeight.w700)),
                    if (item.description.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(item.description, style: const TextStyle(color: muted, fontSize: 13.5)),
                    ],
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 4,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text(money(item.price), style: const TextStyle(fontWeight: FontWeight.w700, color: saffronText, fontSize: 16)),
                        _Tag(
                          !item.available ? t.prasadUnavailable : (item.postable ? t.prasadPostable : t.prasadFresh),
                          fresh: !item.available || !item.postable,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              IconButton(
                tooltip: '−',
                onPressed: enabled && qty > 0 ? () => onChanged(qty - 1) : null,
                icon: const Icon(Icons.remove_circle_outline),
                color: saffron,
              ),
              SizedBox(
                width: 28,
                child: Text('$qty', textAlign: TextAlign.center, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
              ),
              IconButton(
                tooltip: '+',
                onPressed: enabled && qty < max ? () => onChanged(qty + 1) : null,
                icon: const Icon(Icons.add_circle),
                color: saffron,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Tag extends StatelessWidget {
  const _Tag(this.text, {required this.fresh});

  final String text;
  final bool fresh;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
      decoration: BoxDecoration(color: fresh ? const Color(0xFFFFF0E0) : const Color(0xFFEEF5EF), borderRadius: BorderRadius.circular(999)),
      child: Text(text, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: fresh ? maroon : openGreen)),
    );
  }
}

class _SumRow extends StatelessWidget {
  const _SumRow(this.label, this.value, {this.strong = false});

  final String label;
  final String value;
  final bool strong;

  @override
  Widget build(BuildContext context) {
    final style = TextStyle(fontSize: strong ? 18 : 15, fontWeight: strong ? FontWeight.w700 : FontWeight.w500, color: strong ? saffronText : null);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(children: [Expanded(child: Text(label, style: style)), Text(value, style: style)]),
    );
  }
}
