import 'package:flutter/material.dart';
import '../data/models/user_model.dart';
import '../data/repositories/auth_repository.dart';

class AuthProvider extends ChangeNotifier {
  final AuthRepository _authRepository = AuthRepository();
  
  UserModel? _user;
  bool _isLoading = false;
  String? _error;
  
  UserModel? get user => _user;
  bool get isLoading => _isLoading;
  bool get isLoggedIn => _user != null;
  String? get error => _error;
  
  Future<bool> login(String username, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();
    
    try {
      final user = await _authRepository.login(username, password);
      print('AuthProvider: login result user = $user');
      
      if (user != null) {
        _user = user;
        _isLoading = false;
        notifyListeners();
        print('AuthProvider: login success');
        return true;
      } else {
        _error = 'Login gagal. Username atau password salah.';
        _isLoading = false;
        notifyListeners();
        print('AuthProvider: login failed - user null');
        return false;
      }
    } catch (e) {
      print('AuthProvider: login exception - $e');
      _error = 'Login gagal: ${e.toString()}';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }
  
  Future<void> logout() async {
    await _authRepository.logout();
    _user = null;
    notifyListeners();
  }
  
  Future<void> checkAuthStatus() async {
    _isLoading = true;
    notifyListeners();
    
    try {
      final isLoggedIn = await _authRepository.isLoggedIn();
      if (isLoggedIn) {
        _user = await _authRepository.getSavedUser();
        print('AuthProvider: restored user = ${_user?.name}');
      } else {
        _user = null;
      }
    } catch (e) {
      print('AuthProvider: checkAuthStatus error - $e');
      _user = null;
    }
    
    _isLoading = false;
    notifyListeners();
  }
}
