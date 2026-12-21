import 'package:flutter_test/flutter_test.dart';
import 'package:padmalaya_app/src/format.dart';
import 'package:padmalaya_app/src/models.dart';

void main() {
  final timings = Timings.fromJson({
    'open': '05:00',
    'close': '19:30',
    'note': '',
    'aartis': [
      {'name': 'Kakad Aarti', 'time': '05:30'},
      {'name': 'Madhyan Aarti', 'time': '12:00'},
      {'name': 'Sandhya Aarti', 'time': '19:00'},
    ],
  });

  test('darshan state follows the clock', () {
    expect(timings.stateAt(minutesOf('04:59')), 'before');
    expect(timings.stateAt(minutesOf('05:00')), 'open');
    expect(timings.stateAt(minutesOf('19:29')), 'open');
    expect(timings.stateAt(minutesOf('19:30')), 'after');
  });

  test('next aarti', () {
    expect(timings.nextAarti(minutesOf('06:00'))?.name, 'Madhyan Aarti');
    expect(timings.nextAarti(minutesOf('12:00'))?.name, 'Madhyan Aarti');
    expect(timings.nextAarti(minutesOf('19:01')), isNull);
  });

  test('money uses Indian digit grouping', () {
    expect(money(251), '₹251');
    expect(money(100000), '₹1,00,000');
  });

  test('times read like the website', () {
    expect(clock('05:30'), '5:30 AM');
    expect(clock('19:00'), '7:00 PM');
  });

  test('festival from the API', () {
    final f = Festival.fromJson({
      'id': 22,
      'title': 'अंगारकी संकष्टी चतुर्थी',
      'title_en': 'Angarki Sankashti Chaturthi',
      'excerpt': '',
      'date': '2027-06-22',
      'kind': 'sankashti',
      'is_angarki': true,
      'moonrise': '21:51',
    });
    expect(f.isSankashti, isTrue);
    expect(f.isAngarki, isTrue);
    expect(f.day, DateTime(2027, 6, 22));
  });
}
