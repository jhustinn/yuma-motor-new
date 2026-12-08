import 'package:flutter/material.dart';
import '../data/models/item_model.dart';
import '../data/repositories/item_repository.dart';

class ItemProvider extends ChangeNotifier {
  final ItemRepository _repository = ItemRepository();

  List<ItemModel> _items = [];
  List<CategoryModel> _categories = [];
  bool _isLoading = false;
  String? _error;

  List<ItemModel> get items => _items;
  List<CategoryModel> get categories => _categories;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadItems({int? categoryId, String? search}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      _items = await _repository.getItems(categoryId: categoryId, search: search);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data barang';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadCategories() async {
    try {
      _categories = await _repository.getCategories();
      notifyListeners();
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
      await loadItems();
    }

    return result;
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
