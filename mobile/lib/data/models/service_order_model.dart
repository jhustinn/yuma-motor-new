class ServiceOrderModel {
  final int id;
  final String woNumber;
  final String date;
  final String customerName;
  final String vehiclePlate;
  final String vehicleType;
  final String status;
  final String statusLabel;
  final double total;
  final String totalFormatted;

  ServiceOrderModel({
    required this.id,
    required this.woNumber,
    required this.date,
    required this.customerName,
    required this.vehiclePlate,
    required this.vehicleType,
    required this.status,
    required this.statusLabel,
    required this.total,
    required this.totalFormatted,
  });

  factory ServiceOrderModel.fromJson(Map<String, dynamic> json) {
    double totalRaw = 0;
    String totalFmt = 'Rp 0';
    
    if (json['total'] != null) {
      if (json['total'] is Map) {
        totalRaw = (json['total']['raw'] ?? 0).toDouble();
        totalFmt = json['total']['formatted'] ?? 'Rp 0';
      } else {
        totalRaw = double.tryParse(json['total'].toString()) ?? 0;
        totalFmt = 'Rp ${totalRaw.toInt()}';
      }
    }

    return ServiceOrderModel(
      id: json['id'] ?? 0,
      woNumber: json['wo_number'] ?? '',
      date: json['date'] ?? '',
      customerName: json['customer_name'] ?? '',
      vehiclePlate: json['vehicle_plate'] ?? '',
      vehicleType: json['vehicle_type'] ?? '',
      status: json['status'] ?? 'pending',
      statusLabel: json['status_label'] ?? 'Pending',
      total: totalRaw,
      totalFormatted: totalFmt,
    );
  }

  DateTime get dateTime => DateTime.tryParse(date) ?? DateTime.now();
  
  String get serviceName => woNumber;
  
  DateTime get createdAt => dateTime;
}
