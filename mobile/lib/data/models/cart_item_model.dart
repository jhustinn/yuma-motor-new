class CartItemModel {
  final int itemId;
  final String itemType; // 'item' or 'service'
  final String code;
  final String name;
  final String unit;
  final double price;
  int quantity;
  final int? stock; // Only for items

  CartItemModel({
    required this.itemId,
    required this.itemType,
    required this.code,
    required this.name,
    required this.unit,
    required this.price,
    this.quantity = 1,
    this.stock,
  });

  double get subtotal => price * quantity;

  Map<String, dynamic> toJson() {
    return {
      'item_id': itemId,
      'item_type': itemType,
      'quantity': quantity,
      'price': price,
    };
  }

  bool get canIncrement => stock == null || quantity < stock!;
  bool get canDecrement => quantity > 1;
}
