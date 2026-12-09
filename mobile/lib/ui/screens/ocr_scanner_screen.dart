import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import '../../core/constants/app_colors.dart';
import '../widgets/error_widgets.dart';

class OcrScannerScreen extends ConsumerStatefulWidget {
  const OcrScannerScreen({super.key});

  @override
  ConsumerState<OcrScannerScreen> createState() => _OcrScannerScreenState();
}

class _OcrScannerScreenState extends ConsumerState<OcrScannerScreen> {
  final ImagePicker _picker = ImagePicker();
  bool _isProcessing = false;
  String? _error;
  String? _extractedText;

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 600;

    return Scaffold(
      appBar: AppBar(title: const Text('OCR Scanner')),
      body: _isProcessing
          ? const Center(
              child: CircularProgressIndicator(
                valueColor: AlwaysStoppedAnimation(AppColors.primary),
              ),
            )
          : _error != null
              ? ErrorStateWidget(
                  message: 'Gagal mengekstrak teks',
                  errorDetails: _error,
                )
              : _extractedText != null
                  ? SingleChildScrollView(
                      padding: EdgeInsets.all(isMobile ? 16 : 24),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Card(
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: SelectableText(_extractedText!),
                            ),
                          ),
                          const SizedBox(height: 24),
                          FilledButton(
                            onPressed: () => setState(() => _extractedText = null),
                            child: const Text('Scan Lagi'),
                          ),
                        ],
                      ),
                    )
                  : Center(
                      child: Padding(
                        padding: EdgeInsets.symmetric(
                          horizontal: isMobile ? 24 : 48,
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.text_fields,
                              size: isMobile ? 64 : 80,
                              color: AppColors.primary,
                            ),
                            const SizedBox(height: 24),
                            Text(
                              'OCR Scanner',
                              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                                    fontWeight: FontWeight.w600,
                                  ),
                            ),
                            const SizedBox(height: 12),
                            Text(
                              'Ekstrak teks dari gambar secara otomatis',
                              textAlign: TextAlign.center,
                              style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                                    color: AppColors.textSecondary,
                                  ),
                            ),
                            const SizedBox(height: 48),
                            FilledButton.icon(
                              onPressed: () => _pickImage(ImageSource.camera),
                              icon: const Icon(Icons.camera_alt),
                              label: const Text('Ambil Foto'),
                            ),
                            const SizedBox(height: 12),
                            OutlinedButton.icon(
                              onPressed: () => _pickImage(ImageSource.gallery),
                              icon: const Icon(Icons.image),
                              label: const Text('Pilih dari Galeri'),
                            ),
                          ],
                        ),
                      ),
                    ),
    );
  }

  Future<void> _pickImage(ImageSource source) async {
    try {
      final pickedFile = await _picker.pickImage(source: source);
      if (pickedFile != null && mounted) {
        setState(() => _isProcessing = true);
        
        // Simulate OCR processing
        await Future.delayed(const Duration(seconds: 2));
        
        if (mounted) {
          setState(() {
            _isProcessing = false;
            _extractedText = 'Teks yang diekstrak dari gambar akan ditampilkan di sini.';
          });
        }
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _isProcessing = false;
        });
      }
    }
  }
}
