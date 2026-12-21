// Data from the temple website's API (/wp-json/padmalaya/v1).

double _d(dynamic v) => v is num ? v.toDouble() : double.tryParse('$v') ?? 0;
int _i(dynamic v) => v is num ? v.toInt() : int.tryParse('$v') ?? 0;
String _s(dynamic v) => v == null ? '' : '$v';
bool _b(dynamic v) => v == true || v == 1 || v == '1';
Map<String, dynamic> _m(dynamic v) => v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};
List<dynamic> _l(dynamic v) => v is List ? v : const [];

/// "05:30" → 330.
int minutesOf(String hm) {
  final p = hm.split(':');
  if (p.length < 2) return 0;
  return (int.tryParse(p[0]) ?? 0) * 60 + (int.tryParse(p[1]) ?? 0);
}

class Aarti {
  const Aarti(this.name, this.time);
  factory Aarti.fromJson(dynamic j) => Aarti(_s(_m(j)['name']), _s(_m(j)['time']));

  final String name;
  final String time;

  Map<String, dynamic> toJson() => {'name': name, 'time': time};
}

class Timings {
  const Timings({required this.open, required this.close, required this.note, required this.aartis});

  factory Timings.fromJson(dynamic json) {
    final j = _m(json);
    return Timings(
      open: _s(j['open']),
      close: _s(j['close']),
      note: _s(j['note']),
      aartis: [for (final a in _l(j['aartis'])) Aarti.fromJson(a)],
    );
  }

  final String open;
  final String close;
  final String note;
  final List<Aarti> aartis;

  /// 'before' (not open yet today), 'open' or 'after' (closed for the day).
  String stateAt(int nowMinutes) {
    if (nowMinutes < minutesOf(open)) return 'before';
    return nowMinutes < minutesOf(close) ? 'open' : 'after';
  }

  Aarti? nextAarti(int nowMinutes) {
    for (final a in aartis) {
      if (minutesOf(a.time) >= nowMinutes) return a;
    }
    return null;
  }

  Map<String, dynamic> toJson() => {
        'open': open,
        'close': close,
        'note': note,
        'aartis': [for (final a in aartis) a.toJson()],
      };
}

class Festival {
  const Festival({
    required this.id,
    required this.title,
    required this.titleEn,
    required this.excerpt,
    this.excerptEn = '',
    required this.date,
    required this.kind,
    required this.isAngarki,
    required this.moonrise,
  });

  factory Festival.fromJson(dynamic json) {
    final j = _m(json);
    return Festival(
      id: _i(j['id']),
      title: _s(j['title']),
      titleEn: _s(j['title_en']),
      excerpt: _s(j['excerpt']),
      excerptEn: _s(j['excerpt_en']),
      date: _s(j['date']),
      kind: _s(j['kind']),
      isAngarki: _b(j['is_angarki']),
      moonrise: _s(j['moonrise']),
    );
  }

  final int id;
  final String title;
  final String titleEn;
  final String excerpt;
  final String excerptEn; // as stored, for editing
  final String date; // Y-m-d
  final String kind; // sankashti | festival
  final bool isAngarki;
  final String moonrise; // H:i or ''

  DateTime get day => DateTime.parse(date);
  bool get isSankashti => kind == 'sankashti';
}

class Purpose {
  const Purpose(this.value, this.label);
  final String value; // English, as stored
  final String label; // in the app's language
}

class SevaSettings {
  const SevaSettings({required this.amounts, required this.min, required this.max, required this.purposes});

  factory SevaSettings.fromJson(dynamic json) {
    final j = _m(json);
    return SevaSettings(
      amounts: [for (final a in _l(j['amounts'])) _i(a)],
      min: _i(j['min']),
      max: _i(j['max']),
      purposes: [
        for (final p in _l(j['purposes'])) Purpose(_s(_m(p)['value']), _s(_m(p)['label'])),
      ],
    );
  }

  final List<int> amounts;
  final int min;
  final int max;
  final List<Purpose> purposes;
}

class AppData {
  const AppData({
    required this.siteName,
    required this.demo,
    required this.payments,
    required this.timings,
    required this.nextSankashti,
    required this.nextAngarki,
    required this.upcoming,
    required this.liveEmbedUrl,
    required this.liveWatchUrl,
    required this.seva,
    required this.pages,
    required this.calendarFeed,
  });

  factory AppData.fromJson(dynamic json) {
    final j = _m(json);
    final site = _m(j['site']);
    final live = _m(j['live']);
    return AppData(
      siteName: _s(site['name']),
      demo: _b(site['demo']),
      payments: _s(site['payments']),
      timings: Timings.fromJson(j['timings']),
      nextSankashti: j['next_sankashti'] == null ? null : Festival.fromJson(j['next_sankashti']),
      nextAngarki: j['next_angarki'] == null ? null : Festival.fromJson(j['next_angarki']),
      upcoming: [for (final f in _l(j['upcoming'])) Festival.fromJson(f)],
      liveEmbedUrl: _s(live['embed_url']),
      liveWatchUrl: _s(live['watch_url']),
      seva: j['seva'] == null ? null : SevaSettings.fromJson(j['seva']),
      pages: _m(j['pages']).map((k, v) => MapEntry(k, _s(v))),
      calendarFeed: _s(j['calendar_feed']),
    );
  }

  final String siteName;
  final bool demo;
  final String payments; // razorpay | test | none
  final Timings timings;
  final Festival? nextSankashti;
  final Festival? nextAngarki;
  final List<Festival> upcoming;
  final String liveEmbedUrl;
  final String liveWatchUrl;
  final SevaSettings? seva;
  final Map<String, String> pages;
  final String calendarFeed;

  bool get paymentsOn => payments == 'razorpay' || payments == 'test';
}

class Pooja {
  const Pooja({
    required this.id,
    required this.name,
    required this.nameEn,
    required this.price,
    required this.description,
    required this.days,
    required this.dailyLimit,
    required this.image,
  });

  factory Pooja.fromJson(dynamic json) {
    final j = _m(json);
    return Pooja(
      id: _i(j['id']),
      name: _s(j['name']),
      nameEn: _s(j['name_en']),
      price: _d(j['price']),
      description: _s(j['description']),
      days: _s(j['days']),
      dailyLimit: _i(j['daily_limit']),
      image: _s(j['image']),
    );
  }

  final int id;
  final String name;
  final String nameEn;
  final double price;
  final String description;
  final String days; // any | sankashti
  final int dailyLimit;
  final String image;

  bool get sankashtiOnly => days == 'sankashti';
}

class SankashtiDate {
  const SankashtiDate({required this.date, required this.left, required this.isAngarki, required this.moonrise});
  final String date;
  final int? left; // null = no daily limit
  final bool isAngarki;
  final String moonrise;
}

class PoojaDates {
  const PoojaDates({required this.days, required this.dates, required this.from, required this.to, required this.full});

  factory PoojaDates.fromJson(dynamic json) {
    final j = _m(json);
    return PoojaDates(
      days: _s(j['days']),
      dates: [
        for (final d in _l(j['dates']))
          SankashtiDate(
            date: _s(_m(d)['date']),
            left: _m(d)['left'] == null ? null : _i(_m(d)['left']),
            isAngarki: _b(_m(d)['is_angarki']),
            moonrise: _s(_m(d)['moonrise']),
          ),
      ],
      from: _s(j['from']),
      to: _s(j['to']),
      full: {for (final f in _l(j['full'])) _s(f)},
    );
  }

  final String days;
  final List<SankashtiDate> dates;
  final String from;
  final String to;
  final Set<String> full;
}

class OrderResult {
  const OrderResult({required this.orderId, required this.orderKey, required this.amount, required this.payment, this.razorpay});

  factory OrderResult.fromJson(dynamic json) {
    final j = _m(json);
    return OrderResult(
      orderId: _i(j['order_id']),
      orderKey: _s(j['order_key']),
      amount: _d(j['amount']),
      payment: _s(j['payment']),
      razorpay: j['razorpay'] == null ? null : _m(j['razorpay']),
    );
  }

  final int orderId;
  final String orderKey;
  final double amount;
  final String payment;
  final Map<String, dynamic>? razorpay;
}

class ReceiptItem {
  const ReceiptItem({
    required this.type,
    required this.name,
    required this.amount,
    required this.date,
    required this.names,
    required this.gotra,
    required this.sankalp,
    required this.mode,
    required this.purpose,
    required this.onBehalf,
  });

  factory ReceiptItem.fromJson(dynamic json) {
    final j = _m(json);
    return ReceiptItem(
      type: _s(j['type']),
      name: _s(j['name']),
      amount: _d(j['amount']),
      date: _s(j['date']),
      names: _s(j['names']),
      gotra: _s(j['gotra']),
      sankalp: _s(j['sankalp']),
      mode: _s(j['mode']),
      purpose: _s(j['purpose']),
      onBehalf: _s(j['on_behalf']),
    );
  }

  final String type;
  final String name;
  final double amount;
  final String date;
  final String names;
  final String gotra;
  final String sankalp;
  final String mode;
  final String purpose;
  final String onBehalf;
}

class Receipt {
  const Receipt({
    required this.orderId,
    required this.orderKey,
    required this.number,
    required this.paid,
    required this.created,
    required this.total,
    required this.paymentMethod,
    required this.transactionId,
    required this.devotee,
    required this.items,
  });

  factory Receipt.fromJson(dynamic json) {
    final j = _m(json);
    return Receipt(
      orderId: _i(j['order_id']),
      orderKey: _s(j['order_key']),
      number: _s(j['number']),
      paid: _b(j['paid']),
      created: DateTime.tryParse(_s(j['created'])),
      total: _d(j['total']),
      paymentMethod: _s(j['payment_method']),
      transactionId: _s(j['transaction_id']),
      devotee: _s(j['devotee']),
      items: [for (final i in _l(j['items'])) ReceiptItem.fromJson(i)],
    );
  }

  final int orderId;
  final String orderKey;
  final String number;
  final bool paid;
  final DateTime? created;
  final double total;
  final String paymentMethod;
  final String transactionId;
  final String devotee;
  final List<ReceiptItem> items;

  String get title => items.isEmpty ? '' : items.first.name;
}

/// A receipt remembered on this phone, so devotees can find it again.
class SavedReceipt {
  const SavedReceipt({required this.orderId, required this.orderKey, required this.number, required this.title, required this.total, required this.created});

  factory SavedReceipt.fromReceipt(Receipt r) => SavedReceipt(
        orderId: r.orderId,
        orderKey: r.orderKey,
        number: r.number,
        title: r.title,
        total: r.total,
        created: (r.created ?? DateTime.now()).toIso8601String(),
      );

  factory SavedReceipt.fromJson(dynamic json) {
    final j = _m(json);
    return SavedReceipt(
      orderId: _i(j['order_id']),
      orderKey: _s(j['order_key']),
      number: _s(j['number']),
      title: _s(j['title']),
      total: _d(j['total']),
      created: _s(j['created']),
    );
  }

  final int orderId;
  final String orderKey;
  final String number;
  final String title;
  final double total;
  final String created;

  Map<String, dynamic> toJson() => {
        'order_id': orderId,
        'order_key': orderKey,
        'number': number,
        'title': title,
        'total': total,
        'created': created,
      };
}

/// The devotee's own details, remembered on the phone for the next offering.
class Devotee {
  const Devotee({this.firstName = '', this.lastName = '', this.phone = '', this.email = '', this.city = ''});

  factory Devotee.fromJson(dynamic json) {
    final j = _m(json);
    return Devotee(
      firstName: _s(j['first_name']),
      lastName: _s(j['last_name']),
      phone: _s(j['phone']),
      email: _s(j['email']),
      city: _s(j['city']),
    );
  }

  final String firstName;
  final String lastName;
  final String phone;
  final String email;
  final String city;

  Map<String, dynamic> toJson() => {
        'first_name': firstName,
        'last_name': lastName,
        'phone': phone,
        'email': email,
        'city': city,
      };
}

/* ---------- Temple office ---------- */

class StaffSession {
  const StaffSession({
    required this.username,
    required this.appPassword,
    required this.name,
    required this.canBookings,
    required this.canDonations,
    required this.canEdit,
  });

  factory StaffSession.fromLogin(String username, dynamic json) {
    final j = _m(json);
    final p = _m(j['profile']);
    final can = _m(p['can']);
    return StaffSession(
      username: _s(p['username']).isEmpty ? username : _s(p['username']),
      appPassword: _s(j['app_password']),
      name: _s(p['name']),
      canBookings: _b(can['bookings']),
      canDonations: _b(can['donations']),
      canEdit: _b(can['edit']),
    );
  }

  factory StaffSession.fromJson(dynamic json) {
    final j = _m(json);
    return StaffSession(
      username: _s(j['username']),
      appPassword: _s(j['app_password']),
      name: _s(j['name']),
      canBookings: _b(j['can_bookings']),
      canDonations: _b(j['can_donations']),
      canEdit: _b(j['can_edit']),
    );
  }

  final String username;
  final String appPassword;
  final String name;
  final bool canBookings;
  final bool canDonations;
  final bool canEdit;

  Map<String, dynamic> toJson() => {
        'username': username,
        'app_password': appPassword,
        'name': name,
        'can_bookings': canBookings,
        'can_donations': canDonations,
        'can_edit': canEdit,
      };
}

class BookingDay {
  const BookingDay(this.date, this.count);
  final String date;
  final int count;
}

class Booking {
  const Booking({
    required this.itemId,
    required this.pooja,
    required this.names,
    required this.gotra,
    required this.sankalp,
    required this.mode,
    required this.devotee,
    required this.phone,
    required this.receipt,
    required this.done,
  });

  factory Booking.fromJson(dynamic json) {
    final j = _m(json);
    return Booking(
      itemId: _i(j['item_id']),
      pooja: _s(j['pooja']),
      names: _s(j['names']),
      gotra: _s(j['gotra']),
      sankalp: _s(j['sankalp']),
      mode: _s(j['mode']),
      devotee: _s(j['devotee']),
      phone: _s(j['phone']),
      receipt: _s(j['receipt']),
      done: _b(j['done']),
    );
  }

  final int itemId;
  final String pooja;
  final String names;
  final String gotra;
  final String sankalp;
  final String mode;
  final String devotee;
  final String phone;
  final String receipt;
  final bool done;

  Booking copyWith({bool? done}) => Booking(
        itemId: itemId,
        pooja: pooja,
        names: names,
        gotra: gotra,
        sankalp: sankalp,
        mode: mode,
        devotee: devotee,
        phone: phone,
        receipt: receipt,
        done: done ?? this.done,
      );
}

class BookingsDay {
  const BookingsDay({required this.date, required this.days, required this.bookings});

  factory BookingsDay.fromJson(dynamic json) {
    final j = _m(json);
    return BookingsDay(
      date: _s(j['date']),
      days: [for (final d in _l(j['days'])) BookingDay(_s(_m(d)['date']), _i(_m(d)['count']))],
      bookings: [for (final b in _l(j['bookings'])) Booking.fromJson(b)],
    );
  }

  final String date;
  final List<BookingDay> days;
  final List<Booking> bookings;
}

class DonationRow {
  const DonationRow({
    required this.date,
    required this.receipt,
    required this.donor,
    required this.onBehalf,
    required this.phone,
    required this.purpose,
    required this.amount,
  });

  factory DonationRow.fromJson(dynamic json) {
    final j = _m(json);
    return DonationRow(
      date: _s(j['date']),
      receipt: _s(j['receipt']),
      donor: _s(j['donor']),
      onBehalf: _s(j['on_behalf']),
      phone: _s(j['phone']),
      purpose: _s(j['purpose']),
      amount: _d(j['amount']),
    );
  }

  final String date;
  final String receipt;
  final String donor;
  final String onBehalf;
  final String phone;
  final String purpose;
  final double amount;
}

class DonationReport {
  const DonationReport({required this.from, required this.to, required this.total, required this.count, required this.byPurpose, required this.donations});

  factory DonationReport.fromJson(dynamic json) {
    final j = _m(json);
    return DonationReport(
      from: _s(j['from']),
      to: _s(j['to']),
      total: _d(j['total']),
      count: _i(j['count']),
      byPurpose: [for (final p in _l(j['by_purpose'])) MapEntry(_s(_m(p)['purpose']), _d(_m(p)['amount']))],
      donations: [for (final d in _l(j['donations'])) DonationRow.fromJson(d)],
    );
  }

  final String from;
  final String to;
  final double total;
  final int count;
  final List<MapEntry<String, double>> byPurpose;
  final List<DonationRow> donations;
}
