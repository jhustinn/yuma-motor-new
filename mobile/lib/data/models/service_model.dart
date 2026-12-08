class ServiceModel {
  final int id;
  final String noPolisi;
  final String namaCustomer;
  final String? noHp;
  final String jenisMotor;
  final String keluhan;
  final String status;
  final double totalBiaya;
  final DateTime tanggal;
  final String? mekanik;
  
  ServiceModel({
    required this.id,
    required this.noPolisi,
    required this.namaCustomer,
    this.noHp,
    required this.jenisMotor,
    required this.keluhan,
    required this.status,
    required this.totalBiaya,
    required this.tanggal,
    this.mekanik,
  });
  
  factory ServiceModel.fromJson(Map<String, dynamic> json) {
    return ServiceModel(
      id: json['id'] ?? 0,
      noPolisi: json['no_polisi'] ?? '',
      namaCustomer: json['nama_customer'] ?? '',
      noHp: json['no_hp'],
      jenisMotor: json['jenis_motor'] ?? '',
      keluhan: json['keluhan'] ?? '',
      status: json['status'] ?? 'pending',
      totalBiaya: double.tryParse(json['total_biaya']?.toString() ?? '0') ?? 0,
      tanggal: DateTime.tryParse(json['tanggal'] ?? '') ?? DateTime.now(),
      mekanik: json['mekanik'],
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'no_polisi': noPolisi,
      'nama_customer': namaCustomer,
      'no_hp': noHp,
      'jenis_motor': jenisMotor,
      'keluhan': keluhan,
      'status': status,
      'total_biaya': totalBiaya,
      'tanggal': tanggal.toIso8601String(),
      'mekanik': mekanik,
    };
  }
  
  String get statusLabel {
    switch (status) {
      case 'pending':
        return 'Menunggu';
      case 'in_progress':
        return 'Dikerjakan';
      case 'completed':
        return 'Selesai';
      case 'cancelled':
        return 'Dibatalkan';
      default:
        return status;
    }
  }
}
