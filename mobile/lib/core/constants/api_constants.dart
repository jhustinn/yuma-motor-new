class ApiConstants {
  // Production: https://admin.yumamotor.my.id/api
  // Development: override via --dart-define=API_BASE_URL=http://192.168.1.250:8090
  // Local: adb reverse tcp:8090 tcp:8090 saat terhubung USB
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://admin.yumamotor.my.id',
  );
  static const String apiPath = '/api';

  // Auth endpoints
  static const String login = '/auth/login';
  static const String register = '/auth/register';
  static const String logout = '/auth/logout';

  // Items endpoints (barang)
  static const String items = '/items';
  static const String itemsSearch = '/items/search';
  static const String itemsCategories = '/items/categories';
  static const String itemsCreate = '/items/create';
  static const String itemsLowStock = '/items/low-stock';

  // Services endpoints (jenis layanan/jasa)
  static const String services = '/services';
  static const String servicesSearch = '/services/search';
  static const String servicesCreate = '/services/create';

  // Service Orders endpoints (order servis)
  static const String serviceOrders = '/service-orders';
  static const String serviceOrdersActive = '/service-orders/active';
  static const String serviceOrderCreate = '/service-orders/create';

  // Dashboard endpoints
  static const String dashboard = '/dashboard';
  static const String dashboardStats = '/dashboard/quick-stats';

  // Transactions / POS endpoints
  static const String transactions = '/transactions';
  static const String transactionsToday = '/transactions/today';
  static const String transactionsCreate = '/transactions/create';

  // Timeout
  static const int connectionTimeout = 30000;
  static const int receiveTimeout = 30000;
}
