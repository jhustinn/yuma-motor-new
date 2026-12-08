import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/service_order_model.dart';

class ServiceOrderRepository {
  final ApiClient _apiClient = ApiClient();

  Future<List<ServiceOrderModel>> getServiceOrders({String? status}) async {
    try {
      final response = await _apiClient.get(
        ApiConstants.serviceOrders,
        queryParameters: status != null ? {'status': status} : null,
      );

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ServiceOrderModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ServiceOrderRepository error: $e');
      rethrow;
    }
  }

  Future<List<ServiceOrderModel>> getActiveOrders() async {
    try {
      final response = await _apiClient.get(ApiConstants.serviceOrdersActive);

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ServiceOrderModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ServiceOrderRepository active error: $e');
      rethrow;
    }
  }

  Future<ServiceOrderModel?> getDetail(int id) async {
    try {
      final response = await _apiClient.get('${ApiConstants.serviceOrders}/$id');

      if (response.statusCode == 200 && response.data['status'] == true) {
        return ServiceOrderModel.fromJson(response.data['data']);
      }
      return null;
    } catch (e) {
      print('ServiceOrderRepository detail error: $e');
      rethrow;
    }
  }

  Future<bool> updateStatus(int id, String status) async {
    try {
      final response = await _apiClient.put(
        '${ApiConstants.serviceOrders}/$id/status',
        data: {'status': status},
      );
      return response.statusCode == 200;
    } catch (e) {
      print('ServiceOrderRepository updateStatus error: $e');
      return false;
    }
  }
}
