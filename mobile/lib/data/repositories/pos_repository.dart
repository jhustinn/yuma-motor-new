import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/item_model.dart';
import '../models/service_type_model.dart';

class PosRepository {
  final ApiClient _apiClient = ApiClient();

  Future<List<ItemModel>> searchItems(String keyword) async {
    try {
      final response = await _apiClient.get(
        ApiConstants.itemsSearch,
        queryParameters: {'q': keyword},
      );

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ItemModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('PosRepository searchItems error: $e');
      return [];
    }
  }

  Future<List<ServiceTypeModel>> searchServices(String keyword) async {
    try {
      final response = await _apiClient.get(
        ApiConstants.servicesSearch,
        queryParameters: {'q': keyword},
      );

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ServiceTypeModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('PosRepository searchServices error: $e');
      return [];
    }
  }

  Future<Map<String, dynamic>> createTransaction({
    required List<Map<String, dynamic>> items,
    required double paymentAmount,
    required String paymentMethod,
    String? customerName,
    String? customerPhone,
    String? vehicleInfo,
  }) async {
    try {
      final data = {
        'items': items,
        'payment_amount': paymentAmount,
        'payment_method': paymentMethod,
        if (customerName != null) 'customer_name': customerName,
        if (customerPhone != null) 'customer_phone': customerPhone,
        if (vehicleInfo != null) 'vehicle_info': vehicleInfo,
      };

      final response = await _apiClient.post(
        ApiConstants.transactionsCreate,
        data: data,
      );

      return {
        'success': response.statusCode == 201 && response.data['status'] == true,
        'message': response.data['message'] ?? 'Unknown error',
        'data': response.data['data'],
      };
    } catch (e) {
      print('PosRepository createTransaction error: $e');
      return {
        'success': false,
        'message': e.toString(),
      };
    }
  }
}
