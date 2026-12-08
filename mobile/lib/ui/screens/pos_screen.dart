import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/pos_provider.dart';
import '../../data/models/cart_item_model.dart';

class PosScreen extends StatefulWidget {
  const PosScreen({super.key});

  @override
  State<PosScreen> createState() => _PosScreenState();
}

class _PosScreenState extends State<PosScreen> {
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
    return Scaffold(
      appBar: AppBar(
        title: const Text('Point of Sales'),
        actions: [
          Consumer<PosProvider>(
            builder: (context, pos, _) {
              if (pos.cart.isNotEmpty) {
                return IconButton(
                  icon: const Icon(Icons.delete_outline),
                  onPressed: () => _confirmClearCart(context, pos),
                );
              }
              return const SizedBox.shrink();
            },
          ),
        ],
      ),
      body: Column(
        children: [
          // Search Bar
          Padding(
            padding: const EdgeInsets.all(16),
            child: TextField(
              controller: _searchController,
              decoration: InputDecoration(
                hintText: 'Cari barang atau jasa...',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _searchController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear),
                        onPressed: () {
                          _searchController.clear();
                          context.read<PosProvider>().clearSearch();
                        },
                      )
                    : null,
              ),
              onChanged: (value) {
                context.read<PosProvider>().searchItems(value);
              },
            ),
          ),

          // Search Results or Cart
          Expanded(
            child: Consumer<PosProvider>(
              builder: (context, pos, _) {
                if (_searchController.text.length >= 2) {
                  return _SearchResults(
                    pos: pos,
                    currencyFormat: _currencyFormat,
                    onClearSearch: () {
                      _searchController.clear();
                      pos.clearSearch();
                    },
                  );
                }
                return _CartView(
                  pos: pos,
                  currencyFormat: _currencyFormat,
                );
              },
            ),
          ),

          // Bottom Bar - Total & Checkout
          Consumer<PosProvider>(
            builder: (context, pos, _) {
              if (pos.cart.isEmpty) return const SizedBox.shrink();

              return Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.surface,
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.1),
                      blurRadius: 10,
                      offset: const Offset(0, -2),
                    ),
                  ],
                ),
                child: SafeArea(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            '${pos.itemCount} item',
                            style: const TextStyle(
                              color: AppColors.textSecondary,
                            ),
                          ),
                          Text(
                            _currencyFormat.format(pos.subtotal),
                            style: const TextStyle(
                              fontSize: 20,
                              fontWeight: FontWeight.bold,
                              color: AppColors.primary,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: () => _showCheckoutDialog(context, pos),
                          child: const Text('Bayar'),
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
        ],
      ),
    );
  }

  void _confirmClearCart(BuildContext context, PosProvider pos) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Hapus Keranjang?'),
        content: const Text('Semua item di keranjang akan dihapus.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () {
              pos.clearCart();
              Navigator.pop(context);
            },
            child: const Text('Hapus', style: TextStyle(color: AppColors.error)),
          ),
        ],
      ),
    );
  }

  void _showCheckoutDialog(BuildContext context, PosProvider pos) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (context) => _CheckoutSheet(
        pos: pos,
        currencyFormat: _currencyFormat,
      ),
    );
  }
}

class _SearchResults extends StatelessWidget {
  final PosProvider pos;
  final NumberFormat currencyFormat;
  final VoidCallback onClearSearch;

  const _SearchResults({
    required this.pos,
    required this.currencyFormat,
    required this.onClearSearch,
  });

  @override
  Widget build(BuildContext context) {
    if (pos.isSearching) {
      return const Center(child: CircularProgressIndicator());
    }

    final items = pos.searchItemResults;
    final services = pos.searchServiceResults;

    if (items.isEmpty && services.isEmpty) {
      return const Center(
        child: Text('Tidak ada hasil', style: TextStyle(color: AppColors.textSecondary)),
      );
    }

    return ListView(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      children: [
        if (items.isNotEmpty) ...[
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Text('Barang', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
          ...items.map((item) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  title: Text(item.name),
                  subtitle: Text('${item.code} • Stok: ${item.stock}'),
                  trailing: Text(
                    currencyFormat.format(item.hargaJual),
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      color: AppColors.primary,
                    ),
                  ),
                  onTap: item.stock > 0
                      ? () {
                          pos.addItem(item);
                          onClearSearch();
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text('${item.name} ditambahkan'),
                              duration: const Duration(seconds: 1),
                            ),
                          );
                        }
                      : null,
                  enabled: item.stock > 0,
                ),
              )),
        ],
        if (services.isNotEmpty) ...[
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 8),
            child: Text('Jasa', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
          ...services.map((service) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: AppColors.primary,
                    child: Icon(Icons.build, color: Colors.white, size: 20),
                  ),
                  title: Text(service.name),
                  subtitle: Text('${service.code} • ${service.durationText}'),
                  trailing: Text(
                    currencyFormat.format(service.hargaJual),
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      color: AppColors.primary,
                    ),
                  ),
                  onTap: () {
                    pos.addService(service);
                    onClearSearch();
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('${service.name} ditambahkan'),
                        duration: const Duration(seconds: 1),
                      ),
                    );
                  },
                ),
              )),
        ],
      ],
    );
  }
}

class _CartView extends StatelessWidget {
  final PosProvider pos;
  final NumberFormat currencyFormat;

  const _CartView({required this.pos, required this.currencyFormat});

  @override
  Widget build(BuildContext context) {
    if (pos.cart.isEmpty) {
      return const Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.shopping_cart_outlined, size: 64, color: AppColors.textHint),
            SizedBox(height: 16),
            Text('Keranjang kosong', style: TextStyle(color: AppColors.textSecondary)),
            SizedBox(height: 8),
            Text(
              'Cari barang atau jasa untuk ditambahkan',
              style: TextStyle(fontSize: 12, color: AppColors.textHint),
            ),
          ],
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      itemCount: pos.cart.length,
      itemBuilder: (context, index) {
        final item = pos.cart[index];
        return _CartItemCard(
          item: item,
          currencyFormat: currencyFormat,
          onIncrement: () => pos.incrementQuantity(index),
          onDecrement: () => pos.decrementQuantity(index),
          onRemove: () => pos.removeItem(index),
        );
      },
    );
  }
}

class _CartItemCard extends StatelessWidget {
  final CartItemModel item;
  final NumberFormat currencyFormat;
  final VoidCallback onIncrement;
  final VoidCallback onDecrement;
  final VoidCallback onRemove;

  const _CartItemCard({
    required this.item,
    required this.currencyFormat,
    required this.onIncrement,
    required this.onDecrement,
    required this.onRemove,
  });

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            // Icon
            Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: item.itemType == 'item'
                    ? AppColors.info.withValues(alpha: 0.1)
                    : AppColors.warning.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Icon(
                item.itemType == 'item' ? Icons.inventory_2 : Icons.build,
                color: item.itemType == 'item' ? AppColors.info : AppColors.warning,
                size: 20,
              ),
            ),
            const SizedBox(width: 12),

            // Info
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.name,
                    style: const TextStyle(fontWeight: FontWeight.w500),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    currencyFormat.format(item.price),
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),

            // Quantity controls
            Row(
              children: [
                IconButton(
                  icon: const Icon(Icons.remove_circle_outline),
                  onPressed: onDecrement,
                  iconSize: 24,
                  color: AppColors.textSecondary,
                ),
                Text(
                  '${item.quantity}',
                  style: const TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: 16,
                  ),
                ),
                IconButton(
                  icon: const Icon(Icons.add_circle_outline),
                  onPressed: item.canIncrement ? onIncrement : null,
                  iconSize: 24,
                  color: item.canIncrement ? AppColors.primary : AppColors.textHint,
                ),
              ],
            ),

            // Subtotal
            SizedBox(
              width: 80,
              child: Text(
                currencyFormat.format(item.subtotal),
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  color: AppColors.primary,
                ),
                textAlign: TextAlign.right,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _CheckoutSheet extends StatefulWidget {
  final PosProvider pos;
  final NumberFormat currencyFormat;

  const _CheckoutSheet({required this.pos, required this.currencyFormat});

  @override
  State<_CheckoutSheet> createState() => _CheckoutSheetState();
}

class _CheckoutSheetState extends State<_CheckoutSheet> {
  final _paymentController = TextEditingController();
  final _customerNameController = TextEditingController();
  final _customerPhoneController = TextEditingController();
  final _vehicleController = TextEditingController();
  String _paymentMethod = 'cash';

  @override
  void initState() {
    super.initState();
    _paymentController.text = widget.pos.subtotal.toInt().toString();
  }

  @override
  void dispose() {
    _paymentController.dispose();
    _customerNameController.dispose();
    _customerPhoneController.dispose();
    _vehicleController.dispose();
    super.dispose();
  }

  double get paymentAmount {
    return double.tryParse(_paymentController.text.replaceAll('.', '')) ?? 0;
  }

  double get change => paymentAmount - widget.pos.subtotal;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: Container(
        padding: const EdgeInsets.all(16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.border,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: 16),
            const Text(
              'Pembayaran',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 16),

            // Total
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Total', style: TextStyle(fontSize: 16)),
                Text(
                  widget.currencyFormat.format(widget.pos.subtotal),
                  style: const TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                    color: AppColors.primary,
                  ),
                ),
              ],
            ),
            const Divider(height: 24),

            // Customer info (optional)
            ExpansionTile(
              title: const Text('Info Pelanggan (opsional)'),
              tilePadding: EdgeInsets.zero,
              children: [
                TextField(
                  controller: _customerNameController,
                  decoration: const InputDecoration(
                    labelText: 'Nama Pelanggan',
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: _customerPhoneController,
                  decoration: const InputDecoration(
                    labelText: 'No. HP',
                    isDense: true,
                  ),
                  keyboardType: TextInputType.phone,
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: _vehicleController,
                  decoration: const InputDecoration(
                    labelText: 'Info Kendaraan',
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 8),
              ],
            ),
            const SizedBox(height: 8),

            // Payment method
            const Text('Metode Pembayaran'),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _PaymentMethodButton(
                    label: 'Tunai',
                    icon: Icons.money,
                    isSelected: _paymentMethod == 'cash',
                    onTap: () => setState(() => _paymentMethod = 'cash'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _PaymentMethodButton(
                    label: 'Transfer',
                    icon: Icons.account_balance,
                    isSelected: _paymentMethod == 'transfer',
                    onTap: () => setState(() => _paymentMethod = 'transfer'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _PaymentMethodButton(
                    label: 'QRIS',
                    icon: Icons.qr_code,
                    isSelected: _paymentMethod == 'qris',
                    onTap: () => setState(() => _paymentMethod = 'qris'),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Payment amount
            TextField(
              controller: _paymentController,
              decoration: const InputDecoration(
                labelText: 'Jumlah Bayar',
                prefixText: 'Rp ',
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              onChanged: (_) => setState(() {}),
            ),
            const SizedBox(height: 8),

            // Change
            if (change >= 0)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Kembalian'),
                  Text(
                    widget.currencyFormat.format(change),
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: AppColors.success,
                    ),
                  ),
                ],
              ),
            if (change < 0)
              Text(
                'Pembayaran kurang ${widget.currencyFormat.format(-change)}',
                style: const TextStyle(color: AppColors.error),
              ),
            const SizedBox(height: 16),

            // Checkout button
            SizedBox(
              width: double.infinity,
              height: 50,
              child: Consumer<PosProvider>(
                builder: (context, pos, _) {
                  return ElevatedButton(
                    onPressed: pos.isProcessing || change < 0
                        ? null
                        : () => _processCheckout(context, pos),
                    child: pos.isProcessing
                        ? const SizedBox(
                            width: 24,
                            height: 24,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Text('Proses Pembayaran'),
                  );
                },
              ),
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  Future<void> _processCheckout(BuildContext context, PosProvider pos) async {
    pos.setCustomerInfo(
      name: _customerNameController.text.isNotEmpty ? _customerNameController.text : null,
      phone: _customerPhoneController.text.isNotEmpty ? _customerPhoneController.text : null,
      vehicle: _vehicleController.text.isNotEmpty ? _vehicleController.text : null,
    );

    final result = await pos.checkout(paymentAmount, _paymentMethod);

    if (!context.mounted) return;

    Navigator.pop(context);

    if (result['success']) {
      _showSuccessDialog(context, result['data']);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['message'] ?? 'Gagal memproses transaksi'),
          backgroundColor: AppColors.error,
        ),
      );
    }
  }

  void _showSuccessDialog(BuildContext context, Map<String, dynamic>? data) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.check_circle, color: AppColors.success, size: 28),
            SizedBox(width: 8),
            Text('Transaksi Berhasil'),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('No. Invoice: ${data?['invoice_number'] ?? '-'}'),
            const SizedBox(height: 8),
            Text('Total: ${data?['total']?['formatted'] ?? '-'}'),
            Text('Kembalian: ${data?['payment_change']?['formatted'] ?? '-'}'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('OK'),
          ),
        ],
      ),
    );
  }
}

class _PaymentMethodButton extends StatelessWidget {
  final String label;
  final IconData icon;
  final bool isSelected;
  final VoidCallback onTap;

  const _PaymentMethodButton({
    required this.label,
    required this.icon,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.primary.withValues(alpha: 0.1) : AppColors.surface,
          border: Border.all(
            color: isSelected ? AppColors.primary : AppColors.border,
          ),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Column(
          children: [
            Icon(
              icon,
              color: isSelected ? AppColors.primary : AppColors.textSecondary,
            ),
            const SizedBox(height: 4),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                color: isSelected ? AppColors.primary : AppColors.textSecondary,
                fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
