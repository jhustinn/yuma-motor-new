import 'package:flutter/material.dart';
import '../data/models/service_model.dart';
import '../data/repositories/service_repository.dart';

class ServiceProvider extends ChangeNotifier {
  final ServiceRepository _repository = ServiceRepository();
  
  List<ServiceModel> _services = [];
  ServiceModel? _selectedService;
  bool _isLoading = false;
  String? _error;
  String? _statusFilter;
  
  List<ServiceModel> get services => _services;
  ServiceModel? get selectedService => _selectedService;
  bool get isLoading => _isLoading;
  String? get error => _error;
  String? get statusFilter => _statusFilter;
  
  Future<void> loadServices({String? status, String? search}) async {
    _isLoading = true;
    _error = null;
    _statusFilter = status;
    notifyListeners();
    
    try {
      _services = await _repository.getServices(status: status, search: search);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data servis';
      _isLoading = false;
      notifyListeners();
    }
  }
  
  Future<void> loadServiceDetail(int id) async {
    _isLoading = true;
    _error = null;
    notifyListeners();
    
    try {
      _selectedService = await _repository.getServiceDetail(id);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat detail servis';
      _isLoading = false;
      notifyListeners();
    }
  }
  
  Future<bool> updateStatus(int id, String status) async {
    try {
      final success = await _repository.updateServiceStatus(id, status);
      if (success) {
        await loadServices(status: _statusFilter);
      }
      return success;
    } catch (e) {
      _error = 'Gagal mengupdate status';
      notifyListeners();
      return false;
    }
  }
}
