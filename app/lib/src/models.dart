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
    this.qty = 1,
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
      qty: j['qty'] == null ? 1 : _i(j['qty']),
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

  final String type; // donation | pooja | prasad | fee
  final String name;
  final int qty;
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
    this.prasad,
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
      prasad: j['prasad'] == null ? null : PrasadDelivery.fromJson(j['prasad']),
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
  final PrasadDelivery? prasad;

  String get title {
    final lines = items.where((i) => i.type != 'fee').toList();
    if (lines.isEmpty) return '';
    if (lines.first.type == 'prasad') return lines.map((i) => '${i.qty} × ${i.name}').join(', ');
    return lines.first.name;
  }
}

/// How a prasad order reaches the devotee, as the receipt shows it.
class PrasadDelivery {
  const PrasadDelivery({required this.fulfil, required this.pickup, required this.address, required this.done, required this.tracking});

  factory PrasadDelivery.fromJson(dynamic json) {
    final j = _m(json);
    return PrasadDelivery(
      fulfil: _s(j['fulfil']),
      pickup: _s(j['pickup']),
      address: _s(j['address']),
      done: _b(j['done']),
      tracking: _s(j['tracking']),
    );
  }

  final String fulfil; // pickup | post
  final String pickup; // Y-m-d
  final String address;
  final bool done; // handed over / posted
  final String tracking;

  bool get byPost => fulfil == 'post';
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
    this.canPrasad = false,
    this.canVolunteers = false,
  });

  factory StaffSession.fromLogin(String username, dynamic json) {
    final j = _m(json);
    return StaffSession.fromProfile(username, _s(j['app_password']), j['profile']);
  }

  /// [profile] as /auth/login and /auth/me return it.
  factory StaffSession.fromProfile(String username, String appPassword, dynamic profile) {
    final p = _m(profile);
    final can = _m(p['can']);
    return StaffSession(
      username: _s(p['username']).isEmpty ? username : _s(p['username']),
      appPassword: appPassword,
      name: _s(p['name']),
      canBookings: _b(can['bookings']),
      canDonations: _b(can['donations']),
      canEdit: _b(can['edit']),
      canPrasad: _b(can['prasad']),
      canVolunteers: _b(can['volunteers']),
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
      canPrasad: _b(j['can_prasad']),
      canVolunteers: _b(j['can_volunteers']),
    );
  }

  final String username;
  final String appPassword;
  final String name;
  final bool canBookings;
  final bool canDonations;
  final bool canEdit;
  final bool canPrasad;
  final bool canVolunteers;

  Map<String, dynamic> toJson() => {
        'username': username,
        'app_password': appPassword,
        'name': name,
        'can_bookings': canBookings,
        'can_donations': canDonations,
        'can_edit': canEdit,
        'can_prasad': canPrasad,
        'can_volunteers': canVolunteers,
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

/* ---------- Prasad ---------- */

class PrasadItem {
  const PrasadItem({
    required this.id,
    required this.name,
    required this.price,
    required this.description,
    required this.postable,
    required this.available,
    required this.image,
  });

  factory PrasadItem.fromJson(dynamic json) {
    final j = _m(json);
    return PrasadItem(
      id: _i(j['id']),
      name: _s(j['name']),
      price: _d(j['price']),
      description: _s(j['description']),
      postable: _b(j['postable']),
      available: j['available'] == null || _b(j['available']),
      image: _s(j['image']),
    );
  }

  final int id;
  final String name;
  final double price;
  final String description;
  final bool postable; // false = made fresh, collect at the temple only
  final bool available;
  final String image;
}

class IndianState {
  const IndianState(this.code, this.name);
  final String code;
  final String name;
}

class PrasadCatalog {
  const PrasadCatalog({
    required this.items,
    required this.maxQty,
    required this.pickupFrom,
    required this.pickupTo,
    required this.pickupNote,
    required this.postEnabled,
    required this.fee,
    required this.dispatchDays,
    required this.states,
  });

  factory PrasadCatalog.fromJson(dynamic json) {
    final j = _m(json);
    final pickup = _m(j['pickup']);
    final post = _m(j['post']);
    return PrasadCatalog(
      items: [for (final i in _l(j['items'])) PrasadItem.fromJson(i)],
      maxQty: j['max_qty'] == null ? 20 : _i(j['max_qty']),
      pickupFrom: _s(pickup['from']),
      pickupTo: _s(pickup['to']),
      pickupNote: _s(pickup['note']),
      postEnabled: _b(post['enabled']),
      fee: _d(post['fee']),
      dispatchDays: _i(post['dispatch_days']),
      states: [for (final s in _l(post['states'])) IndianState(_s(_m(s)['code']), _s(_m(s)['name']))],
    );
  }

  final List<PrasadItem> items;
  final int maxQty;
  final String pickupFrom;
  final String pickupTo;
  final String pickupNote;
  final bool postEnabled;
  final double fee;
  final int dispatchDays;
  final List<IndianState> states;
}

/* ---------- Volunteers ---------- */

/// A choice with a stored key and a label in the app's language.
class Choice {
  const Choice(this.key, this.label);

  factory Choice.fromJson(dynamic json) => Choice(_s(_m(json)['key']), _s(_m(json)['label']));

  final String key;
  final String label;
}

class VolunteerOptions {
  const VolunteerOptions({required this.interests, required this.availability});

  factory VolunteerOptions.fromJson(dynamic json) {
    final j = _m(json);
    return VolunteerOptions(
      interests: [for (final c in _l(j['interests'])) Choice.fromJson(c)],
      availability: [for (final c in _l(j['availability'])) Choice.fromJson(c)],
    );
  }

  final List<Choice> interests;
  final List<Choice> availability;
}

/* ---------- Temple office: prasad and volunteers ---------- */

class PrasadLine {
  const PrasadLine(this.name, this.qty);
  final String name;
  final int qty;
}

List<PrasadLine> _lines(dynamic v) => [for (final l in _l(v)) PrasadLine(_s(_m(l)['name']), _i(_m(l)['qty']))];

class PrasadOrder {
  const PrasadOrder({
    required this.orderId,
    required this.receipt,
    required this.devotee,
    required this.phone,
    required this.fulfil,
    required this.pickup,
    required this.address,
    required this.items,
    required this.total,
    required this.note,
    required this.done,
    required this.doneAt,
    required this.tracking,
    required this.ordered,
  });

  factory PrasadOrder.fromJson(dynamic json) {
    final j = _m(json);
    return PrasadOrder(
      orderId: _i(j['order_id']),
      receipt: _s(j['receipt']),
      devotee: _s(j['devotee']),
      phone: _s(j['phone']),
      fulfil: _s(j['fulfil']),
      pickup: _s(j['pickup']),
      address: _s(j['address']),
      items: _lines(j['items']),
      total: _d(j['total']),
      note: _s(j['note']),
      done: _b(j['done']),
      doneAt: DateTime.tryParse(_s(j['done_at'])),
      tracking: _s(j['tracking']),
      ordered: DateTime.tryParse(_s(j['ordered'])),
    );
  }

  final int orderId;
  final String receipt;
  final String devotee;
  final String phone;
  final String fulfil;
  final String pickup;
  final String address;
  final List<PrasadLine> items;
  final double total;
  final String note;
  final bool done;
  final DateTime? doneAt;
  final String tracking;
  final DateTime? ordered;

  bool get byPost => fulfil == 'post';
}

class PrasadBoard {
  const PrasadBoard({
    required this.date,
    required this.days,
    required this.pickups,
    required this.totals,
    required this.pending,
    required this.pendingTotals,
    required this.sent,
  });

  factory PrasadBoard.fromJson(dynamic json) {
    final j = _m(json);
    final post = _m(j['post']);
    return PrasadBoard(
      date: _s(j['date']),
      days: [for (final d in _l(j['days'])) BookingDay(_s(_m(d)['date']), _i(_m(d)['count']))],
      pickups: [for (final o in _l(j['pickups'])) PrasadOrder.fromJson(o)],
      totals: _lines(j['totals']),
      pending: [for (final o in _l(post['pending'])) PrasadOrder.fromJson(o)],
      pendingTotals: _lines(post['totals']),
      sent: [for (final o in _l(post['sent'])) PrasadOrder.fromJson(o)],
    );
  }

  final String date;
  final List<BookingDay> days;
  final List<PrasadOrder> pickups;
  final List<PrasadLine> totals;
  final List<PrasadOrder> pending;
  final List<PrasadLine> pendingTotals;
  final List<PrasadOrder> sent;
}

class Volunteer {
  const Volunteer({
    required this.id,
    required this.name,
    required this.phone,
    required this.email,
    required this.town,
    required this.age,
    required this.interests,
    required this.availability,
    required this.message,
    required this.status,
    required this.note,
    required this.source,
    required this.signedUp,
  });

  factory Volunteer.fromJson(dynamic json) {
    final j = _m(json);
    return Volunteer(
      id: _i(j['id']),
      name: _s(j['name']),
      phone: _s(j['phone']),
      email: _s(j['email']),
      town: _s(j['town']),
      age: _i(j['age']),
      interests: [for (final c in _l(j['interests'])) Choice.fromJson(c)],
      availability: [for (final c in _l(j['availability'])) Choice.fromJson(c)],
      message: _s(j['message']),
      status: _s(j['status']),
      note: _s(j['note']),
      source: _s(j['source']),
      signedUp: DateTime.tryParse(_s(j['signed_up'])),
    );
  }

  final int id;
  final String name;
  final String phone;
  final String email;
  final String town;
  final int age;
  final List<Choice> interests;
  final List<Choice> availability;
  final String message;
  final String status; // new | contacted | active | inactive
  final String note;
  final String source; // website | app
  final DateTime? signedUp;
}

class VolunteerList {
  const VolunteerList({required this.counts, required this.statuses, required this.volunteers});

  factory VolunteerList.fromJson(dynamic json) {
    final j = _m(json);
    return VolunteerList(
      counts: {for (final e in _m(j['counts']).entries) e.key: _i(e.value)},
      statuses: [for (final c in _l(j['statuses'])) Choice.fromJson(c)],
      volunteers: [for (final v in _l(j['volunteers'])) Volunteer.fromJson(v)],
    );
  }

  final Map<String, int> counts;
  final List<Choice> statuses;
  final List<Volunteer> volunteers;
}
