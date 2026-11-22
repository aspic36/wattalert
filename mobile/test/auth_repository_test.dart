import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:wattalert_mobile/core/api/api_client.dart';
import 'package:wattalert_mobile/core/api/api_exception.dart';
import 'package:wattalert_mobile/core/auth/auth_notifier.dart';
import 'package:wattalert_mobile/core/storage/token_storage.dart';
import 'package:wattalert_mobile/features/auth/data/auth_repository.dart';

class FakeTokenStore implements TokenStore {
  String? token;

  @override
  Future<String?> read() async => token;

  @override
  Future<void> save(String value) async => token = value;

  @override
  Future<void> clear() async => token = null;
}

class FakeAdapter implements HttpClientAdapter {
  FakeAdapter(this.statusCode, this.payload);

  final int statusCode;
  final Object payload;
  RequestOptions? lastOptions;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    lastOptions = options;
    return ResponseBody.fromString(
      jsonEncode(payload),
      statusCode,
      headers: {Headers.contentTypeHeader: [Headers.jsonContentType]},
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  test('login enregistre le jeton et retourne le profil', () async {
    final adapter = FakeAdapter(200, {
      'token': '1|abcd',
      'user': {'id': 2, 'name': 'Awa', 'phone': '+2290197000000', 'role': 'user', 'status': 'active'},
    });
    final dio = Dio()..httpClientAdapter = adapter;
    final auth = AuthNotifier(FakeTokenStore());
    final api = ApiClient(auth: auth, dio: dio, baseUrl: 'http://test/api');

    final result = await AuthRepository(api).login('awa@exemple.bj', 'secret');

    expect(result.token, '1|abcd');
    expect(result.user.name, 'Awa');
    expect(adapter.lastOptions?.path, '/login');
    expect(adapter.lastOptions?.data, {'login': 'awa@exemple.bj', 'password': 'secret'});
  });

  test('une erreur 422 expose le message de validation', () async {
    final adapter = FakeAdapter(422, {
      'message': 'Les données sont invalides.',
      'errors': {'phone': ['Ce numéro est déjà utilisé.']},
    });
    final dio = Dio()..httpClientAdapter = adapter;
    final api = ApiClient(auth: AuthNotifier(FakeTokenStore()), dio: dio, baseUrl: 'http://test/api');

    try {
      await AuthRepository(api).register(
        name: 'Awa',
        phone: '+2290197000000',
        password: 'secret1234',
      );
      fail('Une ApiException était attendue.');
    } on ApiException catch (exception) {
      expect(exception.statusCode, 422);
      expect(exception.errorFor('phone'), 'Ce numéro est déjà utilisé.');
    }
  });

  test('une réponse 401 déconnecte l’utilisateur', () async {
    final store = FakeTokenStore()..token = 'ancien-jeton';
    final auth = AuthNotifier(store);
    await auth.initialize();
    final adapter = FakeAdapter(401, {'message': 'Unauthenticated.'});
    final dio = Dio()..httpClientAdapter = adapter;
    final api = ApiClient(auth: auth, dio: dio, baseUrl: 'http://test/api');

    try {
      await api.get('/me');
      fail('Une ApiException était attendue.');
    } on ApiException catch (exception) {
      expect(exception.statusCode, 401);
    }

    expect(auth.isLoggedIn, isFalse);
    expect(store.token, isNull);
  });
}
