import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../l10n/app_localizations.dart';
import '../app_state.dart';
import '../data.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';

/// Volunteer signup. The temple office sees it on the website and in the
/// app's Temple office, and calls the volunteer to plan their seva.
class VolunteerScreen extends StatefulWidget {
  const VolunteerScreen({super.key});

  @override
  State<VolunteerScreen> createState() => _VolunteerScreenState();
}

class _VolunteerScreenState extends State<VolunteerScreen> {
  Future<VolunteerOptions>? _future;
  final _form = GlobalKey<FormState>();
  late final TextEditingController _name;
  late final TextEditingController _phone;
  late final TextEditingController _town;
  late final TextEditingController _email;
  final _age = TextEditingController();
  final _message = TextEditingController();
  final Set<String> _interests = {};
  final Set<String> _availability = {};
  bool _consent = false;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    // Prefilled from the devotee's last offering on this phone.
    final me = AppScope.read(context).devotee;
    _name = TextEditingController(text: [me.firstName, me.lastName].where((s) => s.isNotEmpty).join(' '));
    _phone = TextEditingController(text: me.phone);
    _town = TextEditingController(text: me.city);
    _email = TextEditingController(text: me.email);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _future ??= DataCache.instance.volunteerOptions(AppScope.read(context).api);
  }

  @override
  void dispose() {
    for (final c in [_name, _phone, _town, _email, _age, _message]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    final t = L.of(context);
    if (!_form.currentState!.validate()) return;
    final problem = _interests.isEmpty
        ? t.vChooseHelp
        : _availability.isEmpty
            ? t.vChooseWhen
            : !_consent
                ? t.vConsentNeeded
                : null;
    if (problem != null) {
      showMessage(context, problem);
      return;
    }
    setState(() => _sending = true);
    try {
      final (title, message) = await AppScope.read(context).api.volunteerSignup({
        'name': _name.text.trim(),
        'phone': _phone.text.trim(),
        'town': _town.text.trim(),
        'email': _email.text.trim(),
        'age': int.tryParse(_age.text.trim()) ?? 0,
        'interests': _interests.toList(),
        'availability': _availability.toList(),
        'message': _message.text.trim(),
        'consent': _consent,
      });
      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          icon: const Icon(Icons.favorite, color: saffron, size: 36),
          title: Text(title),
          content: Text(message),
          actions: [FilledButton(onPressed: () => Navigator.of(dialogContext).pop(), child: Text(t.vDone))],
        ),
      );
      if (mounted) Navigator.of(context).pop();
    } on Exception catch (e) {
      if (mounted) showMessage(context, errorMessage(context, e));
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    String? requiredField(String? v) => (v == null || v.trim().isEmpty) ? t.required : null;
    return Scaffold(
      appBar: AppBar(title: Text(t.volunteerTitle)),
      body: Loader<VolunteerOptions>(
        future: _future!,
        onRetry: () => setState(() => _future = DataCache.instance.volunteerOptions(AppScope.read(context).api, refresh: true)),
        builder: (context, options) => Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
            children: [
              Text(t.volunteerIntro, style: const TextStyle(color: muted, fontSize: 15)),
              const SizedBox(height: 20),
              TextFormField(
                controller: _name,
                decoration: InputDecoration(labelText: t.vName),
                textCapitalization: TextCapitalization.words,
                validator: requiredField,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _phone,
                decoration: InputDecoration(labelText: t.phone, prefixText: '+91 '),
                keyboardType: TextInputType.phone,
                validator: (v) => (v ?? '').replaceAll(RegExp(r'\D'), '').length < 10 ? t.phoneInvalid : null,
              ),
              const SizedBox(height: 12),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    flex: 3,
                    child: TextFormField(controller: _town, decoration: InputDecoration(labelText: t.vTown), textCapitalization: TextCapitalization.words),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: TextFormField(
                      controller: _age,
                      decoration: InputDecoration(labelText: t.vAge),
                      keyboardType: TextInputType.number,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(3)],
                      validator: (v) {
                        final n = int.tryParse(v ?? '');
                        return n != null && (n < 14 || n > 100) ? t.vAgeInvalid : null;
                      },
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              TextFormField(controller: _email, decoration: InputDecoration(labelText: t.vEmail), keyboardType: TextInputType.emailAddress),
              const SizedBox(height: 24),
              Text(t.vHelp, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              _Chips(options: options.interests, selected: _interests, onChanged: () => setState(() {})),
              const SizedBox(height: 20),
              Text(t.vWhen, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              _Chips(options: options.availability, selected: _availability, onChanged: () => setState(() {})),
              const SizedBox(height: 20),
              TextFormField(
                controller: _message,
                decoration: InputDecoration(labelText: t.vMessage, hintText: t.vMessageHint),
                minLines: 2,
                maxLines: 4,
                maxLength: 600,
              ),
              const SizedBox(height: 8),
              Container(
                decoration: BoxDecoration(color: ivory, borderRadius: BorderRadius.circular(14), border: Border.all(color: line)),
                child: CheckboxListTile(
                  value: _consent,
                  onChanged: (v) => setState(() => _consent = v ?? false),
                  title: Text(t.vConsent, style: const TextStyle(fontSize: 14.5)),
                  controlAffinity: ListTileControlAffinity.leading,
                  activeColor: saffron,
                ),
              ),
              const SizedBox(height: 20),
              FilledButton(
                onPressed: _sending ? null : _submit,
                child: _sending
                    ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                    : Text(t.vSubmit),
              ),
              const SizedBox(height: 10),
              Text(t.vPrivacy, textAlign: TextAlign.center, style: const TextStyle(color: muted, fontSize: 13)),
            ],
          ),
        ),
      ),
    );
  }
}

class _Chips extends StatelessWidget {
  const _Chips({required this.options, required this.selected, required this.onChanged});

  final List<Choice> options;
  final Set<String> selected;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context) {
    return Wrap(
      spacing: 8,
      runSpacing: 8,
      children: [
        for (final o in options)
          FilterChip(
            label: Text(o.label),
            selected: selected.contains(o.key),
            selectedColor: saffron.withValues(alpha: 0.16),
            checkmarkColor: saffronText,
            onSelected: (on) {
              on ? selected.add(o.key) : selected.remove(o.key);
              onChanged();
            },
          ),
      ],
    );
  }
}
