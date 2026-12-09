import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/user_model.dart';
import '../data/repositories/auth_repository.dart';

/// Auth State - holds user and auth state
class AuthState {
  final UserModel? user;
  final bool isLoading;
  final String? error;
  final bool isLoggedIn;

  AuthState({
    this.user,
    this.isLoading = false,
    this.error,
    this.isLoggedIn = false,
  });

  AuthState copyWith({
    UserModel? user,
    bool? isLoading,
    String? error,
    bool? isLoggedIn,
  }) {
    return AuthState(
      user: user ?? this.user,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
      isLoggedIn: isLoggedIn ?? this.isLoggedIn,
    );
  }
}

/// Auth Notifier - manages authentication logic
class AuthNotifier extends StateNotifier<AuthState> {
  final AuthRepository _repository;
  final CacheService _cacheService;

  AuthNotifier(this._repository, this._cacheService)
      : super(AuthState()) {
    // Check if user is already logged in from cache
    _checkStoredUser();
  }

  void _checkStoredUser() {
    final cached = _cacheService.getUser();
    if (cached != null) {
      final user = UserModel(
        id: int.tryParse(cached.id) ?? 0,
        username: cached.username,
        name: cached.username,
        email: cached.email,
        token: cached.token,
        role: cached.role,
      );
      state = AuthState(
        user: user,
        isLoggedIn: true,
      );
    }
  }

  Future<bool> login(String username, String password) async {
    state = state.copyWith(isLoading: true, error: null);
    
    try {
      final user = await _repository.login(username, password);
      if (user != null) {
        // Cache user locally
        // Note: Implement HiveUserModel conversion as needed
        state = AuthState(
          user: user,
          isLoggedIn: true,
        );
        return true;
      } else {
        state = state.copyWith(
          isLoading: false,
          error: 'Login gagal. Username atau password salah.',
        );
        return false;
      }
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Login gagal: ${e.toString()}',
      );
      return false;
    }
  }

  Future<void> logout() async {
    try {
      await _repository.logout();
      await _cacheService.clearUser();
      state = AuthState();
    } catch (e) {
      print('Logout error: $e');
    }
  }

  Future<bool> register(String username, String email, String password) async {
    state = state.copyWith(isLoading: true, error: null);
    
    try {
      final user = await _repository.register(username, email, password);
      if (user != null) {
        state = AuthState(
          user: user,
          isLoggedIn: true,
        );
        return true;
      }
      return false;
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Register gagal: ${e.toString()}',
      );
      return false;
    }
  }

  Future<void> checkAuthStatus() async {
    state = state.copyWith(isLoading: true);
    
    try {
      final isLoggedIn = await _repository.isLoggedIn();
      if (isLoggedIn) {
        final user = await _repository.getSavedUser();
        state = AuthState(
          user: user,
          isLoggedIn: true,
        );
      } else {
        state = AuthState();
      }
    } catch (e) {
      print('Auth status check error: $e');
      state = AuthState();
    }
  }
}

/// Auth Repository Provider
final authRepositoryProvider = Provider((ref) => AuthRepository());

/// Cache Service Provider
final cacheServiceProvider = Provider((ref) => CacheService());

/// Auth State Provider - Riverpod StateNotifier
final authProvider = StateNotifierProvider<AuthNotifier, AuthState>((ref) {
  final repository = ref.watch(authRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return AuthNotifier(repository, cacheService);
});

/// Convenience selectors
final isLoggedInProvider = Provider((ref) {
  return ref.watch(authProvider).isLoggedIn;
});

final currentUserProvider = Provider((ref) {
  return ref.watch(authProvider).user;
});

final authLoadingProvider = Provider((ref) {
  return ref.watch(authProvider).isLoading;
});

final authErrorProvider = Provider((ref) {
  return ref.watch(authProvider).error;
});
