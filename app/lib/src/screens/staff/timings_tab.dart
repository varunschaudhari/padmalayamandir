import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../data.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// Edit opening hours, the daily aartis and the note for devotees. Saved to
/// the website, so the site and every devotee's app update together.
class TimingsTab extends StatefulWidget {
  const TimingsTab({super.key});

  @override
  State<TimingsTab> createState() => _TimingsTabState();
}

class _AartiRow {
  _AartiRow(String name, this.time) : name = TextEditingController(text: name);
  final TextEditingController name;
  String time;
}

class _TimingsTabState extends State<TimingsTab> with AutomaticKeepAliveClientMixin {
  late Future<Timings> _future = AppScope.read(context).api.timings();
  bool _loaded = false;
  bool _saving = false;
  String _open = '05:00';
  String _close = '19:30';
  final _note = TextEditingController();
  final List<_AartiRow> _aartis = [];

  @override
  bool get wantKeepAlive => true;

  @override
  void dispose() {
    _note.dispose();
    for (final a in _aartis) {
      a.name.dispose();
    }
    super.dispose();
  }

  void _fill(Timings t) {
    if (_loaded) return;
    _loaded = true;
    _open = t.open;
    _close = t.close;
    _note.text = t.note;
    _aartis
      ..clear()
      ..addAll([for (final a in t.aartis) _AartiRow(a.name, a.time)]);
  }

  Future<String?> _pickTime(String current) async {
    final m = minutesOf(current);
    final picked = await showTimePicker(context: context, initialTime: TimeOfDay(hour: m ~/ 60, minute: m % 60));
    if (picked == null) return null;
    return '${picked.hour.toString().padLeft(2, '0')}:${picked.minute.toString().padLeft(2, '0')}';
  }

  Future<void> _save() async {
    final t = L.of(context);
    final state = AppScope.read(context);
    setState(() => _saving = true);
    try {
      final saved = await state.api.saveTimings(Timings(
        open: _open,
        close: _close,
        note: _note.text.trim(),
        aartis: [
          for (final a in _aartis)
            if (a.name.text.trim().isNotEmpty) Aarti(a.name.text.trim(), a.time),
        ],
      ));
      DataCache.instance.clear();
      if (!mounted) return;
      _loaded = false;
      setState(() {
        _fill(saved);
        _future = Future.value(saved);
      });
      showMessage(context, t.saved);
    } on Exception catch (e) {
      if (mounted) await handleStaffError(context, e);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final t = L.of(context);
    return Loader<Timings>(
      future: _future,
      onRetry: () => setState(() => _future = AppScope.read(context).api.timings()),
      builder: (context, timings) {
        _fill(timings);
        return ListView(
          padding: const EdgeInsets.fromLTRB(12, 12, 12, 32),
          children: [
            Card(
              child: Column(
                children: [
                  ListTile(
                    leading: const Icon(Icons.wb_sunny_outlined, color: saffronText),
                    title: Text(t.opens),
                    trailing: Text(clock(_open), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                    onTap: () async {
                      final v = await _pickTime(_open);
                      if (v != null) setState(() => _open = v);
                    },
                  ),
                  const Divider(height: 1),
                  ListTile(
                    leading: const Icon(Icons.nights_stay_outlined, color: saffronText),
                    title: Text(t.closes),
                    trailing: Text(clock(_close), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                    onTap: () async {
                      final v = await _pickTime(_close);
                      if (v != null) setState(() => _close = v);
                    },
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            Text(t.dailyAartis, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 8),
            for (final a in _aartis) ...[
              Card(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 8, 4, 8),
                  child: Row(
                    children: [
                      Expanded(child: TextField(controller: a.name, decoration: InputDecoration(labelText: t.aartiName, isDense: true))),
                      const SizedBox(width: 8),
                      TextButton(
                        onPressed: () async {
                          final v = await _pickTime(a.time);
                          if (v != null) setState(() => a.time = v);
                        },
                        child: Text(clock(a.time), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                      ),
                      IconButton(
                        tooltip: t.delete,
                        icon: const Icon(Icons.delete_outline, color: muted),
                        onPressed: () => setState(() => _aartis.remove(a)),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 8),
            ],
            OutlinedButton.icon(
              icon: const Icon(Icons.add),
              label: Text(t.addAarti),
              onPressed: () => setState(() => _aartis.add(_AartiRow('', '12:00'))),
            ),
            const SizedBox(height: 16),
            TextField(controller: _note, decoration: InputDecoration(labelText: t.note), maxLines: 2),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: _saving ? null : _save,
              child: _saving
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                  : Text(t.save),
            ),
          ],
        );
      },
    );
  }
}
