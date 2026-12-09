import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/pos_provider.dart';
import '../../data/models/cart_item_model.dart';
import '../widgets/shimmer_widgets.dart';
import '../widgets/error_widgets.dart';

class PosScreen extends ConsumerStatefulWidget {
  const PosScreen({super.key});

  @override
  ConsumerState<PosScreen> createState() => _PosScreenState();
}

class _PosScreenState extends ConsumerState<PosScreen> {
  final _searchController = TextEditingController();
  final _currencyFormat = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: 0,
  );

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 600;
    final posState = ref.watch(posProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Point of Sales'),
        elevation: 0,
      ),
      body: posState.error != null
          ? ErrorStateWidget(
              message: 'Gagal memuat keranjang',
              errorDetails: posState.error ?? 'Kesalahan tidak diketahui',
              onRetry: () => ref.refresh(posProvider),
            )
          : posState.isProcessing
              ? ShimmerListLoader(itemCount: 6)
              : posState.isEmpty
                  ? EmptyStateWidget(
                      message: 'Keranjang kosong',
                      subMessage: 'Tambahkan item untuk memulai penjualan',
                      icon: Icons.shopping_cart_outlined,
                    )
                  : isMobile
                      ? Column(
                          children: [
                            Expanded(
                              child: _buildCartList(posState.cart, context),
                            ),
                            _buildCheckoutFooter(posState.cart, context),
                          ],
                        )
                      : Row(
                          children: [
                            Expanded(
                              child: _buildCartList(posState.cart, context),
                            ),
                            SizedBox(
                              width: 300,
                              child: _buildCheckoutSidebar(posState.cart, context),
                            ),
                          ],
                        ),
    );
  }

  Widget _buildCartList(List<CartItemModel> cart, BuildContext context) {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: cart.length,
      itemBuilder: (context, index) {
        final item = cart[index];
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
                child: Text(
                  item.quantity.toString(),
                  style: Theme.of(context).textTheme.titleSmall?.copyWith(
                        color: AppColors.primary,
                        fontWeight: FontWeight.w600,
                      ),
                ),
              ),
            ),
            title: Text(item.name),
            subtitle: Text(
              _currencyFormat.format(item.price),
              style: Theme.of(context).textTheme.labelSmall?.copyWith(
                    color: AppColors.primary,
                  ),
            ),
            trailing: IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () => _showDeleteConfirm(context, item),
            ),
          ),
        );
      },
    );
  }

  Widget _buildCheckoutFooter(List<CartItemModel> cart, BuildContext context) {
    final total = cart.fold<double>(0, (sum, item) => sum + (item.price * item.quantity));

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Total:'),
              Text(
                _currencyFormat.format(total),
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w600,
                      color: AppColors.primary,
                    ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          FilledButton(
            onPressed: () => _showCheckoutConfirm(context, total),
            child: const Text('Checkout'),
          ),
        ],
      ),
    );
  }

  Widget _buildCheckoutSidebar(List<CartItemModel> cart, BuildContext context) {
    final total = cart.fold<double>(0, (sum, item) => sum + (item.price * item.quantity));

    return Container(
      decoration: BoxDecoration(
        border: Border(left: BorderSide(color: AppColors.border)),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Text(
              'Ringkasan',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w600,
                  ),
            ),
          ),
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              itemCount: cart.length,
              itemBuilder: (context, index) {
                final item = cart[index];
                return Padding(
                  padding: const EdgeInsets.only(bottom: 12),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          item.name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: Theme.of(context).textTheme.labelSmall,
                        ),
                      ),
                      Text(
                        _currencyFormat.format(item.price * item.quantity),
                        style: Theme.of(context).textTheme.labelSmall?.copyWith(
                              fontWeight: FontWeight.w600,
                            ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              border: Border(top: BorderSide(color: AppColors.border)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Total:'),
                    Text(
                      _currencyFormat.format(total),
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.w600,
                            color: AppColors.primary,
                          ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                FilledButton(
                  onPressed: () => _showCheckoutConfirm(context, total),
                  child: const Text('Checkout'),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _showDeleteConfirm(BuildContext context, CartItemModel item) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus Item?'),
        content: Text('Hapus ${item.name} dari keranjang?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              Navigator.pop(context);
              // ref.read(posProvider.notifier).removeItem(item.id);
            },
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
  }

  void _showCheckoutConfirm(BuildContext context, double total) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Konfirmasi Checkout'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text('Total: ${_currencyFormat.format(total)}'),
            const SizedBox(height: 12),
            const Text('Lanjutkan dengan checkout?'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () {
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('Checkout berhasil')),
              );
            },
            child: const Text('Checkout'),
          ),
        ],
      ),
    );
  }
}
