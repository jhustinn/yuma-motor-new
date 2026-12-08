import 'dart:io';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:permission_handler/permission_handler.dart';
import '../../core/constants/app_colors.dart';
import '../../core/services/ocr_service.dart';
import '../../core/services/google_search_service.dart';

class OcrScannerScreen extends StatefulWidget {
  const OcrScannerScreen({super.key});

  @override
  State<OcrScannerScreen> createState() => _OcrScannerScreenState();
}

class _OcrScannerScreenState extends State<OcrScannerScreen> {
  final ImagePicker _picker = ImagePicker();
  final OcrService _ocrService = OcrService();
  final GoogleSearchService _searchService = GoogleSearchService();
  
  File? _imageFile;
  bool _isProcessing = false;
  String _processingStatus = '';
  String? _rawText;
  String? _error;

  @override
  void dispose() {
    _ocrService.dispose();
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
        maxWidth: 1920,
        maxHeight: 1920,
        imageQuality: 90,
      );

      if (pickedFile != null) {
        setState(() {
          _imageFile = File(pickedFile.path);
          _rawText = null;
          _error = null;
        });
        await _processImage();
      }
    } catch (e) {
      setState(() {
        _error = 'Gagal mengambil gambar: $e';
      });
    }
  }

  Future<void> _processImage() async {
    if (_imageFile == null) return;

    setState(() {
      _isProcessing = true;
      _processingStatus = 'Membaca teks dari gambar...';
      _error = null;
    });

    // Step 1: OCR
    final ocrResult = await _ocrService.processImage(_imageFile!);

    if (!ocrResult.success) {
      setState(() {
        _isProcessing = false;
        _error = ocrResult.error;
      });
      return;
    }

    setState(() {
      _rawText = ocrResult.rawText;
      _processingStatus = 'Mencari info produk di Google...';
    });

    // Step 2: Google Search (if we have text to search)
    GoogleSearchResult? searchResult;
    final searchQuery = _getSearchQuery(ocrResult);
    
    if (searchQuery.isNotEmpty) {
      searchResult = await _searchService.searchProduct(searchQuery);
    }

    setState(() {
      _isProcessing = false;
    });

    if (mounted) {
      _showResultDialog(ocrResult, searchResult);
    }
  }

  String _getSearchQuery(OcrResult ocrResult) {
    final data = ocrResult.parsedData ?? {};
    
    // Prioritize: code > name > raw text first line
    if (data['code'] != null && data['code'].toString().isNotEmpty) {
      return data['code'].toString();
    }
    if (data['name'] != null && data['name'].toString().isNotEmpty) {
      return data['name'].toString();
    }
    
    // Use first meaningful line from raw text
    final lines = (ocrResult.rawText ?? '').split('\n')
        .map((l) => l.trim())
        .where((l) => l.length > 3)
        .toList();
    
    if (lines.isNotEmpty) {
      return lines.first;
    }
    
    return '';
  }

  void _showResultDialog(OcrResult ocrResult, GoogleSearchResult? searchResult) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (context) => _OcrResultSheet(
        ocrResult: ocrResult,
        searchResult: searchResult,
        onConfirm: (data) {
          Navigator.pop(context);
          Navigator.pop(context, data);
        },
        onRetry: () {
          Navigator.pop(context);
          _pickImage(ImageSource.camera);
        },
        onSearchAgain: (query) async {
          Navigator.pop(context);
          setState(() {
            _isProcessing = true;
            _processingStatus = 'Mencari "$query" di Google...';
          });
          
          final newSearchResult = await _searchService.searchProduct(query);
          
          setState(() {
            _isProcessing = false;
          });
          
          if (mounted) {
            _showResultDialog(ocrResult, newSearchResult);
          }
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan Barang'),
      ),
      body: Column(
        children: [
          // Instructions
          Container(
            padding: const EdgeInsets.all(16),
            color: AppColors.info.withValues(alpha: 0.1),
            child: const Row(
              children: [
                Icon(Icons.info_outline, color: AppColors.info),
                SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Scan label/nota → OCR baca teks → Google cari info produk & harga otomatis',
                    style: TextStyle(fontSize: 13, color: AppColors.textSecondary),
                  ),
                ),
              ],
            ),
          ),

          // Image preview
          Expanded(
            child: _imageFile != null
                ? Stack(
                    fit: StackFit.expand,
                    children: [
                      Image.file(_imageFile!, fit: BoxFit.contain),
                      if (_isProcessing)
                        Container(
                          color: Colors.black54,
                          child: Center(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const CircularProgressIndicator(color: Colors.white),
                                const SizedBox(height: 16),
                                Text(
                                  _processingStatus,
                                  style: const TextStyle(color: Colors.white),
                                  textAlign: TextAlign.center,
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
                        Icon(Icons.document_scanner_outlined, size: 80, color: AppColors.textHint),
                        const SizedBox(height: 16),
                        const Text('Belum ada gambar', style: TextStyle(color: AppColors.textSecondary)),
                        const SizedBox(height: 8),
                        const Text('Scan untuk cari info produk otomatis', 
                          style: TextStyle(fontSize: 12, color: AppColors.textHint)),
                      ],
                    ),
                  ),
          ),

          if (_error != null)
            Container(
              padding: const EdgeInsets.all(12),
              color: AppColors.error.withValues(alpha: 0.1),
              child: Row(
                children: [
                  const Icon(Icons.error_outline, color: AppColors.error),
                  const SizedBox(width: 8),
                  Expanded(child: Text(_error!, style: const TextStyle(color: AppColors.error))),
                ],
              ),
            ),

          if (_rawText != null && _rawText!.isNotEmpty)
            ExpansionTile(
              title: const Text('Teks Terdeteksi'),
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  color: AppColors.background,
                  child: Text(_rawText!, style: const TextStyle(fontSize: 12, fontFamily: 'monospace')),
                ),
              ],
            ),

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


class _OcrResultSheet extends StatefulWidget {
  final OcrResult ocrResult;
  final GoogleSearchResult? searchResult;
  final Function(Map<String, dynamic>) onConfirm;
  final VoidCallback onRetry;
  final Function(String) onSearchAgain;

  const _OcrResultSheet({
    required this.ocrResult,
    this.searchResult,
    required this.onConfirm,
    required this.onRetry,
    required this.onSearchAgain,
  });

  @override
  State<_OcrResultSheet> createState() => _OcrResultSheetState();
}

class _OcrResultSheetState extends State<_OcrResultSheet> {
  late TextEditingController _codeController;
  late TextEditingController _nameController;
  late TextEditingController _hargaBeliController;
  late TextEditingController _hargaJualController;
  late TextEditingController _unitController;
  late TextEditingController _stockController;
  late TextEditingController _searchController;

  @override
  void initState() {
    super.initState();
    final ocrData = widget.ocrResult.parsedData ?? {};
    final searchData = widget.searchResult?.parsedProduct;
    
    // Merge OCR data with Google Search data (search takes priority for name/price)
    _codeController = TextEditingController(
      text: searchData?.partNumber ?? ocrData['code']?.toString() ?? '',
    );
    _nameController = TextEditingController(
      text: searchData?.name ?? ocrData['name']?.toString() ?? '',
    );
    
    // For harga_beli, use OCR data (from nota pembelian)
    _hargaBeliController = TextEditingController(
      text: ocrData['harga_beli'] != null ? _formatNumber(ocrData['harga_beli']) : '',
    );
    
    // For harga_jual, prefer Google search estimated price (market price)
    final hargaJual = searchData?.estimatedPrice ?? ocrData['harga_jual'];
    _hargaJualController = TextEditingController(
      text: hargaJual != null ? _formatNumber(hargaJual) : '',
    );
    
    _unitController = TextEditingController(text: ocrData['unit']?.toString() ?? 'pcs');
    _stockController = TextEditingController(text: ocrData['stock']?.toString() ?? '0');
    _searchController = TextEditingController(text: searchData?.name ?? ocrData['name']?.toString() ?? '');
  }

  String _formatNumber(dynamic value) {
    if (value == null) return '';
    final num = (value is double) ? value.toInt() : value;
    return num.toString().replaceAllMapped(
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
    _stockController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final hasOcrData = widget.ocrResult.parsedData != null &&
        (widget.ocrResult.parsedData!['name'] != null ||
            widget.ocrResult.parsedData!['harga_beli'] != null);
    final hasSearchData = widget.searchResult?.parsedProduct?.hasData ?? false;

    return DraggableScrollableSheet(
      initialChildSize: 0.9,
      minChildSize: 0.5,
      maxChildSize: 0.95,
      expand: false,
      builder: (context, scrollController) {
        return Container(
          padding: const EdgeInsets.all(16),
          child: ListView(
            controller: scrollController,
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

              // Status Header
              Row(
                children: [
                  Icon(
                    hasOcrData || hasSearchData ? Icons.check_circle : Icons.warning,
                    color: hasOcrData || hasSearchData ? AppColors.success : AppColors.warning,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          hasSearchData ? 'Data dari Google Search' : 
                          hasOcrData ? 'Data dari OCR' : 'Data Tidak Lengkap',
                          style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                        ),
                        if (hasSearchData && widget.searchResult!.parsedProduct!.priceSources.isNotEmpty)
                          Text(
                            '${widget.searchResult!.parsedProduct!.priceSources.length} sumber harga ditemukan',
                            style: const TextStyle(fontSize: 12, color: AppColors.textSecondary),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),

              // Manual Search
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _searchController,
                      decoration: const InputDecoration(
                        hintText: 'Cari produk lain...',
                        prefixIcon: Icon(Icons.search),
                        isDense: true,
                      ),
                      onSubmitted: (value) {
                        if (value.trim().isNotEmpty) {
                          widget.onSearchAgain(value.trim());
                        }
                      },
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filled(
                    onPressed: () {
                      if (_searchController.text.trim().isNotEmpty) {
                        widget.onSearchAgain(_searchController.text.trim());
                      }
                    },
                    icon: const Icon(Icons.search),
                  ),
                ],
              ),
              const SizedBox(height: 16),

              // Price Sources (if available)
              if (widget.searchResult?.parsedProduct?.priceSources.isNotEmpty ?? false) ...[
                const Text('Referensi Harga:', style: TextStyle(fontWeight: FontWeight.w600)),
                const SizedBox(height: 8),
                SizedBox(
                  height: 80,
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    itemCount: widget.searchResult!.parsedProduct!.priceSources.length,
                    itemBuilder: (context, index) {
                      final source = widget.searchResult!.parsedProduct!.priceSources[index];
                      return Container(
                        width: 160,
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
                            Text(
                              'Rp ${_formatNumber(source.price)}',
                              style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.primary),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              source.source,
                              style: const TextStyle(fontSize: 11, color: AppColors.textSecondary),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            Expanded(
                              child: Text(
                                source.title,
                                style: const TextStyle(fontSize: 10),
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 16),
              ],

              // Form fields
              TextField(
                controller: _codeController,
                decoration: const InputDecoration(
                  labelText: 'Kode Barang',
                  prefixIcon: Icon(Icons.qr_code),
                ),
                textCapitalization: TextCapitalization.characters,
              ),
              const SizedBox(height: 12),

              TextField(
                controller: _nameController,
                decoration: const InputDecoration(
                  labelText: 'Nama Barang',
                  prefixIcon: Icon(Icons.inventory_2),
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
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextField(
                      controller: _hargaJualController,
                      decoration: InputDecoration(
                        labelText: 'Harga Jual',
                        prefixText: 'Rp ',
                        suffixIcon: hasSearchData ? const Tooltip(
                          message: 'Dari Google Search',
                          child: Icon(Icons.public, size: 18, color: AppColors.info),
                        ) : null,
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),

              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _unitController,
                      decoration: const InputDecoration(
                        labelText: 'Satuan',
                        prefixIcon: Icon(Icons.straighten),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextField(
                      controller: _stockController,
                      decoration: const InputDecoration(
                        labelText: 'Stok Awal',
                        prefixIcon: Icon(Icons.inventory),
                      ),
                      keyboardType: TextInputType.number,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 24),

              // Action buttons
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: widget.onRetry,
                      icon: const Icon(Icons.camera_alt),
                      label: const Text('Scan Ulang'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 2,
                    child: ElevatedButton.icon(
                      onPressed: () {
                        final data = {
                          'code': _codeController.text.trim(),
                          'name': _nameController.text.trim(),
                          'harga_beli': _hargaBeliController.text.replaceAll('.', ''),
                          'harga_jual': _hargaJualController.text.replaceAll('.', ''),
                          'unit': _unitController.text.trim(),
                          'stock': _stockController.text.trim(),
                        };
                        widget.onConfirm(data);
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
}
