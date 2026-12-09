import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/service_type_model.dart';
import '../data/repositories/service_type_repository.dart';

class ServiceTypeState {
  final List<ServiceTypeModel> services;
  final bool isLoading;
  final String? error;

  ServiceTypeState({
    this.services = const [],
    this.isLoading = false,
    this.error,
  });

  ServiceTypeState copyWith({
    List<ServiceTypeModel>? services,
    bool? isLoading,
    String? error,
  }) {
    return ServiceTypeState(
      services: services ?? this.services,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
    );
  }
}

class ServiceTypeNotifier extends StateNotifier<ServiceTypeState> {
  final ServiceTypeRepository _repository;
  final CacheService _cacheService;
  static const String _cacheKey = 'service_types';
  static const int _cacheTtlMinutes = 60;

  ServiceTypeNotifier(this._repository, this._cacheService)
      : super(ServiceTypeState());

  Future<void> loadServices({String? search, bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_cacheKey);
        if (cached != null && cached is List) {
          final services = (cached as List)
              .map((e) => ServiceTypeModel.fromJson(e))
              .toList();
          state = state.copyWith(
            services: services,
            isLoading: false,
          );
          return;
        }
      }

      final services = await _repository.getServices(search: search);
      // Note: toJson() may not be available on all models
      // await _cacheService.setCache(
      //   _cacheKey,
      //   services.map((s) => s.toJson()).toList(),
      //   ttlMinutes: _cacheTtlMinutes,
      // );

      state = state.copyWith(
        services: services,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat data jasa: ${e.toString()}',
      );
    }
  }

  Future<Map<String, dynamic>> createService({
    required String code,
    required String name,
    required double hargaJual,
    double? hppPerJam,
    int? estimatedDuration,
  }) async {
    try {
      final result = await _repository.createService(
        code: code,
        name: name,
        hargaJual: hargaJual,
        hppPerJam: hppPerJam,
        estimatedDuration: estimatedDuration,
      );

      if (result['success']) {
        await loadServices(forceRefresh: true);
      }

      return result;
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal membuat jasa: ${e.toString()}',
      };
    }
  }

  void clearError() {
    state = state.copyWith(error: null);
  }
}

final serviceTypeRepositoryProvider = Provider((ref) => ServiceTypeRepository());
final cacheServiceProvider = Provider((ref) => CacheService());

final serviceTypeProvider = StateNotifierProvider<ServiceTypeNotifier, ServiceTypeState>((ref) {
  final repository = ref.watch(serviceTypeRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return ServiceTypeNotifier(repository, cacheService);
});

final serviceTypesListProvider = Provider((ref) {
  return ref.watch(serviceTypeProvider).services;
});

// Aliases for compatibility
final serviceTypesProvider = serviceTypesListProvider;

final serviceTypesLoadingProvider = Provider((ref) {
  return ref.watch(serviceTypeProvider).isLoading;
});

final serviceTypesErrorProvider = Provider((ref) {
  return ref.watch(serviceTypeProvider).error;
});
