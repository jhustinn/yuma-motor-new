import 'dart:convert';
import 'package:hive_flutter/hive_flutter.dart';
import 'cache_model.dart';

/// Cache Service - Manages offline-first caching with TTL
class CacheService {
  static const String _cacheBoxName = 'cache_box';
  static const String _userBoxName = 'user_box';
  static const String _serviceBoxName = 'service_box';
  static const String _itemBoxName = 'item_box';

  late Box<CacheModel> _cacheBox;
  late Box<HiveUserModel> _userBox;
  late Box<HiveServiceModel> _serviceBox;
  late Box<HiveItemModel> _itemBox;

  static final CacheService _instance = CacheService._internal();

  CacheService._internal();

  factory CacheService() {
    return _instance;
  }

  /// Initialize cache service
  Future<void> init() async {
    try {
      Hive.registerAdapter(CacheModelAdapter());
      Hive.registerAdapter(HiveUserModelAdapter());
      Hive.registerAdapter(HiveServiceModelAdapter());
      Hive.registerAdapter(HiveItemModelAdapter());

      _cacheBox = await Hive.openBox<CacheModel>(_cacheBoxName);
      _userBox = await Hive.openBox<HiveUserModel>(_userBoxName);
      _serviceBox = await Hive.openBox<HiveServiceModel>(_serviceBoxName);
      _itemBox = await Hive.openBox<HiveItemModel>(_itemBoxName);

      // Clean expired cache on init
      await _cleanExpiredCache();
    } catch (e) {
      print('CacheService: Error initializing - $e');
    }
  }

  /// Save JSON data to cache with TTL (default 30 minutes)
  Future<void> setCache(
    String key,
    dynamic data, {
    int ttlMinutes = 30,
  }) async {
    try {
      final cacheModel = CacheModel(
        key: key,
        data: jsonEncode(data),
        createdAt: DateTime.now(),
        ttlMinutes: ttlMinutes,
      );
      await _cacheBox.put(key, cacheModel);
    } catch (e) {
      print('CacheService: Error setting cache for $key - $e');
    }
  }

  /// Get cached JSON data if not expired
  Future<dynamic> getCache(String key) async {
    try {
      final cached = _cacheBox.get(key);
      if (cached != null && !cached.isExpired) {
        return jsonDecode(cached.data);
      } else if (cached != null) {
        // Remove expired cache
        await _cacheBox.delete(key);
      }
      return null;
    } catch (e) {
      print('CacheService: Error getting cache for $key - $e');
      return null;
    }
  }

  /// Check if cache exists and is valid
  Future<bool> hasValidCache(String key) async {
    try {
      final cached = _cacheBox.get(key);
      if (cached != null && !cached.isExpired) {
        return true;
      } else if (cached != null) {
        await _cacheBox.delete(key);
      }
      return false;
    } catch (e) {
      print('CacheService: Error checking cache for $key - $e');
      return false;
    }
  }

  /// Clear specific cache
  Future<void> clearCache(String key) async {
    try {
      await _cacheBox.delete(key);
    } catch (e) {
      print('CacheService: Error clearing cache for $key - $e');
    }
  }

  /// Clear all cache
  Future<void> clearAllCache() async {
    try {
      await _cacheBox.clear();
    } catch (e) {
      print('CacheService: Error clearing all cache - $e');
    }
  }

  /// Save user to local storage
  Future<void> saveUser(HiveUserModel user) async {
    try {
      await _userBox.put('current_user', user);
    } catch (e) {
      print('CacheService: Error saving user - $e');
    }
  }

  /// Get saved user
  HiveUserModel? getUser() {
    try {
      return _userBox.get('current_user');
    } catch (e) {
      print('CacheService: Error getting user - $e');
      return null;
    }
  }

  /// Clear user (logout)
  Future<void> clearUser() async {
    try {
      await _userBox.delete('current_user');
    } catch (e) {
      print('CacheService: Error clearing user - $e');
    }
  }

  /// Save services list
  Future<void> saveServices(List<HiveServiceModel> services) async {
    try {
      await _serviceBox.clear();
      for (int i = 0; i < services.length; i++) {
        await _serviceBox.putAt(i, services[i]);
      }
    } catch (e) {
      print('CacheService: Error saving services - $e');
    }
  }

  /// Get services list
  List<HiveServiceModel> getServices() {
    try {
      return _serviceBox.values.toList();
    } catch (e) {
      print('CacheService: Error getting services - $e');
      return [];
    }
  }

  /// Save items list
  Future<void> saveItems(List<HiveItemModel> items) async {
    try {
      await _itemBox.clear();
      for (int i = 0; i < items.length; i++) {
        await _itemBox.putAt(i, items[i]);
      }
    } catch (e) {
      print('CacheService: Error saving items - $e');
    }
  }

  /// Get items list
  List<HiveItemModel> getItems() {
    try {
      return _itemBox.values.toList();
    } catch (e) {
      print('CacheService: Error getting items - $e');
      return [];
    }
  }

  /// Save single item
  Future<void> saveItem(HiveItemModel item) async {
    try {
      await _itemBox.put(item.id, item);
    } catch (e) {
      print('CacheService: Error saving item - $e');
    }
  }

  /// Get single item by ID
  HiveItemModel? getItem(String id) {
    try {
      return _itemBox.get(id);
    } catch (e) {
      print('CacheService: Error getting item - $e');
      return null;
    }
  }

  /// Clean expired cache entries
  Future<void> _cleanExpiredCache() async {
    try {
      final keysToDelete = <String>[];
      for (var key in _cacheBox.keys) {
        final cache = _cacheBox.get(key);
        if (cache != null && cache.isExpired) {
          keysToDelete.add(key);
        }
      }
      for (var key in keysToDelete) {
        await _cacheBox.delete(key);
      }
      print('CacheService: Cleaned ${keysToDelete.length} expired entries');
    } catch (e) {
      print('CacheService: Error cleaning expired cache - $e');
    }
  }

  /// Get cache statistics
  Map<String, int> getCacheStats() {
    return {
      'total_entries': _cacheBox.length,
      'users_cached': _userBox.length,
      'services_cached': _serviceBox.length,
      'items_cached': _itemBox.length,
    };
  }

  /// Close all boxes
  Future<void> close() async {
    try {
      await _cacheBox.close();
      await _userBox.close();
      await _serviceBox.close();
      await _itemBox.close();
    } catch (e) {
      print('CacheService: Error closing boxes - $e');
    }
  }
}
