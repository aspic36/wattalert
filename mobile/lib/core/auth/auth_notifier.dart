import 'package:flutter/foundation.dart';

import '../storage/token_storage.dart';

class AuthNotifier extends ChangeNotifier {
  AuthNotifier(this._storage);

  final TokenStorage _storage;

  String? _token;
  bool _initialized = false;

  String? get token => _token;

  bool get isLoggedIn => _token != null;

  bool get isInitialized => _initialized;

  Future<void> initialize() async {
    _token = await _storage.read();
    _initialized = true;
    notifyListeners();
  }

  Future<void> signIn(String token) async {
    await _storage.save(token);
    _token = token;
    notifyListeners();
  }

  Future<void> signOut() async {
    await _storage.clear();
    _token = null;
    notifyListeners();
  }
}
