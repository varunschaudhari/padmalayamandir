import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../data.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// Sankashti and festival entries: add, change or remove.
class FestivalsTab extends StatefulWidget {
  const FestivalsTab({super.key});

  @override
  State<FestivalsTab> createState() => _FestivalsTabState();
}

class _FestivalsTabState extends State<FestivalsTab> with AutomaticKeepAliveClientMixin {
  late Future<List<Festival>> _future = AppScope.read(context).api.staffFestivals();

  @override
  bool get wantKeepAlive => true;

  void _reload() => setState(() => _future = AppScope.read(context).api.staffFestivals());

  Future<void> _edit([Festival? f]) async {
    final changed = await Navigator.of(context).push<bool>(MaterialPageRoute(builder: (_) => FestivalEditScreen(festival: f)));
    if (changed == true) {
      DataCache.instance.clear();
      _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    return Scaffold(
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _edit(),
        icon: const Icon(Icons.add),
        label: Text(t.addFestival),
      ),
      body: Loader<List<Festival>>(
        future: _future,
        onRetry: _reload,
        builder: (context, list) => RefreshIndicator(
          onRefresh: () async {
            _reload();
            try {
              await _future;
            } on Exception {
              // shown in the page
            }
          },
          child: ListView.separated(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 96),
            itemCount: list.length,
            separatorBuilder: (_, __) => const SizedBox(height: 8),
            itemBuilder: (context, i) {
              final f = list[i];
              final past = daysUntil(f.day) < 0;
              return Card(
                color: past ? sand : null,
                child: ListTile(
                  title: Text(f.title, style: TextStyle(fontWeight: FontWeight.w600, color: past ? muted : maroon)),
                  subtitle: Text([
                    longDate(lang, f.day),
                    if (f.isAngarki) t.angarki else (f.isSankashti ? t.kindSankashti : t.kindFestival),
                    if (f.moonrise.isNotEmpty) t.moonriseAt(clock(f.moonrise)),
                  ].join(' · ')),
                  trailing: const Icon(Icons.edit_outlined, color: muted),
                  onTap: () => _edit(f),
                ),
              );
            },
          ),
        ),
      ),
    );
  }
}

class FestivalEditScreen extends StatefulWidget {
  const FestivalEditScreen({super.key, this.festival});

  final Festival? festival;

  @override
  State<FestivalEditScreen> createState() => _FestivalEditScreenState();
}

class _FestivalEditScreenState extends State<FestivalEditScreen> {
  final _form = GlobalKey<FormState>();
  late final TextEditingController _title = TextEditingController(text: widget.festival?.titleEn ?? '');
  late final TextEditingController _note = TextEditingController(text: widget.festival?.excerptEn ?? '');
  late String _date = widget.festival?.date ?? ymd(istToday().add(const Duration(days: 1)));
  late String _kind = widget.festival?.kind.isNotEmpty == true ? widget.festival!.kind : 'sankashti';
  late String _moonrise = widget.festival?.moonrise ?? '';
  bool _busy = false;

  @override
  void dispose() {
    _title.dispose();
    _note.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    final api = AppScope.read(context).api;
    setState(() => _busy = true);
    try {
      await api.saveFestival({
        'title': _title.text.trim(),
        'date': _date,
        'kind': _kind,
        'moonrise': _kind == 'sankashti' ? _moonrise : '',
        'excerpt': _note.text.trim(),
      }, id: widget.festival?.id);
      if (mounted) Navigator.of(context).pop(true);
    } on Exception catch (e) {
      if (mounted) await handleStaffError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _delete() async {
    final t = L.of(context);
    final lang = AppScope.read(context).lang;
    final f = widget.festival!;
    final sure = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        content: Text(t.deleteConfirm(f.title, longDate(lang, f.day))),
        actions: [
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(false), child: Text(t.cancel)),
          FilledButton(onPressed: () => Navigator.of(dialogContext).pop(true), child: Text(t.delete)),
        ],
      ),
    );
    if (sure != true || !mounted) return;
    setState(() => _busy = true);
    try {
      await AppScope.read(context).api.deleteFestival(f.id);
      if (mounted) Navigator.of(context).pop(true);
    } on Exception catch (e) {
      if (mounted) await handleStaffError(context, e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final editing = widget.festival != null;
    return Scaffold(
      appBar: AppBar(
        title: Text(editing ? t.editFestival : t.addFestival),
        actions: [
          if (editing) IconButton(tooltip: t.delete, icon: const Icon(Icons.delete_outline), onPressed: _busy ? null : _delete),
        ],
      ),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'sankashti', label: Text(t.kindSankashti)),
                ButtonSegment(value: 'festival', label: Text(t.kindFestival)),
              ],
              selected: {_kind},
              onSelectionChanged: (s) => setState(() => _kind = s.first),
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _title,
              decoration: InputDecoration(labelText: t.festivalName, helperText: t.festivalNameHint, helperMaxLines: 2),
              validator: (v) => (v == null || v.trim().isEmpty) ? t.required : null,
            ),
            const SizedBox(height: 16),
            Card(
              child: Column(
                children: [
                  ListTile(
                    leading: const Icon(Icons.event, color: saffronText),
                    title: Text(longDate(lang, parseYmd(_date))),
                    onTap: () async {
                      final picked = await showDatePicker(
                        context: context,
                        locale: Locale(lang),
                        initialDate: parseYmd(_date),
                        firstDate: istToday().subtract(const Duration(days: 365)),
                        lastDate: istToday().add(const Duration(days: 365 * 3)),
                      );
                      if (picked != null) setState(() => _date = ymd(picked));
                    },
                  ),
                  if (_kind == 'sankashti') ...[
                    const Divider(height: 1),
                    ListTile(
                      leading: const Icon(Icons.nightlight_round, color: saffronText),
                      title: Text(t.moonriseOptional),
                      subtitle: _moonrise.isEmpty ? null : Text(clock(_moonrise), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
                      trailing: _moonrise.isEmpty
                          ? const Icon(Icons.chevron_right)
                          : TextButton(onPressed: () => setState(() => _moonrise = ''), child: Text(t.clearTime)),
                      onTap: () async {
                        final m = _moonrise.isEmpty ? 21 * 60 : minutesOf(_moonrise);
                        final picked = await showTimePicker(context: context, initialTime: TimeOfDay(hour: m ~/ 60, minute: m % 60));
                        if (picked != null) {
                          setState(() => _moonrise = '${picked.hour.toString().padLeft(2, '0')}:${picked.minute.toString().padLeft(2, '0')}');
                        }
                      },
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: 16),
            TextField(controller: _note, decoration: InputDecoration(labelText: t.noteOptional), maxLines: 2),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy ? null : _save,
              child: _busy
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                  : Text(t.save),
            ),
          ],
        ),
      ),
    );
  }
}
