import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/item_provider.dart';
import 'smart_scan_screen.dart';
import 'barcode_scanner_screen.dart';

class AddItemScreen extends StatefulWidget {
  const AddItemScreen({super.key});

  @override
  State<AddItemScreen> createState() => _AddItemScreenState();
}

class _AddItemScreenState extends State<AddItemScreen> {
  final _formKey = GlobalKey<FormState>();
  final _codeController = TextEditingController();
  final _nameController = TextEditingController();
  final _unitController = TextEditingController(text: 'pcs');
  final _hargaBeliController = TextEditingController();
  final _hargaJualController = TextEditingController();
  final _ongkirController = TextEditingController();
  final _stockController = TextEditingController(text: '0');
  final _minStockController = TextEditingController(text: '5');

  int? _selectedCategoryId;
  bool _isLoading = false;

  @override
  void dispose() {
    _codeController.dispose();
    _nameController.dispose();
    _unitController.dispose();
    _hargaBeliController.dispose();
    _hargaJualController.dispose();
    _ongkirController.dispose();
    _stockController.dispose();
    _minStockController.dispose();
    super.dispose();
  }

  Future<void> _openSmartScan() async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(builder: (_) => const SmartScanScreen()),
    );

    if (result != null) {
      setState(() {
        if (result['code'] != null && result['code'].toString().isNotEmpty) {
          _codeController.text = result['code'].toString().toUpperCase();
        }
        if (result['name'] != null && result['name'].toString().isNotEmpty) {
          _nameController.text = result['name'].toString();
        }
        if (result['harga_beli'] != null && result['harga_beli'].toString().isNotEmpty) {
          _hargaBeliController.text = _formatNumber(result['harga_beli'].toString());
        }
        if (result['harga_jual'] != null && result['harga_jual'].toString().isNotEmpty) {
          _hargaJualController.text = _formatNumber(result['harga_jual'].toString());
        }
        if (result['unit'] != null && result['unit'].toString().isNotEmpty) {
          _unitController.text = result['unit'].toString();
        }
        if (result['stock'] != null && result['stock'].toString().isNotEmpty) {
          _stockController.text = result['stock'].toString();
        }
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Data dari Smart Scan berhasil diisi'),
            backgroundColor: AppColors.success,
          ),
        );
      }
    }
  }

  Future<void> _openBarcodeScanner() async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerScreen()),
    );

    if (result != null && result['barcode'] != null) {
      setState(() {
        _codeController.text = result['barcode'].toString().toUpperCase();
      });

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Barcode: ${result['barcode']} (${result['format'] ?? 'Unknown'})'),
            backgroundColor: AppColors.success,
          ),
        );
      }
    }
  }

  String _formatNumber(String value) {
    final cleanValue = value.replaceAll(RegExp(r'[^\d]'), '');
    if (cleanValue.isEmpty) return '';
    final number = int.tryParse(cleanValue);
    if (number == null) return cleanValue;
    return number.toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    final provider = context.read<ItemProvider>();
    final result = await provider.createItem(
      code: _codeController.text.trim().toUpperCase(),
      name: _nameController.text.trim(),
      unit: _unitController.text.trim(),
      hargaBeli: double.parse(_hargaBeliController.text.replaceAll('.', '')),
      hargaJual: double.parse(_hargaJualController.text.replaceAll('.', '')),
      categoryId: _selectedCategoryId,
      ongkir: _ongkirController.text.isNotEmpty
          ? double.parse(_ongkirController.text.replaceAll('.', ''))
          : null,
      stock: int.tryParse(_stockController.text) ?? 0,
      minStock: int.tryParse(_minStockController.text) ?? 5,
    );

    setState(() => _isLoading = false);

    if (!mounted) return;

    if (result['success']) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Barang berhasil ditambahkan'),
          backgroundColor: AppColors.success,
        ),
      );
      Navigator.pop(context, true);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['message'] ?? 'Gagal menambahkan barang'),
          backgroundColor: AppColors.error,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final categories = context.watch<ItemProvider>().categories;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Tambah Barang'),
        actions: [
          IconButton(
            onPressed: _openBarcodeScanner,
            icon: const Icon(Icons.qr_code_2),
            tooltip: 'Scan Barcode',
          ),
          IconButton(
            onPressed: _openSmartScan,
            icon: const Icon(Icons.image_search),
            tooltip: 'Smart Scan AI',
          ),
        ],
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Smart Scan Banner
            InkWell(
              onTap: _openSmartScan,
              borderRadius: BorderRadius.circular(12),
              child: Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      AppColors.primary,
                      AppColors.primary.withValues(alpha: 0.8),
                    ],
                  ),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Row(
                  children: [
                    Icon(Icons.auto_awesome, color: Colors.white, size: 32),
                    SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Text(
                                'Smart Scan AI',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
                              ),
                              SizedBox(width: 8),
                              Text(
                                'GRATIS',
                                style: TextStyle(
                                  color: Colors.greenAccent,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 10,
                                ),
                              ),
                            ],
                          ),
                          SizedBox(height: 4),
                          Text(
                            'Deteksi objek + Baca label + Cari harga otomatis',
                            style: TextStyle(
                              color: Colors.white70,
                              fontSize: 12,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Icon(Icons.arrow_forward_ios, color: Colors.white70, size: 16),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 24),

            // Kode Barang
            TextFormField(
              controller: _codeController,
              decoration: const InputDecoration(
                labelText: 'Kode Barang *',
                hintText: 'Contoh: BRG001',
                prefixIcon: Icon(Icons.qr_code),
              ),
              textCapitalization: TextCapitalization.characters,
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Kode barang wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Nama Barang
            TextFormField(
              controller: _nameController,
              decoration: const InputDecoration(
                labelText: 'Nama Barang *',
                hintText: 'Contoh: Oli Mesin 1L',
                prefixIcon: Icon(Icons.inventory_2),
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Nama barang wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Kategori
            DropdownButtonFormField<int>(
              value: _selectedCategoryId,
              decoration: const InputDecoration(
                labelText: 'Kategori',
                prefixIcon: Icon(Icons.category),
              ),
              items: [
                const DropdownMenuItem(value: null, child: Text('Pilih Kategori')),
                ...categories.map((cat) => DropdownMenuItem(
                      value: cat.id,
                      child: Text(cat.name),
                    )),
              ],
              onChanged: (value) {
                setState(() => _selectedCategoryId = value);
              },
            ),
            const SizedBox(height: 16),

            // Satuan
            TextFormField(
              controller: _unitController,
              decoration: const InputDecoration(
                labelText: 'Satuan *',
                hintText: 'Contoh: pcs, liter, kg',
                prefixIcon: Icon(Icons.straighten),
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Satuan wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Harga Beli
            TextFormField(
              controller: _hargaBeliController,
              decoration: const InputDecoration(
                labelText: 'Harga Beli *',
                prefixText: 'Rp ',
                prefixIcon: Icon(Icons.shopping_cart),
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                _ThousandsSeparatorInputFormatter(),
              ],
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Harga beli wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Ongkir
            TextFormField(
              controller: _ongkirController,
              decoration: const InputDecoration(
                labelText: 'Ongkir (opsional)',
                prefixText: 'Rp ',
                prefixIcon: Icon(Icons.local_shipping),
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                _ThousandsSeparatorInputFormatter(),
              ],
            ),
            const SizedBox(height: 16),

            // Harga Jual
            TextFormField(
              controller: _hargaJualController,
              decoration: const InputDecoration(
                labelText: 'Harga Jual *',
                prefixText: 'Rp ',
                prefixIcon: Icon(Icons.sell),
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                _ThousandsSeparatorInputFormatter(),
              ],
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Harga jual wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Stok & Min Stok
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _stockController,
                    decoration: const InputDecoration(
                      labelText: 'Stok Awal',
                      prefixIcon: Icon(Icons.inventory),
                    ),
                    keyboardType: TextInputType.number,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: TextFormField(
                    controller: _minStockController,
                    decoration: const InputDecoration(
                      labelText: 'Min. Stok',
                      prefixIcon: Icon(Icons.warning_amber),
                    ),
                    keyboardType: TextInputType.number,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 32),

            // Submit Button
            SizedBox(
              height: 50,
              child: ElevatedButton.icon(
                onPressed: _isLoading ? null : _submit,
                icon: _isLoading
                    ? const SizedBox(
                        width: 20,
                        height: 20,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Icon(Icons.save),
                label: Text(_isLoading ? 'Menyimpan...' : 'Simpan Barang'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ThousandsSeparatorInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(
    TextEditingValue oldValue,
    TextEditingValue newValue,
  ) {
    if (newValue.text.isEmpty) {
      return newValue;
    }

    final number = int.tryParse(newValue.text.replaceAll('.', ''));
    if (number == null) {
      return oldValue;
    }

    final formatted = number.toString().replaceAllMapped(
          RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
          (Match m) => '${m[1]}.',
        );

    return TextEditingValue(
      text: formatted,
      selection: TextSelection.collapsed(offset: formatted.length),
    );
  }
}
