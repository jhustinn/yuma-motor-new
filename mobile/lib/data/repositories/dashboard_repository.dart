import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/dashboard_model.dart';

class DashboardRepository {
  final ApiClient _apiClient = ApiClient();
  
  Future<DashboardModel?> getDashboardStats() async {
    try {
      final response = await _apiClient.get(ApiConstants.dashboardStats);
      
      print('Dashboard response: ${response.data}');
      
      if (response.statusCode == 200 && response.data['status'] == true) {
        return DashboardModel.fromJson(response.data['data']);
      }
      return null;
    } catch (e) {
      print('Dashboard error: $e');
      rethrow;
    }
  }
}
