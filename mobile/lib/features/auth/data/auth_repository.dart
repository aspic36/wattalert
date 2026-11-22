import '../../../core/api/api_client.dart';
import '../../../core/models/app_user.dart';

class AuthResult {
  const AuthResult({required this.token, required this.user});

  final String token;
  final AppUser user;
}

class AuthRepository {
  AuthRepository(this._api);

  final ApiClient _api;

  Future<AuthResult> login(String login, String password) async {
    final response = await _api.post('/login', data: {
      'login': login.trim(),
      'password': password,
    });

    return AuthResult(
      token: response['token'] as String,
      user: AppUser.fromJson(response['user'] as Map<String, dynamic>),
    );
  }

  Future<AuthResult> register({
    required String name,
    required String phone,
    String? email,
    required String password,
  }) async {
    final response = await _api.post('/register', data: {
      'name': name.trim(),
      'phone': phone.trim(),
      'email': email?.trim(),
      'password': password,
      'password_confirmation': password,
    });

    return AuthResult(
      token: response['token'] as String,
      user: AppUser.fromJson(response['user'] as Map<String, dynamic>),
    );
  }

  Future<void> forgotPassword(String login) {
    return _api.post('/forgot-password', data: {'login': login.trim()});
  }

  Future<void> resetPassword({
    required String login,
    required String code,
    required String password,
  }) {
    return _api.post('/reset-password', data: {
      'login': login.trim(),
      'code': code,
      'password': password,
      'password_confirmation': password,
    });
  }

  Future<AppUser> me() async {
    final response = await _api.get('/me');
    return AppUser.fromJson(response['data'] as Map<String, dynamic>);
  }

  Future<AppUser> updateProfile({
    required String name,
    required String phone,
    String? email,
    String? password,
  }) async {
    final data = <String, dynamic>{
      'name': name.trim(),
      'phone': phone.trim(),
      'email': email?.trim(),
    };

    if (password != null && password.isNotEmpty) {
      data['password'] = password;
      data['password_confirmation'] = password;
    }

    final response = await _api.put('/me', data: data);
    return AppUser.fromJson(response['data'] as Map<String, dynamic>);
  }
}
