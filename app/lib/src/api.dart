import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import 'models.dart';

/// The temple website the app talks to. Builds can point elsewhere with
/// --dart-define=SITE_URL=https://…
const String siteUrl = String.fromEnvironment('SITE_URL', defaultValue: 'https://padmalayamandir.foreverstory.in');

const String mantraUrl = '$siteUrl/wp-content/themes/padmalaya/assets/audio/mantra.mp3';

class ApiException implements Exception {
  const ApiException(this.code, this.message, this.status);

  /// 'network' when the site could not be reached; otherwise the server's code.
  final String code;
  final String message;
  final int status;

  bool get isNetwork => code == 'network';

  @override
  String toString() => message.isEmpty ? code : message;
}

class Api {
  Api({required this.lang, this.staff});

  final String lang;
  final StaffSession? staff;

  static final http.Client _client = http.Client();

  Uri _uri(String path, [Map<String, String>? query]) =>
      Uri.parse('$siteUrl/wp-json/padmalaya/v1$path').replace(queryParameters: {'lang': lang, ...?query});

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (staff != null) 'Authorization': 'Basic ${base64Encode(utf8.encode('${staff!.username}:${staff!.appPassword}'))}',
      };

  Future<dynamic> _send(Future<http.Response> Function() request) async {
    final http.Response res;
    try {
      res = await request().timeout(const Duration(seconds: 25));
    } on Exception {
      throw const ApiException('network', '', 0);
    }
    dynamic data;
    try {
      data = jsonDecode(utf8.decode(res.bodyBytes));
    } on FormatException {
      data = null;
    }
    if (res.statusCode >= 200 && res.statusCode < 300) return data;
    final map = data is Map ? data : const {};
    throw ApiException('${map['code'] ?? 'error'}', '${map['message'] ?? ''}', res.statusCode);
  }

  Future<dynamic> _get(String path, [Map<String, String>? query]) => _send(() => _client.get(_uri(path, query), headers: _headers));

  Future<dynamic> _post(String path, Object body) => _send(() => _client.post(_uri(path), headers: _headers, body: jsonEncode(body)));

  Future<dynamic> _delete(String path) => _send(() => _client.delete(_uri(path), headers: _headers));

  /* ---------- Devotees ---------- */

  Future<AppData> app() async => AppData.fromJson(await _get('/app'));

  Future<List<Festival>> festivals({String kind = '', int limit = 60}) async {
    final list = await _get('/festivals', {'kind': kind, 'limit': '$limit'}) as List;
    return [for (final f in list) Festival.fromJson(f)];
  }

  Future<List<Pooja>> poojas() async {
    final list = await _get('/poojas') as List;
    return [for (final p in list) Pooja.fromJson(p)];
  }

  Future<PoojaDates> poojaDates(int id) async => PoojaDates.fromJson(await _get('/poojas/$id/dates'));

  Future<OrderResult> placeOrder(Map<String, dynamic> body) async => OrderResult.fromJson(await _post('/seva/order', body));

  Future<Receipt> confirm(Map<String, dynamic> body) async => Receipt.fromJson(await _post('/seva/confirm', body));

  Future<Receipt> receipt(int orderId, String orderKey) async =>
      Receipt.fromJson(await _get('/seva/receipt', {'order_id': '$orderId', 'order_key': orderKey}));

  /* ---------- Temple office ---------- */

  Future<StaffSession> login(String username, String password, String device) async =>
      StaffSession.fromLogin(username, await _post('/auth/login', {'username': username, 'password': password, 'device': device}));

  Future<void> logout() async => _post('/auth/logout', const {});

  Future<BookingsDay> bookings(String date) async => BookingsDay.fromJson(await _get('/staff/bookings', {'date': date}));

  Future<bool> setDone(int itemId, bool done) async {
    final res = await _post('/staff/bookings/$itemId', {'done': done});
    return res is Map && res['done'] == true;
  }

  Future<DonationReport> donations(String from, String to) async =>
      DonationReport.fromJson(await _get('/staff/donations', {'from': from, 'to': to}));

  Future<Timings> timings() async => Timings.fromJson(await _get('/staff/timings'));

  Future<Timings> saveTimings(Timings t) async => Timings.fromJson(await _post('/staff/timings', t.toJson()));

  Future<List<Festival>> staffFestivals() async {
    final list = await _get('/staff/festivals') as List;
    return [for (final f in list) Festival.fromJson(f)];
  }

  Future<Festival> saveFestival(Map<String, dynamic> body, {int? id}) async =>
      Festival.fromJson(await _post(id == null ? '/staff/festivals' : '/staff/festivals/$id', body));

  Future<void> deleteFestival(int id) async => _delete('/staff/festivals/$id');
}
