import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:padmalaya_app/src/api.dart';

void main() {
  test('a read whose connection drops is tried once more', () async {
    var calls = 0;
    final client = MockClient((request) async {
      calls++;
      if (calls == 1) throw http.ClientException('Connection closed before full header was received');
      return http.Response('[]', 200, headers: {'content-type': 'application/json'});
    });
    final poojas = await Api(lang: 'en', client: client).poojas();
    expect(poojas, isEmpty);
    expect(calls, 2);
  });

  test('a read that fails twice reports a network error', () async {
    var calls = 0;
    final client = MockClient((request) async {
      calls++;
      throw http.ClientException('Connection reset by peer');
    });
    await expectLater(
      Api(lang: 'en', client: client).poojas(),
      throwsA(isA<ApiException>().having((e) => e.isNetwork, 'isNetwork', true)),
    );
    expect(calls, 2);
  });

  test('a form submission is never sent twice', () async {
    var calls = 0;
    final client = MockClient((request) async {
      calls++;
      throw http.ClientException('Connection closed before full header was received');
    });
    await expectLater(
      Api(lang: 'en', client: client).volunteerSignup({'name': 'Test'}),
      throwsA(isA<ApiException>().having((e) => e.isNetwork, 'isNetwork', true)),
    );
    expect(calls, 1);
  });

  test('server errors are not retried and keep their message', () async {
    var calls = 0;
    final client = MockClient((request) async {
      calls++;
      return http.Response('{"code":"too_many","message":"Please wait"}', 429, headers: {'content-type': 'application/json'});
    });
    await expectLater(
      Api(lang: 'en', client: client).poojas(),
      throwsA(isA<ApiException>().having((e) => e.code, 'code', 'too_many')),
    );
    expect(calls, 1);
  });
}
