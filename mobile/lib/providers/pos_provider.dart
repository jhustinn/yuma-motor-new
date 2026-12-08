import 'package:flutter/material.dart';
import '../data/models/cart_item_model.dart';
import '../data/models/item_model.dart';
import '../data/models/service_type_model.dart';
import '../data/repositories/pos_repository.dart';

class PosProvider extends ChangeNotifier {
  final PosRepository _repository = PosRepository();

  List<CartItemModel> _cart = [];
  List<ItemModel> _searchItemResults = [];
  List<ServiceTypeModel> _searchServiceResults = [];
  bool _isSearching = false;
  bool _isProcessing = false;
  String? _error;

  // Customer info
  String? _customerName;
  String? _customerPhone;
  String? _vehicleInfo;

  List<CartItemModel> get cart => _cart;
  List<ItemModel> get searchItemResults => _searchItemResults;
  List<ServiceTypeModel> get searchServiceResults => _searchServiceResults;
  bool get isSearching => _isSearching;
  bool get isProcessing => _isProcessing;
  String? get error => _error;

  String? get customerName => _customerName;
  String? get customerPhone => _customerPhone;
  String? get vehicleInfo => _vehicleInfo;

  double get subtotal => _cart.fold(0, (sum, item) => sum + item.subtotal);
  int get itemCount => _cart.fold(0, (sum, item) => sum + item.quantity);
  bool get isEmpty => _cart.isEmpty;

  void setCustomerInfo({String? name, String? phone, String? vehicle}) {
    _customerName = name;
    _customerPhone = phone;
    _vehicleInfo = vehicle;
    notifyListeners();
  }

  Future<void> searchItems(String keyword) async {
    if (keyword.length < 2) {
      _searchItemResults = [];
      _searchServiceResults = [];
      notifyListeners();
      return;
    }

    _isSearching = true;
    notifyListeners();

    _searchItemResults = await _repository.searchItems(keyword);
    _searchServiceResults = await _repository.searchServices(keyword);

    _isSearching = false;
    notifyListeners();
  }

  void clearSearch() {
    _searchItemResults = [];
    _searchServiceResults = [];
    notifyListeners();
  }

  void addItem(ItemModel item) {
    final existingIndex = _cart.indexWhere(
      (c) => c.itemId == item.id && c.itemType == 'item',
    );

    if (existingIndex >= 0) {
      if (_cart[existingIndex].canIncrement) {
        _cart[existingIndex].quantity++;
      }
    } else {
      _cart.add(CartItemModel(
        itemId: item.id,
        itemType: 'item',
        code: item.code,
        name: item.name,
        unit: item.unit,
        price: item.hargaJual,
        stock: item.stock,
      ));
    }
    notifyListeners();
  }

  void addService(ServiceTypeModel service) {
    final existingIndex = _cart.indexWhere(
      (c) => c.itemId == service.id && c.itemType == 'service',
    );

    if (existingIndex >= 0) {
      _cart[existingIndex].quantity++;
    } else {
      _cart.add(CartItemModel(
        itemId: service.id,
        itemType: 'service',
        code: service.code,
        name: service.name,
        unit: 'x',
        price: service.hargaJual,
      ));
    }
    notifyListeners();
  }

  void incrementQuantity(int index) {
    if (index >= 0 && index < _cart.length && _cart[index].canIncrement) {
      _cart[index].quantity++;
      notifyListeners();
    }
  }

  void decrementQuantity(int index) {
    if (index >= 0 && index < _cart.length) {
      if (_cart[index].quantity > 1) {
        _cart[index].quantity--;
      } else {
        _cart.removeAt(index);
      }
      notifyListeners();
    }
  }

  void removeItem(int index) {
    if (index >= 0 && index < _cart.length) {
      _cart.removeAt(index);
      notifyListeners();
    }
  }

  void clearCart() {
    _cart = [];
    _customerName = null;
    _customerPhone = null;
    _vehicleInfo = null;
    _error = null;
    notifyListeners();
  }

  Future<Map<String, dynamic>> checkout(double paymentAmount, String paymentMethod) async {
    if (_cart.isEmpty) {
      return {'success': false, 'message': 'Keranjang kosong'};
    }

    if (paymentAmount < subtotal) {
      return {'success': false, 'message': 'Pembayaran kurang dari total'};
    }

    _isProcessing = true;
    _error = null;
    notifyListeners();

    final items = _cart.map((c) => c.toJson()).toList();

    final result = await _repository.createTransaction(
      items: items,
      paymentAmount: paymentAmount,
      paymentMethod: paymentMethod,
      customerName: _customerName,
      customerPhone: _customerPhone,
      vehicleInfo: _vehicleInfo,
    );

    _isProcessing = false;

    if (result['success']) {
      clearCart();
    } else {
      _error = result['message'];
    }

    notifyListeners();
    return result;
  }
}
