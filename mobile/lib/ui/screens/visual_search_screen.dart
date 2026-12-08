import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:cached_network_image/cached_network_image.dart';
import '../../core/constants/app_colors.dart';
import '../../core/services/vision_search_service.dart';

class VisualSearchScreen extends StatefulWidget {
  const VisualSearchScreen({super.key});

  @override
  State<VisualSearchScreen> createState() => _VisualSearchScreenState();
}

class _VisualSearchScreenState extends State<VisualSearchScreen> {
  final ImagePicker _picker = ImagePicker();
  final VisionSearchService _visionService = VisionSearchService();
  
  File? _imageFile;
  bool _isProcessing = false;
  VisionSearchResult? _result;
  String? _error;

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

      if (pickedFile != null) {
        setState(() {
          _imageFile = File(pickedFile.path);
          _result = null;
          _error = null;
        });
        await _analyzeImage();
      }
    } catch (e) {
      setState(() => _error = 'Gagal mengambil gambar: $e');
    }
  }

  Future<void> _analyzeImage() async {
    if (_imageFile == null) return;

    setState(() {
      _isProcessing = true;
      _error = null;
    });

    final result = await _visionService.analyzeImage(_imageFile!);

    setState(() {
      _isProcessing = false;
      if (result.success) {
        _result = result;
      } else {
        _error = result.error;
      }
    });

    if (result.success && mounted) {
      _showResultSheet();
    }
  }

  void _showResultSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => _ResultSheet(
        result: _result!,
        imageFile: _imageFile,
        onConfirm: (data) {
          Navigator.pop(context);
          Navigator.pop(context, data);
        },
        onRetry: () {
          Navigator.pop(context);
          _pickImage(ImageSource.camera);
        },
      ),
    );
  }

  String _formatPrice(double price) {
    return price.toInt().toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Visual Search'),
        actions: [
          if (_result != null)
            IconButton(
              icon: const Icon(Icons.check),
              onPressed: _showResultSheet,
            ),
        ],
      ),
      body: Column(
        children: [
          // Info banner
          Container(
            padding: const EdgeInsets.all(12),
            margin: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [AppColors.primary, AppColors.primary.withValues(alpha: 0.8)],
              ),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Row(
              children: [
                Icon(Icons.auto_awesome, color: Colors.white),
                SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Google Vision AI', 
                        style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                      Text('Foto produk → AI kenali → Cari harga otomatis',
                        style: TextStyle(color: Colors.white70, fontSize: 12)),
                    ],
                  ),
                ),
              ],
            ),
          ),

          // Image preview area
          Expanded(
            child: _imageFile != null
                ? Stack(
                    children: [
                      // Image
                      Center(
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(12),
                          child: Image.file(_imageFile!, fit: BoxFit.contain),
                        ),
                      ),
                      
                      // Processing overlay
                      if (_isProcessing)
                        Container(
                          color: Colors.black54,
                          child: const Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                CircularProgressIndicator(color: Colors.white),
                                SizedBox(height: 16),
                                Text('Menganalisis gambar dengan AI...',
                                  style: TextStyle(color: Colors.white)),
                                SizedBox(height: 4),
                                Text('Mencari produk serupa di internet',
                                  style: TextStyle(color: Colors.white70, fontSize: 12)),
                              ],
                            ),
                          ),
                        ),

                      // Quick result preview
                      if (_result != null && !_isProcessing)
                        Positioned(
                          bottom: 0,
                          left: 0,
                          right: 0,
                          child: Container(
                            margin: const EdgeInsets.all(12),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(12),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.1),
                                  blurRadius: 10,
                                ),
                              ],
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.check_circle, 
                                      color: AppColors.success, size: 20),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: Text(
                                        _result!.productName ?? 'Produk terdeteksi',
                                        style: const TextStyle(fontWeight: FontWeight.bold),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                  ],
                                ),
                                if (_result!.brand != null) ...[
                                  const SizedBox(height: 4),
                                  Text('Brand: ${_result!.brand}',
                                    style: const TextStyle(color: AppColors.textSecondary, fontSize: 12)),
                                ],
                                if (_result!.estimatedPrice != null) ...[
                                  const SizedBox(height: 4),
                                  Text('Rp ${_formatPrice(_result!.estimatedPrice!)}',
                                    style: const TextStyle(
                                      color: AppColors.primary,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 16,
                                    )),
                                ],
                                const SizedBox(height: 8),
                                SizedBox(
                                  width: double.infinity,
                                  child: ElevatedButton(
                                    onPressed: _showResultSheet,
                                    child: const Text('Lihat Detail & Gunakan'),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                    ],
                  )
                : Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(24),
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: 0.1),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(Icons.image_search, 
                            size: 64, color: AppColors.primary.withValues(alpha: 0.5)),
                        ),
                        const SizedBox(height: 24),
                        const Text('Foto Produk untuk Mencari',
                          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w600)),
                        const SizedBox(height: 8),
                        const Text('AI akan mengenali produk dan\nmencari harga di internet',
                          style: TextStyle(color: AppColors.textSecondary),
                          textAlign: TextAlign.center),
                      ],
                    ),
                  ),
          ),

          // Error message
          if (_error != null)
            Container(
              margin: const EdgeInsets.symmetric(horizontal: 12),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppColors.error.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Row(
                children: [
                  const Icon(Icons.error_outline, color: AppColors.error),
                  const SizedBox(width: 8),
                  Expanded(child: Text(_error!, style: const TextStyle(color: AppColors.error))),
                ],
              ),
            ),

          // Action buttons
          SafeArea(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _isProcessing ? null : () => _pickImage(ImageSource.gallery),
                      icon: const Icon(Icons.photo_library),
                      label: const Text('Galeri'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton.icon(
                      onPressed: _isProcessing ? null : () => _pickImage(ImageSource.camera),
                      icon: const Icon(Icons.camera_alt),
                      label: const Text('Ambil Foto'),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}


class _ResultSheet extends StatefulWidget {
  final VisionSearchResult result;
  final File? imageFile;
  final Function(Map<String, dynamic>) onConfirm;
  final VoidCallback onRetry;

  const _ResultSheet({
    required this.result,
    this.imageFile,
    required this.onConfirm,
    required this.onRetry,
  });

  @override
  State<_ResultSheet> createState() => _ResultSheetState();
}

class _ResultSheetState extends State<_ResultSheet> {
  late TextEditingController _codeController;
  late TextEditingController _nameController;
  late TextEditingController _hargaBeliController;
  late TextEditingController _hargaJualController;
  late TextEditingController _unitController;

  @override
  void initState() {
    super.initState();
    final r = widget.result;
    
    // Generate code from brand + timestamp
    String code = '';
    if (r.brand != null) {
      code = r.brand!.substring(0, r.brand!.length.clamp(0, 3)).toUpperCase();
    }
    code += DateTime.now().millisecondsSinceEpoch.toString().substring(8);
    
    _codeController = TextEditingController(text: code);
    _nameController = TextEditingController(text: r.productName ?? '');
    _hargaBeliController = TextEditingController();
    _hargaJualController = TextEditingController(
      text: r.estimatedPrice != null ? _formatNumber(r.estimatedPrice!) : '',
    );
    _unitController = TextEditingController(text: _guessUnit(r));
  }

  String _guessUnit(VisionSearchResult r) {
    final text = '${r.productName ?? ''} ${r.labels.join(' ')}'.toLowerCase();
    if (text.contains('liter') || text.contains('oli') || text.contains('oil')) return 'liter';
    if (text.contains('set')) return 'set';
    if (text.contains('pack') || text.contains('pak')) return 'pack';
    return 'pcs';
  }

  String _formatNumber(double value) {
    return value.toInt().toString().replaceAllMapped(
      RegExp(r'(\d{1,3})(?=(\d{3})+(?!\d))'),
      (Match m) => '${m[1]}.',
    );
  }

  @override
  void dispose() {
    _codeController.dispose();
    _nameController.dispose();
    _hargaBeliController.dispose();
    _hargaJualController.dispose();
    _unitController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final r = widget.result;

    return DraggableScrollableSheet(
      initialChildSize: 0.9,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      builder: (context, scrollController) {
        return Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
          ),
          child: ListView(
            controller: scrollController,
            padding: const EdgeInsets.all(16),
            children: [
              // Handle
              Center(
                child: Container(
                  width: 40, height: 4,
                  decoration: BoxDecoration(
                    color: AppColors.border,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 16),

              // Header with image
              Row(
                children: [
                  if (widget.imageFile != null)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(8),
                      child: Image.file(widget.imageFile!, width: 60, height: 60, fit: BoxFit.cover),
                    ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.auto_awesome, color: AppColors.primary, size: 18),
                            const SizedBox(width: 4),
                            const Text('Hasil AI Vision', 
                              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                          ],
                        ),
                        if (r.brand != null)
                          Container(
                            margin: const EdgeInsets.only(top: 4),
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                            decoration: BoxDecoration(
                              color: AppColors.info.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(4),
                            ),
                            child: Text(r.brand!, 
                              style: const TextStyle(fontSize: 12, color: AppColors.info)),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),

              // Labels detected
              if (r.labels.isNotEmpty) ...[
                const Text('Label Terdeteksi:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: r.labels.take(8).map((label) => Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(label, style: const TextStyle(fontSize: 11)),
                  )).toList(),
                ),
                const SizedBox(height: 16),
              ],

              // Price sources
              if (r.priceSources.isNotEmpty) ...[
                const Text('Referensi Harga:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                const SizedBox(height: 8),
                SizedBox(
                  height: 90,
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    itemCount: r.priceSources.length,
                    itemBuilder: (context, index) {
                      final source = r.priceSources[index];
                      return GestureDetector(
                        onTap: () {
                          setState(() {
                            _hargaJualController.text = _formatNumber(source.price);
                          });
                        },
                        child: Container(
                          width: 140,
                          margin: const EdgeInsets.only(right: 8),
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: AppColors.background,
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: AppColors.border),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                decoration: BoxDecoration(
                                  color: _getSourceColor(source.source),
                                  borderRadius: BorderRadius.circular(4),
                                ),
                                child: Text(source.source,
                                  style: const TextStyle(fontSize: 10, color: Colors.white)),
                              ),
                              const SizedBox(height: 4),
                              Text('Rp ${_formatNumber(source.price)}',
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                              const Spacer(),
                              Text(source.title,
                                style: const TextStyle(fontSize: 9, color: AppColors.textSecondary),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 8),
                const Text('Tap harga untuk menggunakan',
                  style: TextStyle(fontSize: 11, color: AppColors.textHint)),
                const SizedBox(height: 16),
              ],

              // Visual matches
              if (r.visualMatches.isNotEmpty) ...[
                const Text('Gambar Serupa:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                const SizedBox(height: 8),
                SizedBox(
                  height: 70,
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    itemCount: r.visualMatches.length,
                    itemBuilder: (context, index) {
                      return Container(
                        width: 70,
                        margin: const EdgeInsets.only(right: 8),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: CachedNetworkImage(
                            imageUrl: r.visualMatches[index].url,
                            fit: BoxFit.cover,
                            placeholder: (_, __) => Container(color: AppColors.background),
                            errorWidget: (_, __, ___) => Container(
                              color: AppColors.background,
                              child: const Icon(Icons.broken_image, size: 20),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 16),
              ],

              const Divider(),
              const SizedBox(height: 8),

              // Form fields
              const Text('Data Barang:', style: TextStyle(fontWeight: FontWeight.w600)),
              const SizedBox(height: 12),

              TextField(
                controller: _codeController,
                decoration: const InputDecoration(
                  labelText: 'Kode Barang',
                  prefixIcon: Icon(Icons.qr_code),
                  isDense: true,
                ),
                textCapitalization: TextCapitalization.characters,
              ),
              const SizedBox(height: 12),

              TextField(
                controller: _nameController,
                decoration: const InputDecoration(
                  labelText: 'Nama Barang',
                  prefixIcon: Icon(Icons.inventory_2),
                  isDense: true,
                ),
              ),
              const SizedBox(height: 12),

              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _hargaBeliController,
                      decoration: const InputDecoration(
                        labelText: 'Harga Beli',
                        prefixText: 'Rp ',
                        isDense: true,
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextField(
                      controller: _hargaJualController,
                      decoration: const InputDecoration(
                        labelText: 'Harga Jual',
                        prefixText: 'Rp ',
                        isDense: true,
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),

              TextField(
                controller: _unitController,
                decoration: const InputDecoration(
                  labelText: 'Satuan',
                  prefixIcon: Icon(Icons.straighten),
                  isDense: true,
                ),
              ),
              const SizedBox(height: 24),

              // Action buttons
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: widget.onRetry,
                      icon: const Icon(Icons.camera_alt),
                      label: const Text('Foto Ulang'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        widget.onConfirm({
                          'code': _codeController.text.trim(),
                          'name': _nameController.text.trim(),
                          'harga_beli': _hargaBeliController.text.replaceAll('.', ''),
                          'harga_jual': _hargaJualController.text.replaceAll('.', ''),
                          'unit': _unitController.text.trim(),
                          'stock': '0',
                        });
                      },
                      icon: const Icon(Icons.check),
                      label: const Text('Gunakan Data'),
                    ),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  Color _getSourceColor(String source) {
    switch (source.toLowerCase()) {
      case 'tokopedia': return const Color(0xFF42B549);
      case 'shopee': return const Color(0xFFEE4D2D);
      case 'bukalapak': return const Color(0xFFE31E52);
      case 'blibli': return const Color(0xFF0095DA);
      case 'lazada': return const Color(0xFF0F146D);
      default: return AppColors.textSecondary;
    }
  }
}
