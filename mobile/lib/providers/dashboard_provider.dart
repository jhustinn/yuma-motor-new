import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/dashboard_model.dart';
import '../data/repositories/dashboard_repository.dart';

/// Dashboard State - holds dashboard data
class DashboardState {
  final DashboardModel? data;
  final bool isLoading;
  final String? error;

  DashboardState({
    this.data,
    this.isLoading = false,
    this.error,
  });

  DashboardState copyWith({
    DashboardModel? data,
    bool? isLoading,
    String? error,
  }) {
    return DashboardState(
      data: data ?? this.data,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
    );
  }
}

/// Dashboard Notifier - manages dashboard state
class DashboardNotifier extends StateNotifier<DashboardState> {
  final DashboardRepository _repository;
  final CacheService _cacheService;
  static const String _cacheKey = 'dashboard_stats';
  static const int _cacheTtlMinutes = 10;

  DashboardNotifier(this._repository, this._cacheService)
      : super(DashboardState());

  Future<void> loadDashboard({bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      // Try to load from cache if not force refresh
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_cacheKey);
        if (cached != null) {
          final dashboard = DashboardModel.fromJson(cached);
          state = state.copyWith(
            data: dashboard,
            isLoading: false,
          );
          return;
        }
      }

      // Load from repository
      final data = await _repository.getDashboardStats();
      if (data == null) {
        state = state.copyWith(
          isLoading: false,
          error: 'Data dashboard kosong',
        );
        return;
      }

      // Cache the result
      await _cacheService.setCache(
        _cacheKey,
        data.toJson(),
        ttlMinutes: _cacheTtlMinutes,
      );

      state = state.copyWith(
        data: data,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat dashboard: ${e.toString()}',
      );
    }
  }

  Future<void> refresh() async {
    await loadDashboard(forceRefresh: true);
  }
}

/// Dashboard Repository Provider
final dashboardRepositoryProvider = Provider((ref) => DashboardRepository());

/// Dashboard State Provider
final dashboardProvider = StateNotifierProvider<DashboardNotifier, DashboardState>((ref) {
  final repository = ref.watch(dashboardRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return DashboardNotifier(repository, cacheService);
});

/// Cache Service Provider (shared)
final cacheServiceProvider = Provider((ref) => CacheService());

/// Dashboard data selector
final dashboardDataProvider = Provider((ref) {
  return ref.watch(dashboardProvider).data;
});

/// Dashboard loading selector
final dashboardLoadingProvider = Provider((ref) {
  return ref.watch(dashboardProvider).isLoading;
});

/// Dashboard error selector
final dashboardErrorProvider = Provider((ref) {
  return ref.watch(dashboardProvider).error;
});
