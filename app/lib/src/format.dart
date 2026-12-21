import 'package:intl/intl.dart';

/// The temple keeps India time, wherever the phone is.
DateTime istNow() => DateTime.now().toUtc().add(const Duration(hours: 5, minutes: 30));

int istMinutes() {
  final n = istNow();
  return n.hour * 60 + n.minute;
}

DateTime istToday() {
  final n = istNow();
  return DateTime(n.year, n.month, n.day);
}

String ymd(DateTime d) => DateFormat('yyyy-MM-dd').format(d);

DateTime parseYmd(String s) => DateTime.tryParse(s) ?? istToday();

/// Whole days from today (India time) to [day].
int daysUntil(DateTime day) => DateTime(day.year, day.month, day.day).difference(istToday()).inDays;

/// "Saturday, 26 December 2026" / "शनिवार, 26 डिसेंबर 2026"
String longDate(String lang, DateTime d) => DateFormat('EEEE, d MMMM y', lang).format(d);

/// "Sat, 26 Dec"
String shortDate(String lang, DateTime d) => DateFormat('EEE, d MMM', lang).format(d);

String dayName(String lang, DateTime d) => DateFormat('EEEE', lang).format(d);

String monthYear(String lang, DateTime d) => DateFormat('MMMM y', lang).format(d);

String monthShort(String lang, DateTime d) => DateFormat('MMM', lang).format(d);

/// "05:30" → "5:30 AM" (the website shows times this way in both languages).
String clock(String hm) {
  final parts = hm.split(':');
  if (parts.length < 2) return hm;
  final t = DateTime(2000, 1, 1, int.tryParse(parts[0]) ?? 0, int.tryParse(parts[1]) ?? 0);
  // Recent CLDR data puts a narrow no-break space before AM/PM; use a plain one.
  return DateFormat.jm('en_US').format(t).replaceAll(RegExp('[\u202F\u00A0]'), ' ');
}

/// ₹1,00,000 (Indian digit grouping, no paise).
String money(num v) => NumberFormat.currency(locale: 'en_IN', symbol: '₹', decimalDigits: 0).format(v);
