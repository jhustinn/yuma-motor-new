import 'dart:convert';
import 'package:dio/dio.dart';
import '../constants/api_constants.dart';

class ApiClient {
  static final ApiClient _instance = ApiClient._internal();
  late Dio _dio;
  
  factory ApiClient() => _instance;
  
  ApiClient._internal() {
    _dio = Dio(BaseOptions(
      baseUrl: '${ApiConstants.baseUrl}${ApiConstants.apiPath}',
      connectTimeout: const Duration(milliseconds: ApiConstants.connectionTimeout),
      receiveTimeout: const Duration(milliseconds: ApiConstants.receiveTimeout),
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      // Accept plain text to handle non-JSON responses gracefully
      responseType: ResponseType.plain,
    ));
    
    _dio.interceptors.add(LogInterceptor(
      requestBody: true,
      responseBody: true,
    ));
    
    // Add interceptor to parse JSON response
    _dio.interceptors.add(InterceptorsWrapper(
      onResponse: (response, handler) {
        // Try to parse response as JSON
        if (response.data is String) {
          try {
            final jsonData = _parseJson(response.data as String);
            response.data = jsonData;
          } catch (e) {
            print('Failed to parse JSON response: ${response.data}');
            // Return error response with raw data
            response.data = {
              'status': false,
              'message': 'Invalid server response',
              'raw_response': response.data,
            };
          }
        }
        handler.next(response);
      },
    ));
  }
  
  dynamic _parseJson(String data) {
    // Remove any BOM or whitespace at the beginning
    String cleanData = data.trim();
    if (cleanData.startsWith('\uFEFF')) {
      cleanData = cleanData.substring(1);
    }
    
    // Try to find JSON start
    final jsonStart = cleanData.indexOf('{');
    final arrayStart = cleanData.indexOf('[');
    
    int start = -1;
    if (jsonStart >= 0 && arrayStart >= 0) {
      start = jsonStart < arrayStart ? jsonStart : arrayStart;
    } else if (jsonStart >= 0) {
      start = jsonStart;
    } else if (arrayStart >= 0) {
      start = arrayStart;
    }
    
    if (start > 0) {
      // There's something before JSON, log it and extract JSON
      print('Warning: Non-JSON content before response: ${cleanData.substring(0, start)}');
      cleanData = cleanData.substring(start);
    }
    
    if (start < 0) {
      throw FormatException('No JSON found in response: $data');
    }
    
    return jsonDecode(cleanData);
  }
  
  Dio get dio => _dio;
  
  void setAuthToken(String token) {
    _dio.options.headers['Authorization'] = 'Bearer $token';
  }
  
  void clearAuthToken() {
    _dio.options.headers.remove('Authorization');
  }
  
  Future<Response> get(String path, {Map<String, dynamic>? queryParameters}) async {
    return await _dio.get(path, queryParameters: queryParameters);
  }
  
  Future<Response> post(String path, {dynamic data}) async {
    return await _dio.post(path, data: data);
  }
  
  Future<Response> put(String path, {dynamic data}) async {
    return await _dio.put(path, data: data);
  }
  
  Future<Response> delete(String path) async {
    return await _dio.delete(path);
  }
}
