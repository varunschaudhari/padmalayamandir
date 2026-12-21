import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../checkout.dart';
import '../format.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

/// Booking form for one pooja: date (only open dates can be chosen), names
/// for the sankalp, gotra, occasion, and whether the devotee will attend.
class PoojaScreen extends StatefulWidget {
  const PoojaScreen({super.key, required this.pooja});

  final Pooja pooja;

  @override
  State<PoojaScreen> createState() => _PoojaScreenState();
}

class _PoojaScreenState extends State<PoojaScreen> {
  late Future<PoojaDates> _future = AppScope.read(context).api.poojaDates(widget.pooja.id);
  final _form = GlobalKey<FormState>();
  final _devotee = GlobalKey<DevoteeFieldsState>();
  final _names = TextEditingController();
  final _gotra = TextEditingController();
  final _sankalp = TextEditingController();
  String? _date;
  String _mode = 'attend';

  @override
  void dispose() {
    _names.dispose();
    _gotra.dispose();
    _sankalp.dispose();
    super.dispose();
  }

  Future<void> _pickDate(PoojaDates dates) async {
    final lang = AppScope.read(context).lang;
    final first = parseYmd(dates.from);
    final last = parseYmd(dates.to);
    var initial = _date == null ? first : parseYmd(_date!);
    while (dates.full.contains(ymd(initial)) && initial.isBefore(last)) {
      initial = initial.add(const Duration(days: 1));
    }
    final picked = await showDatePicker(
      context: context,
      locale: Locale(lang),
      firstDate: first,
      lastDate: last,
      initialDate: initial,
      selectableDayPredicate: (d) => !dates.full.contains(ymd(d)),
    );
    if (picked != null) setState(() => _date = ymd(picked));
  }

  Future<void> _submit() async {
    final t = L.of(context);
    if (!_form.currentState!.validate()) return;
    if (_date == null) {
      showMessage(context, t.chooseDate);
      return;
    }
    final state = AppScope.read(context);
    final devotee = _devotee.currentState!.value;
    await state.saveDevotee(devotee);
    if (!mounted) return;
    await checkout(context, {
      'type': 'pooja',
      'product_id': widget.pooja.id,
      'date': _date,
      'names': _names.text.trim(),
      'gotra': _gotra.text.trim(),
      'sankalp': _sankalp.text.trim(),
      'mode': _mode,
      ...devotee.toJson(),
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final p = widget.pooja;
    return Scaffold(
      appBar: AppBar(title: Text(p.name)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
          children: [
            Row(
              children: [
                Expanded(child: Text(p.name, style: Theme.of(context).textTheme.headlineSmall)),
                Text(money(p.price), style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700, color: saffronText)),
              ],
            ),
            if (p.description.isNotEmpty) ...[const SizedBox(height: 6), Text(p.description, style: const TextStyle(color: muted))],
            const SizedBox(height: 24),
            Text(t.poojaDate, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 10),
            Loader<PoojaDates>(
              future: _future,
              onRetry: () => setState(() => _future = AppScope.read(context).api.poojaDates(p.id)),
              builder: (context, dates) {
                if (dates.days == 'sankashti') {
                  if (dates.dates.isEmpty) return Text(t.noDates, style: const TextStyle(color: muted));
                  return Card(
                    child: Column(
                      children: [
                        for (final d in dates.dates)
                          ListTile(
                            enabled: d.left != 0,
                            onTap: () => setState(() => _date = d.date),
                            leading: Icon(
                              _date == d.date ? Icons.radio_button_checked : Icons.radio_button_unchecked,
                              color: d.left == 0 ? line : saffron,
                            ),
                            title: Text(longDate(lang, parseYmd(d.date)), style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              [
                                if (d.isAngarki) t.angarki,
                                if (d.moonrise.isNotEmpty) t.moonriseAt(clock(d.moonrise)),
                                if (d.left == 0) t.full else if (d.left != null) t.placesLeft(d.left!),
                              ].join(' · '),
                              style: TextStyle(color: d.left == 0 ? muted : (d.isAngarki ? saffronText : muted)),
                            ),
                          ),
                      ],
                    ),
                  );
                }
                return OutlinedButton.icon(
                  icon: const Icon(Icons.event),
                  label: Text(_date == null ? t.chooseDate : longDate(lang, parseYmd(_date!))),
                  onPressed: () => _pickDate(dates),
                );
              },
            ),
            const SizedBox(height: 24),
            TextFormField(
              controller: _names,
              decoration: InputDecoration(labelText: t.namesForSankalp),
              textCapitalization: TextCapitalization.words,
              validator: (v) => (v == null || v.trim().isEmpty) ? t.required : null,
            ),
            const SizedBox(height: 12),
            TextFormField(controller: _gotra, decoration: InputDecoration(labelText: t.gotra)),
            const SizedBox(height: 12),
            TextFormField(controller: _sankalp, decoration: InputDecoration(labelText: t.sankalp)),
            const SizedBox(height: 20),
            Text(t.attendance, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'attend', label: Text(t.modeAttend), icon: const Icon(Icons.person)),
                ButtonSegment(value: 'absentia', label: Text(t.modeAbsentia), icon: const Icon(Icons.home)),
              ],
              selected: {_mode},
              onSelectionChanged: (s) => setState(() => _mode = s.first),
            ),
            const SizedBox(height: 28),
            DevoteeFields(key: _devotee, initial: AppScope.read(context).devotee),
            const SizedBox(height: 28),
            FilledButton(onPressed: _submit, child: Text(t.bookFor(money(p.price)))),
          ],
        ),
      ),
    );
  }
}
