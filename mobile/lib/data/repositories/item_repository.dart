import '../../core/network/api_client.dart';
import '../../core/constants/api_constants.dart';
import '../models/item_model.dart';

class ItemRepository {
  final ApiClient _apiClient = ApiClient();

  Future<List<ItemModel>> getItems({int? categoryId, String? search}) async {
    try {
      final params = <String, dynamic>{};
      if (categoryId != null) params['category_id'] = categoryId;
      if (search != null) params['search'] = search;

      final response = await _apiClient.get(
        ApiConstants.items,
        queryParameters: params.isNotEmpty ? params : null,
      );

      print('Items response status: ${response.statusCode}');
      print('Items response data type: ${response.data.runtimeType}');

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ItemModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ItemRepository getItems error: $e');
      rethrow;
    }
  }

  Future<List<CategoryModel>> getCategories() async {
    try {
      final response = await _apiClient.get(ApiConstants.itemsCategories);

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => CategoryModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ItemRepository getCategories error: $e');
      rethrow;
    }
  }

  Future<List<ItemModel>> getLowStock() async {
    try {
      final response = await _apiClient.get(ApiConstants.itemsLowStock);

      if (response.statusCode == 200 && response.data['status'] == true) {
        final List<dynamic> data = response.data['data'] ?? [];
        return data.map((json) => ItemModel.fromJson(json)).toList();
      }
      return [];
    } catch (e) {
      print('ItemRepository getLowStock error: $e');
      rethrow;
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
    double? risiko,
    int? stock,
    int? minStock,
  }) async {
    try {
      final data = {
        'code': code,
        'name': name,
        'unit': unit,
        'harga_beli': hargaBeli,
        'harga_jual': hargaJual,
        if (categoryId != null) 'category_id': categoryId,
        if (ongkir != null) 'ongkir': ongkir,
        if (risiko != null) 'risiko': risiko,
        if (stock != null) 'stock': stock,
        if (minStock != null) 'min_stock': minStock,
      };

      final response = await _apiClient.post(ApiConstants.itemsCreate, data: data);

      return {
        'success': response.statusCode == 201 && response.data['status'] == true,
        'message': response.data['message'] ?? 'Unknown error',
        'data': response.data['data'],
      };
    } catch (e) {
      print('ItemRepository createItem error: $e');
      return {
        'success': false,
        'message': e.toString(),
      };
    }
  }
}
