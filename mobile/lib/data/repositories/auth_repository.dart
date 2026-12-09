import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/user_model.dart';

class AuthRepository {
  final ApiClient _apiClient = ApiClient();
  
  Future<UserModel?> login(String username, String password) async {
    try {
      final response = await _apiClient.post(
        ApiConstants.login,
        data: {'username': username, 'password': password},
      );
      
      print('Login response status: ${response.statusCode}');
      print('Login response data: ${response.data}');
      
      if (response.statusCode == 200 && response.data['status'] == true) {
        final userData = response.data['data']['user'];
        final token = response.data['data']['token'];
        
        print('User data: $userData');
        print('Token: $token');
        
        final user = UserModel.fromJson(userData);
        
        // Save token
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('auth_token', token);
        await prefs.setString('user_data', jsonEncode(user.toJson()));
        
        _apiClient.setAuthToken(token);
        
        print('Login successful, user: ${user.name}');
        return user;
      }
      
      print('Login failed: status not true');
      return null;
    } catch (e, stackTrace) {
      print('Login error: $e');
      print('Stack trace: $stackTrace');
      rethrow;
    }
  }
  
  Future<UserModel?> register(String username, String email, String password) async {
    try {
      final response = await _apiClient.post(
        ApiConstants.register,
        data: {
          'username': username,
          'email': email,
          'password': password,
        },
      );
      
      print('Register response status: ${response.statusCode}');
      print('Register response data: ${response.data}');
      
      if (response.statusCode == 201 && response.data['status'] == true) {
        final userData = response.data['data']['user'];
        final token = response.data['data']['token'];
        
        print('User data: $userData');
        print('Token: $token');
        
        final user = UserModel.fromJson(userData);
        
        // Save token
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('auth_token', token);
        await prefs.setString('user_data', jsonEncode(user.toJson()));
        
        _apiClient.setAuthToken(token);
        
        print('Register successful, user: ${user.name}');
        return user;
      }
      
      print('Register failed: status not true');
      return null;
    } catch (e, stackTrace) {
      print('Register error: $e');
      print('Stack trace: $stackTrace');
      rethrow;
    }
  }
  
  Future<void> logout() async {
    try {
      await _apiClient.post(ApiConstants.logout);
    } catch (e) {
      print('Logout error: $e');
    } finally {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove('auth_token');
      await prefs.remove('user_data');
      _apiClient.clearAuthToken();
    }
  }
  
  Future<bool> isLoggedIn() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('auth_token');
    if (token != null && token.isNotEmpty) {
      _apiClient.setAuthToken(token);
      return true;
    }
    return false;
  }
  
  Future<UserModel?> getSavedUser() async {
    final prefs = await SharedPreferences.getInstance();
    final userData = prefs.getString('user_data');
    if (userData != null) {
      return UserModel.fromJson(jsonDecode(userData));
    }
    return null;
  }
}
