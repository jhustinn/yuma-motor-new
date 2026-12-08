import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/service_type_model.dart';

class ServiceTypeRepository {
  final ApiClient _apiClient = ApiClient();

  Future<List<ServiceTypeModel>> getServices({String? search}) async {
    try {
      final params = <String, dynamic>{};
      if (search != null) params['search'] = search;

      final response = await _apiClient.get(
        ApiConstants.services,
        queryParameters: params.isNotEmpty ? params : null,
      );

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ServiceTypeModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ServiceTypeRepository getServices error: $e');
      rethrow;
    }
  }

  Future<Map<String, dynamic>> createService({
    required String code,
    required String name,
    required double hargaJual,
    double? hppPerJam,
    int? estimatedDuration,
  }) async {
    try {
      final data = {
        'code': code,
        'name': name,
        'harga_jual': hargaJual,
        if (hppPerJam != null) 'hpp_per_jam': hppPerJam,
        if (estimatedDuration != null) 'estimated_duration': estimatedDuration,
      };

      final response = await _apiClient.post(ApiConstants.servicesCreate, data: data);

      return {
        'success': response.statusCode == 201 && response.data['status'] == true,
        'message': response.data['message'] ?? 'Unknown error',
        'data': response.data['data'],
      };
    } catch (e) {
      print('ServiceTypeRepository createService error: $e');
      return {
        'success': false,
        'message': e.toString(),
      };
    }
  }
}
