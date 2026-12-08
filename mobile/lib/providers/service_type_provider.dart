import 'package:flutter/material.dart';
import '../data/models/service_type_model.dart';
import '../data/repositories/service_type_repository.dart';

class ServiceTypeProvider extends ChangeNotifier {
  final ServiceTypeRepository _repository = ServiceTypeRepository();

  List<ServiceTypeModel> _services = [];
  bool _isLoading = false;
  String? _error;

  List<ServiceTypeModel> get services => _services;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> loadServices({String? search}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      _services = await _repository.getServices(search: search);
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data jasa';
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<Map<String, dynamic>> createService({
    required String code,
    required String name,
    required double hargaJual,
    double? hppPerJam,
    int? estimatedDuration,
  }) async {
    final result = await _repository.createService(
      code: code,
      name: name,
      hargaJual: hargaJual,
      hppPerJam: hppPerJam,
      estimatedDuration: estimatedDuration,
    );

    if (result['success']) {
      await loadServices();
    }

    return result;
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
