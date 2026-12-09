import 'package:hive/hive.dart';

part 'cache_model.g.dart';

/// Generic cache model for storing API responses with TTL
@HiveType(typeId: 0)
class CacheModel {
  @HiveField(0)
  final String key;

  @HiveField(1)
  final String data; // JSON string

  @HiveField(2)
  final DateTime createdAt;

  @HiveField(3)
  final int ttlMinutes; // Time to live in minutes

  CacheModel({
    required this.key,
    required this.data,
    required this.createdAt,
    required this.ttlMinutes,
  });

  /// Check if cache is still valid
  bool get isExpired {
    final expiresAt = createdAt.add(Duration(minutes: ttlMinutes));
    return DateTime.now().isAfter(expiresAt);
  }

  /// Get remaining time in seconds
  int get remainingSeconds {
    final expiresAt = createdAt.add(Duration(minutes: ttlMinutes));
    final remaining = expiresAt.difference(DateTime.now()).inSeconds;
    return remaining > 0 ? remaining : 0;
  }
}

/// User model for authentication
@HiveType(typeId: 1)
class HiveUserModel {
  @HiveField(0)
  final String id;

  @HiveField(1)
  final String username;

  @HiveField(2)
  final String email;

  @HiveField(3)
  final String token;

  @HiveField(4)
  final String role;

  @HiveField(5)
  final DateTime lastLogin;

  HiveUserModel({
    required this.id,
    required this.username,
    required this.email,
    required this.token,
    required this.role,
    required this.lastLogin,
  });
}

/// Service model for caching service data
@HiveType(typeId: 2)
class HiveServiceModel {
  @HiveField(0)
  final String id;

  @HiveField(1)
  final String name;

  @HiveField(2)
  final String description;

  @HiveField(3)
  final double price;

  @HiveField(4)
  final DateTime createdAt;

  HiveServiceModel({
    required this.id,
    required this.name,
    required this.description,
    required this.price,
    required this.createdAt,
  });
}

/// Item model for inventory
@HiveType(typeId: 3)
class HiveItemModel {
  @HiveField(0)
  final String id;

  @HiveField(1)
  final String name;

  @HiveField(2)
  final String barcode;

  @HiveField(3)
  final int quantity;

  @HiveField(4)
  final double price;

  @HiveField(5)
  final String category;

  @HiveField(6)
  final DateTime lastUpdated;

  HiveItemModel({
    required this.id,
    required this.name,
    required this.barcode,
    required this.quantity,
    required this.price,
    required this.category,
    required this.lastUpdated,
  });
}
