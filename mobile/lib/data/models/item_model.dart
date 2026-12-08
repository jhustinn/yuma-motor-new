class ItemModel {
  final int id;
  final String code;
  final String name;
  final String? category;
  final int? categoryId;
  final String unit;
  final int stock;
  final int minStock;
  final bool isLowStock;
  final double hargaJual;
  final double hpp;
  final double? hargaBeli;
  final double? ongkir;

  ItemModel({
    required this.id,
    required this.code,
    required this.name,
    this.category,
    this.categoryId,
    required this.unit,
    required this.stock,
    required this.minStock,
    required this.isLowStock,
    required this.hargaJual,
    required this.hpp,
    this.hargaBeli,
    this.ongkir,
  });

  factory ItemModel.fromJson(Map<String, dynamic> json) {
    double parsePrice(dynamic value) {
      if (value == null) return 0;
      if (value is Map) return (value['raw'] ?? 0).toDouble();
      return double.tryParse(value.toString()) ?? 0;
    }

    return ItemModel(
      id: json['id'] ?? 0,
      code: json['code'] ?? '',
      name: json['name'] ?? '',
      category: json['category'],
      categoryId: json['category_id'],
      unit: json['unit'] ?? 'pcs',
      stock: json['stock'] ?? 0,
      minStock: json['min_stock'] ?? 0,
      isLowStock: json['is_low_stock'] ?? false,
      hargaJual: parsePrice(json['harga_jual']),
      hpp: parsePrice(json['hpp']),
      hargaBeli: json['harga_beli'] != null ? parsePrice(json['harga_beli']) : null,
      ongkir: json['ongkir'] != null ? parsePrice(json['ongkir']) : null,
    );
  }
}

class CategoryModel {
  final int id;
  final String name;
  final String? description;

  CategoryModel({
    required this.id,
    required this.name,
    this.description,
  });

  factory CategoryModel.fromJson(Map<String, dynamic> json) {
    return CategoryModel(
      id: json['id'] ?? 0,
      name: json['name'] ?? '',
      description: json['description'],
    );
  }
}
