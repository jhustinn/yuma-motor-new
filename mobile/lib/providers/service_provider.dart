import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/service_model.dart';
import '../data/repositories/service_repository.dart';

class ServiceState {
  final List<ServiceModel> services;
  final ServiceModel? selectedService;
  final bool isLoading;
  final String? error;
  final String? statusFilter;

  ServiceState({
    this.services = const [],
    this.selectedService,
    this.isLoading = false,
    this.error,
    this.statusFilter,
  });

  ServiceState copyWith({
    List<ServiceModel>? services,
    ServiceModel? selectedService,
    bool? isLoading,
    String? error,
    String? statusFilter,
  }) {
    return ServiceState(
      services: services ?? this.services,
      selectedService: selectedService ?? this.selectedService,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
      statusFilter: statusFilter ?? this.statusFilter,
    );
  }
}

class ServiceNotifier extends StateNotifier<ServiceState> {
  final ServiceRepository _repository;
  final CacheService _cacheService;
  static const String _cacheKey = 'services_list';
  static const int _cacheTtlMinutes = 30;

  ServiceNotifier(this._repository, this._cacheService)
      : super(ServiceState());

  Future<void> loadServices({String? status, String? search, bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null, statusFilter: status);

    try {
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_cacheKey);
        if (cached != null && cached is List) {
          final services = (cached as List)
              .map((e) => ServiceModel.fromJson(e))
              .toList();
          state = state.copyWith(
            services: services,
            isLoading: false,
          );
          return;
        }
      }

      final services = await _repository.getServices(status: status, search: search);
      await _cacheService.setCache(
        _cacheKey,
        services.map((s) => s.toJson()).toList(),
        ttlMinutes: _cacheTtlMinutes,
      );

      state = state.copyWith(
        services: services,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat data servis: ${e.toString()}',
      );
    }
  }

  Future<void> loadServiceDetail(int id) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      final service = await _repository.getServiceDetail(id);
      state = state.copyWith(
        selectedService: service,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat detail servis: ${e.toString()}',
      );
    }
  }

  Future<bool> updateStatus(int id, String status) async {
    try {
      final success = await _repository.updateServiceStatus(id, status);
      if (success) {
        await loadServices(status: state.statusFilter, forceRefresh: true);
      }
      return success;
    } catch (e) {
      state = state.copyWith(error: 'Gagal mengupdate status: ${e.toString()}');
      return false;
    }
  }
}

final serviceRepositoryProvider = Provider((ref) => ServiceRepository());
final cacheServiceProvider = Provider((ref) => CacheService());

final serviceProvider = StateNotifierProvider<ServiceNotifier, ServiceState>((ref) {
  final repository = ref.watch(serviceRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return ServiceNotifier(repository, cacheService);
});

final servicesListProvider = Provider((ref) {
  return ref.watch(serviceProvider).services;
});

final selectedServiceProvider = Provider((ref) {
  return ref.watch(serviceProvider).selectedService;
});

final servicesLoadingProvider = Provider((ref) {
  return ref.watch(serviceProvider).isLoading;
});

final servicesErrorProvider = Provider((ref) {
  return ref.watch(serviceProvider).error;
});
