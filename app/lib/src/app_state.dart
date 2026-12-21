import 'dart:convert';

import 'package:flutter/widgets.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'models.dart';

/// App-wide settings and the temple office session. Settings live in
/// SharedPreferences; the staff password lives in the secure keystore.
class AppState extends ChangeNotifier {
  AppState._(this._prefs, this._staff);

  final SharedPreferences _prefs;
  StaffSession? _staff;

  static const FlutterSecureStorage _secure = FlutterSecureStorage();

  static Future<AppState> load() async {
    final prefs = await SharedPreferences.getInstance();
    StaffSession? staff;
    try {
      final raw = await _secure.read(key: 'staff');
      if (raw != null) staff = StaffSession.fromJson(jsonDecode(raw));
    } on Exception {
      staff = null;
    }
    return AppState._(prefs, staff);
  }

  /* ---------- Language ---------- */

  /// 'mr' or 'en'. Marathi until the devotee chooses.
  String get lang => _prefs.getString('lang') ?? 'mr';
  bool get languageChosen => _prefs.getString('lang') != null;

  Future<void> setLang(String value) async {
    await _prefs.setString('lang', value);
    notifyListeners();
  }

  /* ---------- Mantra and reminders ---------- */

  bool get mantraAutoplay => _prefs.getBool('mantra_autoplay') ?? true;

  Future<void> setMantraAutoplay(bool value) async {
    await _prefs.setBool('mantra_autoplay', value);
    notifyListeners();
  }

  bool get reminders => _prefs.getBool('reminders') ?? false;

  Future<void> setReminders(bool value) async {
    await _prefs.setBool('reminders', value);
    notifyListeners();
  }

  /* ---------- Devotee details and receipts ---------- */

  Devotee get devotee {
    final raw = _prefs.getString('devotee');
    return raw == null ? const Devotee() : Devotee.fromJson(jsonDecode(raw));
  }

  Future<void> saveDevotee(Devotee d) => _prefs.setString('devotee', jsonEncode(d.toJson()));

  List<SavedReceipt> get receipts {
    final raw = _prefs.getString('receipts');
    if (raw == null) return const [];
    return [for (final r in jsonDecode(raw) as List) SavedReceipt.fromJson(r)];
  }

  Future<void> addReceipt(Receipt r) async {
    final list = [SavedReceipt.fromReceipt(r), ...receipts.where((s) => s.orderId != r.orderId)];
    await _prefs.setString('receipts', jsonEncode([for (final s in list.take(100)) s.toJson()]));
    notifyListeners();
  }

  /* ---------- Temple office ---------- */

  StaffSession? get staff => _staff;

  Future<void> setStaff(StaffSession? session) async {
    _staff = session;
    if (session == null) {
      await _secure.delete(key: 'staff');
    } else {
      await _secure.write(key: 'staff', value: jsonEncode(session.toJson()));
    }
    notifyListeners();
  }

  /// API client in the current language, signed in when staff are.
  Api get api => Api(lang: lang, staff: _staff);
}

class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  /// Rebuilds the caller when settings change.
  static AppState of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;

  /// For callbacks: no rebuild dependency.
  static AppState read(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
