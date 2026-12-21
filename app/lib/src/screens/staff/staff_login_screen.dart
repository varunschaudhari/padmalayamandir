import 'package:flutter/material.dart';

import '../../../l10n/app_localizations.dart';
import '../../api.dart';
import '../../app_state.dart';
import '../../theme.dart';
import '../../widgets.dart';
import 'staff_home_screen.dart';

/// Temple office sign-in with the website account. The app keeps only an
/// application password (in the phone's secure storage), never the real one.
class StaffLoginScreen extends StatefulWidget {
  const StaffLoginScreen({super.key});

  @override
  State<StaffLoginScreen> createState() => _StaffLoginScreenState();
}

class _StaffLoginScreenState extends State<StaffLoginScreen> {
  final _form = GlobalKey<FormState>();
  final _user = TextEditingController();
  final _pass = TextEditingController();
  bool _busy = false;
  bool _hidden = true;

  @override
  void dispose() {
    _user.dispose();
    _pass.dispose();
    super.dispose();
  }

  Future<void> _signIn() async {
    if (!_form.currentState!.validate()) return;
    final state = AppScope.read(context);
    final t = L.of(context);
    setState(() => _busy = true);
    try {
      final session = await state.api.login(_user.text.trim(), _pass.text, 'Android');
      await state.setStaff(session);
      if (!mounted) return;
      await Navigator.of(context).pushReplacement(MaterialPageRoute<void>(builder: (_) => const StaffHomeScreen()));
    } on ApiException catch (e) {
      if (!mounted) return;
      final message = switch (e.code) {
        'login' => t.wrongLogin,
        'no_access' => t.noAccess,
        _ => errorMessage(context, e),
      };
      showMessage(context, message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    String? requiredField(String? v) => (v == null || v.trim().isEmpty) ? t.required : null;
    return Scaffold(
      appBar: AppBar(title: Text(t.templeOffice)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(24),
          children: [
            const Icon(Icons.admin_panel_settings, size: 56, color: saffronText),
            const SizedBox(height: 12),
            Text(t.templeOfficeHint, textAlign: TextAlign.center, style: const TextStyle(color: muted)),
            const SizedBox(height: 24),
            TextFormField(
              controller: _user,
              decoration: InputDecoration(labelText: t.username),
              autofillHints: const [AutofillHints.username],
              validator: requiredField,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _pass,
              obscureText: _hidden,
              decoration: InputDecoration(
                labelText: t.password,
                suffixIcon: IconButton(
                  icon: Icon(_hidden ? Icons.visibility : Icons.visibility_off),
                  onPressed: () => setState(() => _hidden = !_hidden),
                ),
              ),
              autofillHints: const [AutofillHints.password],
              validator: requiredField,
              onFieldSubmitted: (_) => _signIn(),
            ),
            const SizedBox(height: 8),
            Text(t.signInHint, style: const TextStyle(color: muted, fontSize: 13)),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy ? null : _signIn,
              child: _busy
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                  : Text(t.staffSignIn),
            ),
          ],
        ),
      ),
    );
  }
}
