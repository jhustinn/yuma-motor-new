class DashboardModel {
  final double todayRevenue;
  final int todayTransactions;
  final double revenueGrowth;
  final int totalItems;
  final int totalServices;
  final int activeServices;
  final int lowStockItems;
  
  DashboardModel({
    required this.todayRevenue,
    required this.todayTransactions,
    required this.revenueGrowth,
    required this.totalItems,
    required this.totalServices,
    this.activeServices = 0,
    this.lowStockItems = 0,
  });
  
  factory DashboardModel.fromJson(Map<String, dynamic> json) {
    // Handle today_revenue which comes as {raw: number, formatted: string}
    double revenue = 0;
    if (json['today_revenue'] != null) {
      if (json['today_revenue'] is Map) {
        revenue = (json['today_revenue']['raw'] ?? 0).toDouble();
      } else {
        revenue = double.tryParse(json['today_revenue'].toString()) ?? 0;
      }
    }
    
    return DashboardModel(
      todayRevenue: revenue,
      todayTransactions: json['today_transactions'] ?? 0,
      revenueGrowth: (json['revenue_growth'] ?? 0).toDouble(),
      totalItems: json['total_items'] ?? 0,
      totalServices: json['total_services'] ?? 0,
      activeServices: json['active_services'] ?? json['pending_services'] ?? 0,
      lowStockItems: json['low_stock_items'] ?? json['low_stock'] ?? 0,
    );
  }
  
  String get formattedRevenue {
    return 'Rp ${_formatNumber(todayRevenue.toInt())}';
  }
  
  String _formatNumber(int number) {
    return number.toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
  }
  
  Map<String, dynamic> toJson() {
    return {
      'today_revenue': {'raw': todayRevenue.toInt(), 'formatted': formattedRevenue},
      'today_transactions': todayTransactions,
      'revenue_growth': revenueGrowth,
      'total_items': totalItems,
      'total_services': totalServices,
      'active_services': activeServices,
      'low_stock_items': lowStockItems,
    };
  }
}
