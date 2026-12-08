import 'package:flutter/material.dart';
import '../data/models/service_order_model.dart';
import '../data/repositories/service_order_repository.dart';

class ServiceOrderProvider extends ChangeNotifier {
  final ServiceOrderRepository _repository = ServiceOrderRepository();

  List<ServiceOrderModel> _orders = [];
  ServiceOrderModel? _selectedOrder;
  bool _isLoading = false;
  String? _error;
  String? _statusFilter;

  List<ServiceOrderModel> get orders => _orders;
  ServiceOrderModel? get selectedOrder => _selectedOrder;
  bool get isLoading => _isLoading;
  String? get error => _error;
  String? get statusFilter => _statusFilter;

  Future<void> loadOrders({String? status}) async {
    _isLoading = true;
    _error = null;
    _statusFilter = status;
    notifyListeners();

    try {
      _orders = await _repository.getServiceOrders(status: status);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data service order';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadActiveOrders() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      _orders = await _repository.getActiveOrders();
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data service order aktif';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> loadDetail(int id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      _selectedOrder = await _repository.getDetail(id);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat detail service order';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> updateStatus(int id, String status) async {
    try {
      final success = await _repository.updateStatus(id, status);
      if (success) {
        await loadOrders(status: _statusFilter);
      }
      return success;
    } catch (e) {
      _error = 'Gagal mengupdate status';
      notifyListeners();
      return false;
    }
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
