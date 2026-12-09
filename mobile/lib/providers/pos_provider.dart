import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../data/models/cart_item_model.dart';
import '../data/models/item_model.dart';
import '../data/models/service_type_model.dart';
import '../data/repositories/pos_repository.dart';

class PosState {
  final List<CartItemModel> cart;
  final List<ItemModel> searchItemResults;
  final List<ServiceTypeModel> searchServiceResults;
  final bool isSearching;
  final bool isProcessing;
  final String? error;
  final String? customerName;
  final String? customerPhone;
  final String? vehicleInfo;

  PosState({
    this.cart = const [],
    this.searchItemResults = const [],
    this.searchServiceResults = const [],
    this.isSearching = false,
    this.isProcessing = false,
    this.error,
    this.customerName,
    this.customerPhone,
    this.vehicleInfo,
  });

  PosState copyWith({
    List<CartItemModel>? cart,
    List<ItemModel>? searchItemResults,
    List<ServiceTypeModel>? searchServiceResults,
    bool? isSearching,
    bool? isProcessing,
    String? error,
    String? customerName,
    String? customerPhone,
    String? vehicleInfo,
  }) {
    return PosState(
      cart: cart ?? this.cart,
      searchItemResults: searchItemResults ?? this.searchItemResults,
      searchServiceResults: searchServiceResults ?? this.searchServiceResults,
      isSearching: isSearching ?? this.isSearching,
      isProcessing: isProcessing ?? this.isProcessing,
      error: error ?? this.error,
      customerName: customerName ?? this.customerName,
      customerPhone: customerPhone ?? this.customerPhone,
      vehicleInfo: vehicleInfo ?? this.vehicleInfo,
    );
  }

  double get subtotal => cart.fold(0, (sum, item) => sum + item.subtotal);
  int get itemCount => cart.fold(0, (sum, item) => sum + item.quantity);
  bool get isEmpty => cart.isEmpty;
}

class PosNotifier extends StateNotifier<PosState> {
  final PosRepository _repository;

  PosNotifier(this._repository) : super(PosState());

  void setCustomerInfo({String? name, String? phone, String? vehicle}) {
    state = state.copyWith(
      customerName: name,
      customerPhone: phone,
      vehicleInfo: vehicle,
    );
  }

  Future<void> searchItems(String keyword) async {
    if (keyword.length < 2) {
      state = state.copyWith(
        searchItemResults: const [],
        searchServiceResults: const [],
      );
      return;
    }

    state = state.copyWith(isSearching: true);

    try {
      final items = await _repository.searchItems(keyword);
      final services = await _repository.searchServices(keyword);

      state = state.copyWith(
        searchItemResults: items,
        searchServiceResults: services,
        isSearching: false,
      );
    } catch (e) {
      state = state.copyWith(
        isSearching: false,
        error: 'Gagal mencari: ${e.toString()}',
      );
    }
  }

  void clearSearch() {
    state = state.copyWith(
      searchItemResults: const [],
      searchServiceResults: const [],
    );
  }

  void addItem(ItemModel item) {
    final cart = [...state.cart];
    final existingIndex = cart.indexWhere(
      (c) => c.itemId == item.id && c.itemType == 'item',
    );

    if (existingIndex >= 0) {
      if (cart[existingIndex].canIncrement) {
        cart[existingIndex].quantity++;
      }
    } else {
      cart.add(CartItemModel(
        itemId: item.id,
        itemType: 'item',
        code: item.code,
        name: item.name,
        unit: item.unit,
        price: item.hargaJual,
        stock: item.stock,
      ));
    }

    state = state.copyWith(cart: cart);
  }

  void addService(ServiceTypeModel service) {
    final cart = [...state.cart];
    final existingIndex = cart.indexWhere(
      (c) => c.itemId == service.id && c.itemType == 'service',
    );

    if (existingIndex >= 0) {
      cart[existingIndex].quantity++;
    } else {
      cart.add(CartItemModel(
        itemId: service.id,
        itemType: 'service',
        code: service.code,
        name: service.name,
        unit: 'x',
        price: service.hargaJual,
      ));
    }

    state = state.copyWith(cart: cart);
  }

  void incrementQuantity(int index) {
    if (index >= 0 && index < state.cart.length && state.cart[index].canIncrement) {
      final cart = [...state.cart];
      cart[index].quantity++;
      state = state.copyWith(cart: cart);
    }
  }

  void decrementQuantity(int index) {
    if (index >= 0 && index < state.cart.length) {
      final cart = [...state.cart];
      if (cart[index].quantity > 1) {
        cart[index].quantity--;
      } else {
        cart.removeAt(index);
      }
      state = state.copyWith(cart: cart);
    }
  }

  void removeItem(int index) {
    if (index >= 0 && index < state.cart.length) {
      final cart = [...state.cart];
      cart.removeAt(index);
      state = state.copyWith(cart: cart);
    }
  }

  void clearCart() {
    state = PosState();
  }

  Future<Map<String, dynamic>> checkout(double paymentAmount, String paymentMethod) async {
    if (state.isEmpty) {
      return {'success': false, 'message': 'Keranjang kosong'};
    }

    if (paymentAmount < state.subtotal) {
      return {'success': false, 'message': 'Pembayaran kurang dari total'};
    }

    state = state.copyWith(isProcessing: true, error: null);

    try {
      final items = state.cart.map((c) => c.toJson()).toList();

      final result = await _repository.createTransaction(
        items: items,
        paymentAmount: paymentAmount,
        paymentMethod: paymentMethod,
        customerName: state.customerName,
        customerPhone: state.customerPhone,
        vehicleInfo: state.vehicleInfo,
      );

      if (result['success']) {
        clearCart();
      } else {
        state = state.copyWith(
          isProcessing: false,
          error: result['message'],
        );
      }

      return result;
    } catch (e) {
      state = state.copyWith(
        isProcessing: false,
        error: 'Gagal checkout: ${e.toString()}',
      );
      return {
        'success': false,
        'message': 'Gagal checkout: ${e.toString()}',
      };
    }
  }
}

final posRepositoryProvider = Provider((ref) => PosRepository());

final posProvider = StateNotifierProvider<PosNotifier, PosState>((ref) {
  final repository = ref.watch(posRepositoryProvider);
  return PosNotifier(repository);
});

final cartProvider = Provider((ref) {
  return ref.watch(posProvider).cart;
});

final cartSubtotalProvider = Provider((ref) {
  return ref.watch(posProvider).subtotal;
});

final cartItemCountProvider = Provider((ref) {
  return ref.watch(posProvider).itemCount;
});

final cartIsEmptyProvider = Provider((ref) {
  return ref.watch(posProvider).isEmpty;
});

final searchResultsItemProvider = Provider((ref) {
  return ref.watch(posProvider).searchItemResults;
});

final searchResultsServiceProvider = Provider((ref) {
  return ref.watch(posProvider).searchServiceResults;
});

final posIsSearchingProvider = Provider((ref) {
  return ref.watch(posProvider).isSearching;
});

final posIsProcessingProvider = Provider((ref) {
  return ref.watch(posProvider).isProcessing;
});

final posErrorProvider = Provider((ref) {
  return ref.watch(posProvider).error;
});
