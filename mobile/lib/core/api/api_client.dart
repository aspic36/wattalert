import 'package:dio/dio.dart';

import '../auth/auth_notifier.dart';
import 'api_exception.dart';

class ApiClient {
  ApiClient({
    required this._auth,
    Dio? dio,
    String? baseUrl,
  }) : _dio = dio ?? _buildDio(baseUrl) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final token = _auth.token;

          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }

          handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401 && _auth.token != null) {
            await _auth.signOut();
          }

          handler.next(error);
        },
      ),
    );
  }

  static const defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api',
  );

  final AuthNotifier _auth;
  final Dio _dio;

  static Dio _buildDio(String? baseUrl) => Dio(
        BaseOptions(
          baseUrl: baseUrl ?? defaultBaseUrl,
          connectTimeout: const Duration(seconds: 10),
          receiveTimeout: const Duration(seconds: 15),
          headers: const {'Accept': 'application/json'},
        ),
      );

  Future<void> logoutRemote() async {
    try {
      await post('/logout');
    } on ApiException catch (_) {}

    await _auth.signOut();
  }

  Future<dynamic> get(String path, {Map<String, dynamic>? queryParameters}) =>
      _run(() => _dio.get(path, queryParameters: queryParameters));

  Future<dynamic> post(String path, {Object? data}) =>
      _run(() => _dio.post(path, data: data));

  Future<dynamic> put(String path, {Object? data}) =>
      _run(() => _dio.put(path, data: data));

  Future<dynamic> patch(String path, {Object? data}) =>
      _run(() => _dio.patch(path, data: data));

  Future<dynamic> delete(String path) => _run(() => _dio.delete(path));

  Future<dynamic> _run(Future<Response<dynamic>> Function() call) async {
    try {
      final response = await call();
      return response.data;
    } on DioException catch (exception) {
      throw ApiException.fromDio(exception);
    }
  }
}
