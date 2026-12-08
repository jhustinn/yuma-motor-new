class ServiceTypeModel {
  final int id;
  final String code;
  final String name;
  final double hargaJual;
  final int estimatedDuration;
  final String durationText;
  final double? hppPerJam;

  ServiceTypeModel({
    required this.id,
    required this.code,
    required this.name,
    required this.hargaJual,
    required this.estimatedDuration,
    required this.durationText,
    this.hppPerJam,
  });

  factory ServiceTypeModel.fromJson(Map<String, dynamic> json) {
    double parsePrice(dynamic value) {
      if (value == null) return 0;
      if (value is Map) return (value['raw'] ?? 0).toDouble();
      return double.tryParse(value.toString()) ?? 0;
    }

    return ServiceTypeModel(
      id: json['id'] ?? 0,
      code: json['code'] ?? '',
      name: json['name'] ?? '',
      hargaJual: parsePrice(json['harga_jual']),
      estimatedDuration: json['estimated_duration'] ?? 60,
      durationText: json['duration_text'] ?? '1 jam',
      hppPerJam: json['hpp_per_jam'] != null ? parsePrice(json['hpp_per_jam']) : null,
    );
  }
}
