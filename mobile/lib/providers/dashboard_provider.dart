import 'package:flutter/material.dart';
import '../data/models/dashboard_model.dart';
import '../data/repositories/dashboard_repository.dart';

class DashboardProvider extends ChangeNotifier {
  final DashboardRepository _repository = DashboardRepository();
  
  DashboardModel? _dashboard;
  bool _isLoading = false;
  String? _error;
  
  DashboardModel? get dashboard => _dashboard;
  DashboardModel? get stats => _dashboard; // Alias for home screen
  bool get isLoading => _isLoading;
  String? get error => _error;
  
  Future<void> loadDashboard() async {
    _isLoading = true;
    _error = null;
    notifyListeners();
    
    try {
      _dashboard = await _repository.getDashboardStats();
      _isLoading = false;
      notifyListeners();
    } catch (e) {
      _error = 'Gagal memuat data dashboard';
      _isLoading = false;
      notifyListeners();
    }
  }
  
  Future<void> refresh() async {
    await loadDashboard();
  }
}
