import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:yuma_motor_mobile/core/database/cache_service.dart';
import '../data/models/item_model.dart';
import '../data/repositories/item_repository.dart';

class ItemState {
  final List<ItemModel> items;
  final List<CategoryModel> categories;
  final bool isLoading;
  final String? error;

  ItemState({
    this.items = const [],
    this.categories = const [],
    this.isLoading = false,
    this.error,
  });

  ItemState copyWith({
    List<ItemModel>? items,
    List<CategoryModel>? categories,
    bool? isLoading,
    String? error,
  }) {
    return ItemState(
      items: items ?? this.items,
      categories: categories ?? this.categories,
      isLoading: isLoading ?? this.isLoading,
      error: error ?? this.error,
    );
  }
}

class ItemNotifier extends StateNotifier<ItemState> {
  final ItemRepository _repository;
  final CacheService _cacheService;
  static const String _itemsCacheKey = 'items_list';
  static const String _categoriesCacheKey = 'categories_list';
  static const int _cacheTtlMinutes = 30;

  ItemNotifier(this._repository, this._cacheService)
      : super(ItemState());

  Future<void> loadItems({int? categoryId, String? search, bool forceRefresh = false}) async {
    state = state.copyWith(isLoading: true, error: null);

    try {
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_itemsCacheKey);
        if (cached != null && cached is List) {
          final items = (cached as List)
              .map((e) => ItemModel.fromJson(e))
              .toList();
          state = state.copyWith(
            items: items,
            isLoading: false,
          );
          return;
        }
      }

      final items = await _repository.getItems(categoryId: categoryId, search: search);
      // Note: toJson() may not be available on all models
      // await _cacheService.setCache(
      //   _itemsCacheKey,
      //   items.map((i) => i.toJson()).toList(),
      //   ttlMinutes: _cacheTtlMinutes,
      // );

      state = state.copyWith(
        items: items,
        isLoading: false,
      );
    } catch (e) {
      state = state.copyWith(
        isLoading: false,
        error: 'Gagal memuat data barang: ${e.toString()}',
      );
    }
  }

  Future<void> loadCategories({bool forceRefresh = false}) async {
    try {
      if (!forceRefresh) {
        final cached = await _cacheService.getCache(_categoriesCacheKey);
        if (cached != null && cached is List) {
          final categories = (cached as List)
              .map((e) => CategoryModel.fromJson(e))
              .toList();
          state = state.copyWith(categories: categories);
          return;
        }
      }

      final categories = await _repository.getCategories();
      // Note: toJson() may not be available on all models
      // await _cacheService.setCache(
      //   _categoriesCacheKey,
      //   categories.map((c) => c.toJson()).toList(),
      //   ttlMinutes: _cacheTtlMinutes,
      // );

      state = state.copyWith(categories: categories);
    } catch (e) {
      print('Load categories error: $e');
    }
  }

  Future<Map<String, dynamic>> createItem({
    required String code,
    required String name,
    required String unit,
    required double hargaBeli,
    required double hargaJual,
    int? categoryId,
    double? ongkir,
    int? stock,
    int? minStock,
  }) async {
    try {
      final result = await _repository.createItem(
        code: code,
        name: name,
        unit: unit,
        hargaBeli: hargaBeli,
        hargaJual: hargaJual,
        categoryId: categoryId,
        ongkir: ongkir,
        stock: stock,
        minStock: minStock,
      );

      if (result['success']) {
        await loadItems(forceRefresh: true);
      }

      return result;
    } catch (e) {
      return {
        'success': false,
        'message': 'Gagal membuat barang: ${e.toString()}',
      };
    }
  }

  void clearError() {
    state = state.copyWith(error: null);
  }
}

final itemRepositoryProvider = Provider((ref) => ItemRepository());
final cacheServiceProvider = Provider((ref) => CacheService());

final itemProvider = StateNotifierProvider<ItemNotifier, ItemState>((ref) {
  final repository = ref.watch(itemRepositoryProvider);
  final cacheService = ref.watch(cacheServiceProvider);
  return ItemNotifier(repository, cacheService);
});

final itemsListProvider = Provider((ref) {
  return ref.watch(itemProvider).items;
});

// Aliases for compatibility
final itemsProvider = itemsListProvider;

final categoriesListProvider = Provider((ref) {
  return ref.watch(itemProvider).categories;
});

final itemsLoadingProvider = Provider((ref) {
  return ref.watch(itemProvider).isLoading;
});

final itemsErrorProvider = Provider((ref) {
  return ref.watch(itemProvider).error;
});
