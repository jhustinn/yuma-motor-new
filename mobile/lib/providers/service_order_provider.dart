import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/service_order_model.dart';
import '../data/repositories/service_order_repository.dart';

class ServiceOrderState {
  final List<ServiceOrderModel> orders;
  final ServiceOrderModel? selectedOrder;
  final bool isLoading;
  final String? error;
  final String? statusFilter;

  ServiceOrderState({
    this.orders = const [],
    this.selectedOrder,
    this.isLoading = false,
    this.error,
    this.statusFilter,
  });

  ServiceOrderState copyWith({
    List<ServiceOrderModel>? orders,
    ServiceOrderModel? selectedOrder,
    bool? isLoading,
    String? error,
    String? statusFilter,
  }) {
    return ServiceOrderState(
      orders: orders ?? this.orders,
      selectedOrder: selectedOrder ?? this.selectedOrder,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
      statusFilter: statusFilter ?? this.statusFilter,
    );
  }
}

class ServiceOrderNotifier extends StateNotifier<ServiceOrderState> {
  final ServiceOrderRepository _repository;
  final CacheService _cacheService;
  static const String _cacheKey = 'service_orders';
  static const int _cacheTtlMinutes = 15;

  ServiceOrderNotifier(this._repository, this._cacheService)
      : super(ServiceOrderState());

  Future<void> loadOrders({String? status, bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null, statusFilter: status);

    try {
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_cacheKey);
        if (cached != null && cached is List) {
          final orders = (cached as List)
              .map((e) => ServiceOrderModel.fromJson(e))
              .toList();
          state = state.copyWith(
            orders: orders,
            isLoading: false,
          );
          return;
        }
      }

      final orders = await _repository.getServiceOrders(status: status);
      // Note: toJson() may not be available on all models
      // await _cacheService.setCache(
      //   _cacheKey,
      //   orders.map((o) => o.toJson()).toList(),
      //   ttlMinutes: _cacheTtlMinutes,
      // );

      state = state.copyWith(
        orders: orders,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat data service order: ${e.toString()}',
      );
    }
  }

  Future<void> loadActiveOrders({bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      final orders = await _repository.getActiveOrders();
      state = state.copyWith(
        orders: orders,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat data service order aktif: ${e.toString()}',
      );
    }
  }

  Future<void> loadDetail(int id) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      final order = await _repository.getDetail(id);
      state = state.copyWith(
        selectedOrder: order,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat detail service order: ${e.toString()}',
      );
    }
  }

  Future<bool> updateStatus(int id, String status) async {
    try {
      final success = await _repository.updateStatus(id, status);
      if (success) {
        await loadOrders(status: state.statusFilter, forceRefresh: true);
      }
      return success;
    } catch (e) {
      state = state.copyWith(error: 'Gagal mengupdate status: ${e.toString()}');
      return false;
    }
  }

  void clearError() {
    state = state.copyWith(error: null);
  }
}

final serviceOrderRepositoryProvider = Provider((ref) => ServiceOrderRepository());
final cacheServiceProvider = Provider((ref) => CacheService());

final serviceOrderProvider = StateNotifierProvider<ServiceOrderNotifier, ServiceOrderState>((ref) {
  final repository = ref.watch(serviceOrderRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return ServiceOrderNotifier(repository, cacheService);
});

final ordersListProvider = Provider((ref) {
  return ref.watch(serviceOrderProvider).orders;
});

final selectedOrderProvider = Provider((ref) {
  return ref.watch(serviceOrderProvider).selectedOrder;
});

final ordersLoadingProvider = Provider((ref) {
  return ref.watch(serviceOrderProvider).isLoading;
});

final ordersErrorProvider = Provider((ref) {
  return ref.watch(serviceOrderProvider).error;
});
