import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../l10n/app_localizations.dart';
import '../../app_state.dart';
import '../../format.dart';
import '../../models.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// Volunteers who signed up on the website or in the app: call them, set
/// where things stand, and keep a note for the office.
class VolunteersTab extends StatefulWidget {
  const VolunteersTab({super.key});

  @override
  State<VolunteersTab> createState() => _VolunteersTabState();
}

class _VolunteersTabState extends State<VolunteersTab> with AutomaticKeepAliveClientMixin {
  String _status = '';
  late Future<VolunteerList> _future = _load();

  @override
  bool get wantKeepAlive => true;

  Future<VolunteerList> _load() => AppScope.read(context).api.volunteers(status: _status);

  void _reload({String? status}) => setState(() {
        _status = status ?? _status;
        _future = _load();
      });

  Future<void> _update(Volunteer v, {String? status, String? note}) async {
    try {
      await AppScope.read(context).api.updateVolunteer(v.id, status: status, note: note);
      if (!mounted) return;
      showMessage(context, L.of(context).saved);
      _reload();
    } on Exception catch (e) {
      if (mounted) await handleStaffError(context, e);
    }
  }

  Future<void> _editNote(Volunteer v) async {
    final t = L.of(context);
    final controller = TextEditingController(text: v.note);
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text('${t.officeNote} · ${v.name}'),
        content: TextField(controller: controller, autofocus: true, minLines: 2, maxLines: 5, maxLength: 600),
        actions: [
          TextButton(onPressed: () => Navigator.of(dialogContext).pop(false), child: Text(t.cancel)),
          FilledButton(onPressed: () => Navigator.of(dialogContext).pop(true), child: Text(t.save)),
        ],
      ),
    );
    final note = controller.text.trim();
    controller.dispose();
    if (ok == true && mounted) await _update(v, note: note);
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
      child: Loader<VolunteerList>(
        future: _future,
        onRetry: _reload,
        builder: (context, list) {
          final t = L.of(context);
          final total = list.counts.values.fold(0, (a, b) => a + b);
          return ListView(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 24),
            children: [
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(label: Text('${t.filterAll} · $total'), selected: _status.isEmpty, onSelected: (_) => _reload(status: '')),
                  for (final s in list.statuses)
                    ChoiceChip(
                      label: Text('${s.label} · ${list.counts[s.key] ?? 0}'),
                      selected: _status == s.key,
                      onSelected: (_) => _reload(status: s.key),
                    ),
                ],
              ),
              const SizedBox(height: 12),
              if (list.volunteers.isEmpty)
                Padding(padding: const EdgeInsets.all(24), child: Text(t.noVolunteers, textAlign: TextAlign.center, style: const TextStyle(color: muted)))
              else
                for (final v in list.volunteers) ...[
                  _VolunteerCard(
                    volunteer: v,
                    statuses: list.statuses,
                    onStatus: (s) => _update(v, status: s),
                    onNote: () => _editNote(v),
                  ),
                  const SizedBox(height: 8),
                ],
            ],
          );
        },
      ),
    );
  }
}

class _VolunteerCard extends StatelessWidget {
  const _VolunteerCard({required this.volunteer, required this.statuses, required this.onStatus, required this.onNote});

  final Volunteer volunteer;
  final List<Choice> statuses;
  final ValueChanged<String> onStatus;
  final VoidCallback onNote;

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    final lang = AppScope.of(context).lang;
    final v = volunteer;
    final digits = v.phone.replaceAll(RegExp(r'\D'), '');
    final whatsapp = digits.length >= 10 ? '91${digits.substring(digits.length - 10)}' : '';
    return Card(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 12, 10),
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
                      Text(v.name, style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700, color: maroon)),
                      Text(
                        [if (v.town.isNotEmpty) v.town, if (v.age > 0) t.ageYears(v.age), v.phone].join(' · '),
                        style: const TextStyle(color: muted),
                      ),
                    ],
                  ),
                ),
                DropdownButton<String>(
                  value: statuses.any((s) => s.key == v.status) ? v.status : null,
                  underline: const SizedBox.shrink(),
                  style: const TextStyle(fontSize: 13.5, color: saffronText, fontWeight: FontWeight.w600),
                  items: [for (final s in statuses) DropdownMenuItem(value: s.key, child: Text(s.label))],
                  onChanged: (s) {
                    if (s != null && s != v.status) onStatus(s);
                  },
                ),
              ],
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                for (final i in v.interests)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                    decoration: BoxDecoration(color: sand, borderRadius: BorderRadius.circular(999)),
                    child: Text(i.label, style: const TextStyle(fontSize: 12.5, color: maroon, fontWeight: FontWeight.w600)),
                  ),
              ],
            ),
            if (v.availability.isNotEmpty) ...[
              const SizedBox(height: 6),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(Icons.event_available, size: 16, color: openGreen),
                  const SizedBox(width: 6),
                  Expanded(child: Text(v.availability.map((a) => a.label).join(', '), style: const TextStyle(fontSize: 13.5))),
                ],
              ),
            ],
            if (v.message.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text('“${v.message}”', style: const TextStyle(fontStyle: FontStyle.italic, color: ink)),
            ],
            if (v.note.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text('${t.officeNote}: ${v.note}', style: const TextStyle(color: saffronText, fontSize: 13.5)),
            ],
            const SizedBox(height: 4),
            Row(
              children: [
                Expanded(
                  child: Text(
                    [
                      if (v.signedUp != null) t.signedUpOn(shortDate(lang, v.signedUp!.toLocal())),
                      v.source == 'app' ? t.fromApp : t.fromWebsite,
                    ].join(' · '),
                    style: const TextStyle(fontSize: 12, color: muted),
                  ),
                ),
                IconButton(
                  tooltip: t.officeNote,
                  icon: const Icon(Icons.edit_note, color: muted),
                  onPressed: onNote,
                ),
                if (whatsapp.isNotEmpty)
                  IconButton(
                    tooltip: t.whatsapp,
                    icon: const Icon(Icons.chat_outlined, color: openGreen),
                    onPressed: () => launchUrl(Uri.parse('https://wa.me/$whatsapp'), mode: LaunchMode.externalApplication),
                  ),
                if (digits.isNotEmpty)
                  IconButton(
                    tooltip: t.call,
                    icon: const Icon(Icons.call, color: saffronText),
                    onPressed: () => launchUrl(Uri(scheme: 'tel', path: v.phone.replaceAll(' ', ''))),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
