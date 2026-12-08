import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/service_model.dart';

class ServiceRepository {
  final ApiClient _apiClient = ApiClient();
  
  Future<List<ServiceModel>> getServices({
    String? status,
    String? search,
    int page = 1,
    int limit = 20,
  }) async {
    try {
      final response = await _apiClient.get(
        ApiConstants.services,
        queryParameters: {
          if (status != null) 'status': status,
          if (search != null) 'search': search,
          'page': page,
          'limit': limit,
        },
      );
      
      if (response.statusCode == 200) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ServiceModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      rethrow;
    }
  }
  
  Future<ServiceModel?> getServiceDetail(int id) async {
    try {
      final response = await _apiClient.get('${ApiConstants.services}/$id');
      
      if (response.statusCode == 200) {
        return ServiceModel.fromJson(response.data['data']);
      }
      return null;
    } catch (e) {
      rethrow;
    }
  }
  
  Future<bool> updateServiceStatus(int id, String status) async {
    try {
      final response = await _apiClient.put(
        '${ApiConstants.services}/$id/status',
        data: {'status': status},
      );
      return response.statusCode == 200;
    } catch (e) {
      rethrow;
    }
  }
}
