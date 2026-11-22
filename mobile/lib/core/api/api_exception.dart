import 'package:dio/dio.dart';

class ApiException implements Exception {
  ApiException({
    required this.message,
    this.statusCode,
    this.errors = const {},
  });

  final String message;
  final int? statusCode;
  final Map<String, dynamic> errors;

  factory ApiException.fromDio(DioException exception) {
    final response = exception.response;
    final data = response?.data;

    if (data is Map<String, dynamic>) {
      final rawErrors = data['errors'];

      return ApiException(
        message: (data['message'] ?? 'Une erreur est survenue.').toString(),
        statusCode: response?.statusCode,
        errors: rawErrors is Map
            ? rawErrors.map((key, value) => MapEntry(key.toString(), value))
            : <String, dynamic>{},
      );
    }

    return ApiException(
      message: switch (exception.type) {
        DioExceptionType.connectionTimeout ||
        DioExceptionType.receiveTimeout ||
        DioExceptionType.sendTimeout =>
          'Connexion trop lente. Réessayez.',
        DioExceptionType.connectionError => 'Pas de connexion au serveur.',
        _ => 'Une erreur est survenue.',
      },
      statusCode: response?.statusCode,
    );
  }

  String errorFor(String field) {
    final value = errors[field];

    if (value is List && value.isNotEmpty) {
      return value.first.toString();
    }

    return value?.toString() ?? message;
  }

  @override
  String toString() => 'ApiException($statusCode): $message';
}
