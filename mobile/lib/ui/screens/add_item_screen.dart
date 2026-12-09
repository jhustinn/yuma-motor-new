import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/item_provider.dart';
import '../widgets/error_widgets.dart';
import 'barcode_scanner_screen.dart';

class AddItemScreen extends ConsumerStatefulWidget {
  const AddItemScreen({super.key});

  @override
  ConsumerState<AddItemScreen> createState() => _AddItemScreenState();
}

class _AddItemScreenState extends ConsumerState<AddItemScreen> {
  final _formKey = GlobalKey<FormState>();
  final _codeController = TextEditingController();
  final _nameController = TextEditingController();
  final _unitController = TextEditingController(text: 'pcs');
  final _hargaBeliController = TextEditingController();
  final _hargaJualController = TextEditingController();
  final _stockController = TextEditingController(text: '0');

  bool _isLoading = false;
  String? _errorMessage;

  @override
  void dispose() {
    _codeController.dispose();
    _nameController.dispose();
    _unitController.dispose();
    _hargaBeliController.dispose();
    _hargaJualController.dispose();
    _stockController.dispose();
    super.dispose();
  }

  Future<void> _openBarcodeScanner() async {
    final result = await Navigator.push<Map<String, dynamic>>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerScreen()),
    );

    if (result != null && result['barcode'] != null) {
      setState(() => _codeController.text = result['barcode'].toString().toUpperCase());
    }
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      // TODO: Implement actual API call via provider
      await Future.delayed(const Duration(seconds: 1));
      
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Item berhasil ditambahkan'),
          backgroundColor: AppColors.success,
        ),
      );
      Navigator.pop(context, true);
    } catch (e) {
      setState(() => _errorMessage = e.toString());
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 600;

    return Scaffold(
      appBar: AppBar(title: const Text('Tambah Barang')),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: EdgeInsets.symmetric(
                horizontal: isMobile ? 16 : 32,
                vertical: 24,
              ),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (_errorMessage != null)
                      ErrorStateWidget(
                        message: 'Gagal menambahkan item',
                        errorDetails: _errorMessage,
                      )
                    else ...[
                      TextFormField(
                        controller: _codeController,
                        decoration: InputDecoration(
                          labelText: 'Kode Barang *',
                          hintText: 'Contoh: BRG001',
                          suffixIcon: IconButton(
                            icon: const Icon(Icons.qr_code_2),
                            onPressed: _openBarcodeScanner,
                            tooltip: 'Scan Barcode',
                          ),
                        ),
                        validator: (v) => v?.isEmpty ?? true ? 'Wajib diisi' : null,
                      ),
                      const SizedBox(height: 16),
                      TextFormField(
                        controller: _nameController,
                        decoration: const InputDecoration(
                          labelText: 'Nama Barang *',
                        ),
                        validator: (v) => v?.isEmpty ?? true ? 'Wajib diisi' : null,
                      ),
                      const SizedBox(height: 16),
                      Row(
                        children: [
                          Expanded(
                            child: TextFormField(
                              controller: _unitController,
                              decoration: const InputDecoration(
                                labelText: 'Satuan',
                              ),
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: TextFormField(
                              controller: _stockController,
                              decoration: const InputDecoration(
                                labelText: 'Stok Awal',
                              ),
                              keyboardType: TextInputType.number,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      TextFormField(
                        controller: _hargaBeliController,
                        decoration: const InputDecoration(
                          labelText: 'Harga Beli *',
                          prefixText: 'Rp ',
                        ),
                        keyboardType: TextInputType.number,
                        validator: (v) => v?.isEmpty ?? true ? 'Wajib diisi' : null,
                      ),
                      const SizedBox(height: 16),
                      TextFormField(
                        controller: _hargaJualController,
                        decoration: const InputDecoration(
                          labelText: 'Harga Jual *',
                          prefixText: 'Rp ',
                        ),
                        keyboardType: TextInputType.number,
                        validator: (v) => v?.isEmpty ?? true ? 'Wajib diisi' : null,
                      ),
                      const SizedBox(height: 32),
                      FilledButton(
                        onPressed: _submit,
                        child: const Text('Tambahkan Barang'),
                      ),
                    ],
                  ],
                ),
              ),
            ),
    );
  }
}
