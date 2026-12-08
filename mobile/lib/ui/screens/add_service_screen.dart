import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import '../../core/constants/app_colors.dart';
import '../../providers/service_type_provider.dart';

class AddServiceScreen extends StatefulWidget {
  const AddServiceScreen({super.key});

  @override
  State<AddServiceScreen> createState() => _AddServiceScreenState();
}

class _AddServiceScreenState extends State<AddServiceScreen> {
  final _formKey = GlobalKey<FormState>();
  final _codeController = TextEditingController();
  final _nameController = TextEditingController();
  final _hargaJualController = TextEditingController();
  final _hppPerJamController = TextEditingController();
  final _durationController = TextEditingController(text: '60');

  bool _isLoading = false;

  @override
  void dispose() {
    _codeController.dispose();
    _nameController.dispose();
    _hargaJualController.dispose();
    _hppPerJamController.dispose();
    _durationController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    final provider = context.read<ServiceTypeProvider>();
    final result = await provider.createService(
      code: _codeController.text.trim().toUpperCase(),
      name: _nameController.text.trim(),
      hargaJual: double.parse(_hargaJualController.text.replaceAll('.', '')),
      hppPerJam: _hppPerJamController.text.isNotEmpty
          ? double.parse(_hppPerJamController.text.replaceAll('.', ''))
          : null,
      estimatedDuration: int.tryParse(_durationController.text) ?? 60,
    );

    setState(() => _isLoading = false);

    if (!mounted) return;

    if (result['success']) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Jasa berhasil ditambahkan'),
          backgroundColor: AppColors.success,
        ),
      );
      Navigator.pop(context, true);
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['message'] ?? 'Gagal menambahkan jasa'),
          backgroundColor: AppColors.error,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Tambah Jasa'),
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // Kode Jasa
            TextFormField(
              controller: _codeController,
              decoration: const InputDecoration(
                labelText: 'Kode Jasa *',
                hintText: 'Contoh: SRV001',
              ),
              textCapitalization: TextCapitalization.characters,
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Kode jasa wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Nama Jasa
            TextFormField(
              controller: _nameController,
              decoration: const InputDecoration(
                labelText: 'Nama Jasa *',
                hintText: 'Contoh: Ganti Oli + Filter',
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Nama jasa wajib diisi';
                }
                return null;
              },
            ),
            const SizedBox(height: 16),

            // Harga Jual
            TextFormField(
              controller: _hargaJualController,
              decoration: const InputDecoration(
                labelText: 'Harga Jual *',
                prefixText: 'Rp ',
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

            // HPP Per Jam (opsional)
            TextFormField(
              controller: _hppPerJamController,
              decoration: const InputDecoration(
                labelText: 'HPP Per Jam (opsional)',
                prefixText: 'Rp ',
                helperText: 'Biaya operasional per jam untuk jasa ini',
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [
                FilteringTextInputFormatter.digitsOnly,
                _ThousandsSeparatorInputFormatter(),
              ],
            ),
            const SizedBox(height: 16),

            // Estimasi Durasi
            TextFormField(
              controller: _durationController,
              decoration: const InputDecoration(
                labelText: 'Estimasi Durasi (menit)',
                suffixText: 'menit',
                helperText: 'Perkiraan waktu pengerjaan',
              ),
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            ),
            const SizedBox(height: 32),

            // Submit Button
            SizedBox(
              height: 50,
              child: ElevatedButton(
                onPressed: _isLoading ? null : _submit,
                child: _isLoading
                    ? const SizedBox(
                        width: 24,
                        height: 24,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : const Text('Simpan Jasa'),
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
