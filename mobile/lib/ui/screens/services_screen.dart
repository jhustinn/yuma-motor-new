import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/service_order_provider.dart';
import '../../data/models/service_order_model.dart';
import '../widgets/shimmer_widgets.dart';
import '../widgets/error_widgets.dart';

class ServicesScreen extends ConsumerStatefulWidget {
  const ServicesScreen({super.key});

  @override
  ConsumerState<ServicesScreen> createState() => _ServicesScreenState();
}

class _ServicesScreenState extends ConsumerState<ServicesScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;

  final _tabs = [
    {'label': 'Semua', 'status': null},
    {'label': 'Pending', 'status': 'pending'},
    {'label': 'Proses', 'status': 'in_progress'},
    {'label': 'Selesai', 'status': 'completed'},
  ];

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: _tabs.length, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 600;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Pesanan Jasa'),
        bottom: TabBar(
          controller: _tabController,
          tabs: _tabs.map((tab) => Tab(text: tab['label'] as String)).toList(),
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: List.generate(
          _tabs.length,
          (index) => _ServiceOrdersTab(
            status: _tabs[index]['status'] as String?,
            isMobile: isMobile,
          ),
        ),
      ),
    );
  }
}

class _ServiceOrdersTab extends ConsumerWidget {
  final String? status;
  final bool isMobile;

  const _ServiceOrdersTab({
    this.status,
    required this.isMobile,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final ordersState = ref.watch(serviceOrderProvider);
    
    // Trigger load when status changes
    ref.listen(
      serviceOrderProvider,
      (previous, next) {
        if (status != ordersState.statusFilter) {
          ref.read(serviceOrderProvider.notifier).loadOrders(status: status);
        }
      },
    );

    if (ordersState.isLoading && ordersState.orders.isEmpty) {
      return ShimmerListLoader(itemCount: 6);
    }

    if (ordersState.error != null && ordersState.orders.isEmpty) {
      return ErrorStateWidget(
        message: 'Gagal memuat pesanan',
        errorDetails: ordersState.error,
        onRetry: () {
          ref.read(serviceOrderProvider.notifier).loadOrders(status: status, forceRefresh: true);
        },
      );
    }

    final filteredOrders = status == null 
        ? ordersState.orders 
        : ordersState.orders.where((o) => o.status == status).toList();

    if (filteredOrders.isEmpty) {
      return EmptyStateWidget(
        message: 'Tidak ada pesanan',
        icon: Icons.receipt_outlined,
      );
    }

    return RefreshIndicator(
      onRefresh: () async {
        ref.read(serviceOrderProvider.notifier).loadOrders(status: status, forceRefresh: true);
      },
      child: ListView.builder(
        padding: EdgeInsets.symmetric(
          horizontal: isMobile ? 16 : 24,
          vertical: 16,
        ),
        itemCount: filteredOrders.length,
        itemBuilder: (context, index) {
          final order = filteredOrders[index];
          final dateFormat = DateFormat('dd MMM yyyy, HH:mm');
          
          return Card(
            margin: const EdgeInsets.only(bottom: 12),
            child: ListTile(
              leading: Container(
                width: 50,
                height: 50,
                decoration: BoxDecoration(
                  color: _getStatusColor(order.status).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Center(
                  child: Icon(
                    _getStatusIcon(order.status),
                    color: _getStatusColor(order.status),
                  ),
                ),
              ),
              title: Text(order.serviceName),
              subtitle: Text(
                dateFormat.format(order.createdAt),
                style: Theme.of(context).textTheme.labelSmall,
              ),
              trailing: Chip(
                label: Text(_getStatusLabel(order.status)),
                backgroundColor: _getStatusColor(order.status).withValues(alpha: 0.2),
              ),
            ),
          );
        },
      ),
    );
  }

  Color _getStatusColor(String status) {
    switch (status) {
      case 'pending':
        return AppColors.warning;
      case 'in_progress':
        return AppColors.info;
      case 'completed':
        return AppColors.success;
      default:
        return AppColors.textSecondary;
    }
  }

  IconData _getStatusIcon(String status) {
    switch (status) {
      case 'pending':
        return Icons.schedule;
      case 'in_progress':
        return Icons.autorenew;
      case 'completed':
        return Icons.check_circle;
      default:
        return Icons.help_outline;
    }
  }

  String _getStatusLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Pending';
      case 'in_progress':
        return 'Proses';
      case 'completed':
        return 'Selesai';
      default:
        return 'Unknown';
    }
  }
}
