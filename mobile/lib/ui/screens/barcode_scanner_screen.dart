import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:permission_handler/permission_handler.dart';
import '../../core/constants/app_colors.dart';
import '../../core/services/barcode_scan_service.dart';
import '../widgets/error_widgets.dart';

class BarcodeScannerScreen extends ConsumerStatefulWidget {
  const BarcodeScannerScreen({super.key});

  @override
  ConsumerState<BarcodeScannerScreen> createState() => _BarcodeScannerScreenState();
}

class _BarcodeScannerScreenState extends ConsumerState<BarcodeScannerScreen> {
  final ImagePicker _picker = ImagePicker();
  late final BarcodeScanService _scanService;
  
  File? _imageFile;
  bool _isProcessing = false;
  String _processingStep = '';
  String? _error;
  String? _scannedBarcode;
  String? _barcodeFormat;

  @override
  void initState() {
    super.initState();
    _scanService = BarcodeScanService();
  }

  @override
  void dispose() {
    _scanService.dispose();
    super.dispose();
  }

  Future<void> _pickImage(ImageSource source) async {
    try {
      if (source == ImageSource.camera) {
        final status = await Permission.camera.request();
        if (!status.isGranted) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(content: Text('Izin kamera diperlukan')),
            );
          }
          return;
        }
      }

      final XFile? pickedFile = await _picker.pickImage(
        source: source,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 85,
      );

      if (pickedFile != null && mounted) {
        setState(() {
          _imageFile = File(pickedFile.path);
          _error = null;
          _scannedBarcode = null;
        });
        await _scanBarcodeFromImage();
      }
    } catch (e) {
      _handleError('Gagal memilih gambar: \${e.toString()}');
    }
  }

  Future<void> _scanBarcodeFromImage() async {
    if (_imageFile == null) return;

    setState(() {
      _isProcessing = true;
      _processingStep = 'Memindai barcode...';
      _error = null;
    });

    try {
      setState(() => _processingStep = 'Mendeteksi barcode...');
      
      final result = await _scanService.scanBarcode(_imageFile!);

      if (!mounted) return;

      if (result.success && result.barcodeValue != null) {
        setState(() {
          _scannedBarcode = result.barcodeValue;
          _barcodeFormat = result.format;
          _isProcessing = false;
          _processingStep = '';
        });
      } else {
        _handleError(result.error ?? 'Barcode tidak ditemukan. Coba gambar lain.');
      }
    } catch (e) {
      _handleError('Error: \${e.toString()}');
    }
  }

  void _handleError(String message) {
    if (mounted) {
      setState(() {
        _error = message;
        _isProcessing = false;
      });
    }
  }

  void _submitBarcode() {
    if (_scannedBarcode != null) {
      Navigator.pop(context, {
        'barcode': _scannedBarcode,
        'format': _barcodeFormat,
      });
    }
  }

  void _retryCapture() {
    setState(() {
      _imageFile = null;
      _scannedBarcode = null;
      _error = null;
      _barcodeFormat = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 600;
    
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pemindai Barcode'),
        elevation: 0,
      ),
      body: _isProcessing
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const CircularProgressIndicator(
                    valueColor: AlwaysStoppedAnimation(AppColors.primary),
                  ),
                  const SizedBox(height: 16),
                  Text(_processingStep),
                ],
              ),
            )
          : _error != null
              ? ErrorStateWidget(
                  message: _error ?? 'Terjadi kesalahan',
                  onRetry: _imageFile != null ? _scanBarcodeFromImage : null,
                )
              : SingleChildScrollView(
                  padding: EdgeInsets.symmetric(
                    horizontal: isMobile ? 16 : 32,
                    vertical: 24,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Container(
                        height: isMobile ? 300 : 400,
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: AppColors.border, width: 2),
                          color: Theme.of(context).cardColor,
                        ),
                        child: _imageFile != null
                            ? ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.file(_imageFile!, fit: BoxFit.cover),
                              )
                            : Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Icon(
                                    Icons.qr_code_2,
                                    size: isMobile ? 48 : 64,
                                    color: AppColors.textHint,
                                  ),
                                  const SizedBox(height: 12),
                                  Text(
                                    'Ambil foto barcode',
                                    style: Theme.of(context).textTheme.bodyMedium,
                                  ),
                                ],
                              ),
                      ),
                      const SizedBox(height: 24),
                      if (_scannedBarcode != null) ...[
                        Card(
                          elevation: 2,
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.check_circle, color: AppColors.success),
                                    const SizedBox(width: 8),
                                    Text(
                                      'Barcode Terdeteksi',
                                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                                            fontWeight: FontWeight.w600,
                                            color: AppColors.success,
                                          ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 12),
                                Text('Format: \${_barcodeFormat ?? "Unknown"}'),
                                const SizedBox(height: 8),
                                SelectableText('Nilai: \$_scannedBarcode'),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),
                      ],
                      if (!_isProcessing) ...[
                        if (_scannedBarcode == null) ...[
                          FilledButton.icon(
                            onPressed: () => _pickImage(ImageSource.camera),
                            icon: const Icon(Icons.camera_alt),
                            label: const Text('Ambil dari Kamera'),
                          ),
                          const SizedBox(height: 12),
                          OutlinedButton.icon(
                            onPressed: () => _pickImage(ImageSource.gallery),
                            icon: const Icon(Icons.image),
                            label: const Text('Pilih dari Galeri'),
                          ),
                        ] else ...[
                          FilledButton(
                            onPressed: _submitBarcode,
                            child: const Text('Gunakan Barcode Ini'),
                          ),
                          const SizedBox(height: 12),
                          OutlinedButton(
                            onPressed: _retryCapture,
                            child: const Text('Coba Lagi'),
                          ),
                        ],
                      ],
                    ],
                  ),
                ),
    );
  }
}
