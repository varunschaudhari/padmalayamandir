import 'package:flutter/material.dart';

import '../app_state.dart';
import '../theme.dart';

/// First launch: choose Marathi or English (changeable later under More).
class LanguageScreen extends StatelessWidget {
  const LanguageScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.read(context);
    return Scaffold(
      backgroundColor: night,
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(28, 40, 28, 28),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Spacer(),
              Center(child: Image.asset('assets/images/logo.png', width: 140, height: 140)),
              const SizedBox(height: 24),
              const Text(
                '॥ श्री गणेशाय नमः ॥',
                textAlign: TextAlign.center,
                style: TextStyle(fontFamily: headingFont, fontSize: 20, color: goldLight),
              ),
              const SizedBox(height: 8),
              const Text(
                'श्री क्षेत्र पद्मालय',
                textAlign: TextAlign.center,
                style: TextStyle(fontFamily: headingFont, fontSize: 40, color: Colors.white, height: 1.2),
              ),
              const SizedBox(height: 6),
              const Text(
                'SHRI KSHETRA PADMALAYA',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 13, letterSpacing: 2, color: Color(0xFFCDBBA5)),
              ),
              const Spacer(),
              const Text(
                'भाषा निवडा · Choose your language',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 16, color: Color(0xFFEFE2CF)),
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () => state.setLang('mr'),
                child: const Text('मराठी', style: TextStyle(fontSize: 20)),
              ),
              const SizedBox(height: 12),
              OutlinedButton(
                style: OutlinedButton.styleFrom(foregroundColor: Colors.white, side: const BorderSide(color: goldLight)),
                onPressed: () => state.setLang('en'),
                child: const Text('English', style: TextStyle(fontSize: 18)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
