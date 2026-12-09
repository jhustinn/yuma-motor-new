import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/item_provider.dart';
import '../../providers/service_type_provider.dart';
import '../../data/models/item_model.dart';
import '../../data/models/service_type_model.dart';
import '../widgets/shimmer_widgets.dart';
import '../widgets/error_widgets.dart';
import 'add_item_screen.dart';
import 'add_service_screen.dart';

class InventoryScreen extends ConsumerStatefulWidget {
  const InventoryScreen({super.key});

  @override
  ConsumerState<InventoryScreen> createState() => _InventoryScreenState();
}

class _InventoryScreenState extends ConsumerState<InventoryScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final _currencyFormat = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: 0,
  );

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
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
        title: const Text('Inventori'),
        bottom: TabBar(
          controller: _tabController,
          tabs: const [
            Tab(text: 'Barang'),
            Tab(text: 'Jasa'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _ItemsTab(currencyFormat: _currencyFormat, isMobile: isMobile),
          _ServicesTab(currencyFormat: _currencyFormat, isMobile: isMobile),
        ],
      ),
      floatingActionButton: FloatingActionButton(
        onPressed: () => _showAddDialog(),
        child: const Icon(Icons.add),
      ),
    );
  }

  void _showAddDialog() {
    if (_tabController.index == 0) {
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const AddItemScreen()),
      );
    } else {
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const AddServiceScreen()),
      );
    }
  }
}

class _ItemsTab extends ConsumerWidget {
  final NumberFormat currencyFormat;
  final bool isMobile;

  const _ItemsTab({
    required this.currencyFormat,
    required this.isMobile,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final itemsAsync = ref.watch(itemsProvider);

    return itemsAsync.when(
      data: (items) {
        if (items.isEmpty) {
          return EmptyStateWidget(
            message: 'Belum ada barang',
            subMessage: 'Tambahkan barang untuk memulai',
            icon: Icons.inventory_2_outlined,
            actionLabel: 'Tambah Barang',
            onAction: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => const AddItemScreen()),
            ),
          );
        }

        return ListView.builder(
          padding: EdgeInsets.symmetric(
            horizontal: isMobile ? 16 : 24,
            vertical: 16,
          ),
          itemCount: items.length,
          itemBuilder: (context, index) {
            final item = items[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12),
              child: ListTile(
                leading: Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    color: AppColors.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Center(
                    child: Icon(Icons.inventory, color: AppColors.primary),
                  ),
                ),
                title: Text(item.name),
                subtitle: Text(
                  'Stok: ${item.stock} ${item.unit ?? ""}',
                  style: Theme.of(context).textTheme.labelSmall,
                ),
                trailing: Text(
                  currencyFormat.format(item.sellingPrice),
                  style: Theme.of(context).textTheme.labelSmall?.copyWith(
                        fontWeight: FontWeight.w600,
                        color: AppColors.primary,
                      ),
                ),
              ),
            );
          },
        );
      },
      loading: () => ShimmerListLoader(itemCount: 6),
      error: (err, st) => ErrorStateWidget(
        message: 'Gagal memuat barang',
        errorDetails: err.toString(),
        onRetry: () => ref.refresh(itemsProvider),
      ),
    );
  }
}

class _ServicesTab extends ConsumerWidget {
  final NumberFormat currencyFormat;
  final bool isMobile;

  const _ServicesTab({
    required this.currencyFormat,
    required this.isMobile,
  });

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final servicesAsync = ref.watch(serviceTypesProvider);

    return servicesAsync.when(
      data: (services) {
        if (services.isEmpty) {
          return EmptyStateWidget(
            message: 'Belum ada jasa',
            subMessage: 'Tambahkan jasa untuk memulai',
            icon: Icons.build_circle_outlined,
            actionLabel: 'Tambah Jasa',
            onAction: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => const AddServiceScreen()),
            ),
          );
        }

        return ListView.builder(
          padding: EdgeInsets.symmetric(
            horizontal: isMobile ? 16 : 24,
            vertical: 16,
          ),
          itemCount: services.length,
          itemBuilder: (context, index) {
            final service = services[index];
            return Card(
              margin: const EdgeInsets.only(bottom: 12),
              child: ListTile(
                leading: Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    color: AppColors.secondary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Center(
                    child: Icon(Icons.build, color: AppColors.secondary),
                  ),
                ),
                title: Text(service.name),
                subtitle: Text(
                  'Durasi: ${service.estimatedDuration} menit',
                  style: Theme.of(context).textTheme.labelSmall,
                ),
                trailing: Text(
                  currencyFormat.format(service.price),
                  style: Theme.of(context).textTheme.labelSmall?.copyWith(
                        fontWeight: FontWeight.w600,
                        color: AppColors.secondary,
                      ),
                ),
              ),
            );
          },
        );
      },
      loading: () => ShimmerListLoader(itemCount: 6),
      error: (err, st) => ErrorStateWidget(
        message: 'Gagal memuat jasa',
        errorDetails: err.toString(),
        onRetry: () => ref.refresh(serviceTypesProvider),
      ),
    );
  }
}
