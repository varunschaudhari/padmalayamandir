import 'package:flutter/material.dart';

import '../l10n/app_localizations.dart';
import 'api.dart';
import 'models.dart';
import 'theme.dart';

/// A localized message for a failed request.
String errorMessage(BuildContext context, Object error) {
  final t = L.of(context);
  if (error is ApiException) {
    if (error.isNetwork) return t.errorNetwork;
    if (error.code == 'too_many') return t.tooMany;
    if (error.message.isNotEmpty) return error.message;
  }
  return t.errorGeneric;
}

void showMessage(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}

/// Loads [future] and shows a spinner, an error with "Try again", or [builder].
class Loader<T> extends StatelessWidget {
  const Loader({super.key, required this.future, required this.builder, required this.onRetry});

  final Future<T> future;
  final Widget Function(BuildContext context, T data) builder;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<T>(
      future: future,
      builder: (context, snap) {
        if (snap.connectionState != ConnectionState.done) {
          return const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()));
        }
        if (snap.hasError) {
          return ErrorPanel(message: errorMessage(context, snap.error!), onRetry: onRetry);
        }
        return builder(context, snap.data as T);
      },
    );
  }
}

class ErrorPanel extends StatelessWidget {
  const ErrorPanel({super.key, required this.message, required this.onRetry});

  final String message;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(32),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.cloud_off_outlined, size: 48, color: muted),
            const SizedBox(height: 12),
            Text(message, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodyLarge),
            const SizedBox(height: 16),
            OutlinedButton(onPressed: onRetry, child: Text(L.of(context).retry)),
          ],
        ),
      ),
    );
  }
}

/// Small saffron label above a heading ("आजचे दर्शन").
class Kicker extends StatelessWidget {
  const Kicker(this.text, {super.key, this.color = saffronText});

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(width: 22, height: 1.5, color: gold),
        const SizedBox(width: 8),
        Flexible(
          child: Text(text, style: TextStyle(color: color, fontWeight: FontWeight.w700, fontSize: 14, letterSpacing: 0.3)),
        ),
      ],
    );
  }
}

/// A card with a kicker, a large line and optional detail lines.
class InfoCard extends StatelessWidget {
  const InfoCard({super.key, required this.kicker, required this.title, this.lines = const [], this.leading, this.onTap});

  final String kicker;
  final String title;
  final List<Widget> lines;
  final Widget? leading;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 18, 20, 18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Kicker(kicker),
              const SizedBox(height: 8),
              Row(
                children: [
                  if (leading != null) ...[leading!, const SizedBox(width: 8)],
                  Expanded(child: Text(title, style: Theme.of(context).textTheme.titleLarge)),
                ],
              ),
              if (lines.isNotEmpty) ...[const SizedBox(height: 6), ...lines],
            ],
          ),
        ),
      ),
    );
  }
}

class StatusDot extends StatelessWidget {
  const StatusDot({super.key, required this.open});

  final bool open;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 12,
      height: 12,
      decoration: BoxDecoration(
        color: open ? openGreen : muted.withValues(alpha: 0.5),
        shape: BoxShape.circle,
        boxShadow: open ? [BoxShadow(color: openGreen.withValues(alpha: 0.35), blurRadius: 0, spreadRadius: 4)] : null,
      ),
    );
  }
}

/// The demo notice shown while the site is a proposal.
class DemoNote extends StatelessWidget {
  const DemoNote({super.key});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      decoration: BoxDecoration(color: night, borderRadius: BorderRadius.circular(14)),
      child: Text(L.of(context).demoNote, style: const TextStyle(color: Colors.white, fontSize: 13.5, height: 1.4)),
    );
  }
}

/// Name, surname, mobile, email and city, prefilled from the last offering.
class DevoteeFields extends StatefulWidget {
  const DevoteeFields({super.key, required this.initial});

  final Devotee initial;

  @override
  State<DevoteeFields> createState() => DevoteeFieldsState();
}

class DevoteeFieldsState extends State<DevoteeFields> {
  late final TextEditingController first = TextEditingController(text: widget.initial.firstName);
  late final TextEditingController last = TextEditingController(text: widget.initial.lastName);
  late final TextEditingController phone = TextEditingController(text: widget.initial.phone);
  late final TextEditingController email = TextEditingController(text: widget.initial.email);
  late final TextEditingController city = TextEditingController(text: widget.initial.city);

  Devotee get value => Devotee(
        firstName: first.text.trim(),
        lastName: last.text.trim(),
        phone: phone.text.trim(),
        email: email.text.trim(),
        city: city.text.trim(),
      );

  @override
  void dispose() {
    for (final c in [first, last, phone, email, city]) {
      c.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final t = L.of(context);
    String? requiredField(String? v) => (v == null || v.trim().isEmpty) ? t.required : null;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(t.yourDetails, style: Theme.of(context).textTheme.titleLarge),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: TextFormField(
                controller: first,
                decoration: InputDecoration(labelText: t.firstName),
                textCapitalization: TextCapitalization.words,
                validator: requiredField,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: TextFormField(
                controller: last,
                decoration: InputDecoration(labelText: t.lastName),
                textCapitalization: TextCapitalization.words,
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        TextFormField(
          controller: phone,
          decoration: InputDecoration(labelText: t.phone, prefixText: '+91 '),
          keyboardType: TextInputType.phone,
          validator: (v) => (v ?? '').replaceAll(RegExp(r'\D'), '').length < 10 ? t.phoneInvalid : null,
        ),
        const SizedBox(height: 12),
        TextFormField(
          controller: email,
          decoration: InputDecoration(labelText: t.email),
          keyboardType: TextInputType.emailAddress,
        ),
        const SizedBox(height: 12),
        TextFormField(
          controller: city,
          decoration: InputDecoration(labelText: t.city),
          textCapitalization: TextCapitalization.words,
        ),
      ],
    );
  }
}
