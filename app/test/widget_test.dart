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
  test('prasad catalogue from the API', () {
    final c = PrasadCatalog.fromJson({
      'items': [
        {'id': 113, 'name': 'उकडीचे मोदक', 'price': 221, 'description': '', 'postable': false, 'available': true, 'image': ''},
        {'id': 116, 'name': 'पंचखाद्य प्रसाद', 'price': '51', 'description': 'x', 'postable': true},
      ],
      'max_qty': 20,
      'pickup': {'from': '2026-12-23', 'to': '2027-01-21', 'note': 'n'},
      'post': {
        'enabled': true,
        'fee': 100,
        'dispatch_days': 3,
        'states': [
          {'code': 'MH', 'name': 'Maharashtra'},
        ],
      },
    });
    expect(c.items, hasLength(2));
    expect(c.items.first.postable, isFalse);
    expect(c.items.last.price, 51);
    expect(c.items.last.available, isTrue);
    expect(c.fee, 100);
    expect(c.states.single.code, 'MH');
  });

  test('prasad receipt: title, postage line and delivery', () {
    final r = Receipt.fromJson({
      'order_id': 120,
      'order_key': 'wc_order_x',
      'number': '120',
      'paid': true,
      'total': 611,
      'items': [
        {'type': 'prasad', 'name': 'Khava Modak', 'qty': 2, 'amount': 360},
        {'type': 'prasad', 'name': 'Prasad Box', 'qty': 1, 'amount': 151},
        {'type': 'fee', 'name': 'Delivery by post', 'qty': 1, 'amount': 100},
      ],
      'prasad': {'fulfil': 'post', 'pickup': '', 'address': 'Plot 7, Jalgaon, 425001', 'done': true, 'tracking': 'EE123456789IN'},
    });
    expect(r.title, '2 × Khava Modak, 1 × Prasad Box');
    expect(r.prasad?.byPost, isTrue);
    expect(r.prasad?.tracking, 'EE123456789IN');
    expect(r.items.where((i) => i.type == 'fee').single.amount, 100);
  });

  test('staff session keeps the prasad and volunteer permissions', () {
    final s = StaffSession.fromLogin('desk', {
      'app_password': 'abcd',
      'profile': {
        'username': 'desk',
        'name': 'Desk',
        'can': {'bookings': false, 'donations': false, 'prasad': true, 'volunteers': false, 'edit': false},
      },
    });
    final back = StaffSession.fromJson(s.toJson());
    expect(back.canPrasad, isTrue);
    expect(back.canVolunteers, isFalse);
    expect(back.appPassword, 'abcd');
  });

  test('volunteer list from the API', () {
    final l = VolunteerList.fromJson({
      'counts': {'new': 1, 'contacted': 2, 'active': 0, 'inactive': 0},
      'statuses': [
        {'key': 'new', 'label': 'New'},
      ],
      'volunteers': [
        {
          'id': 5,
          'name': 'Asha Patil',
          'phone': '9800000003',
          'age': 24,
          'interests': [
            {'key': 'crowd', 'label': 'Crowd care'},
          ],
          'availability': [],
          'status': 'contacted',
          'source': 'app',
          'signed_up': '2026-12-22T09:00:00+05:30',
        },
      ],
    });
    expect(l.counts['contacted'], 2);
    expect(l.volunteers.single.interests.single.key, 'crowd');
    expect(l.volunteers.single.signedUp, isNotNull);
  });
}
