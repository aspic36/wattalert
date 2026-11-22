import 'package:flutter/foundation.dart';

import '../models/app_user.dart';
import '../storage/token_storage.dart';

class AuthNotifier extends ChangeNotifier {
  AuthNotifier(this._storage);

  final TokenStore _storage;

  String? _token;
  AppUser? _user;
  bool _initialized = false;

  String? get token => _token;

  AppUser? get user => _user;

  bool get isLoggedIn => _token != null;

  bool get isInitialized => _initialized;

  void setUser(AppUser user) {
    _user = user;
    notifyListeners();
  }

  Future<void> initialize() async {
    _token = await _storage.read();
    _initialized = true;
    notifyListeners();
  }

  Future<void> signIn(String token, [AppUser? user]) async {
    await _storage.save(token);
    _token = token;
    _user = user;
    notifyListeners();
  }

  Future<void> signOut() async {
    await _storage.clear();
    _token = null;
    _user = null;
    notifyListeners();
  }
}
