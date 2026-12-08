import 'dart:io';
import 'dart:convert';
import 'package:google_mlkit_text_recognition/google_mlkit_text_recognition.dart';
import 'package:google_mlkit_object_detection/google_mlkit_object_detection.dart';
import 'package:dio/dio.dart';

/// Smart Scan Service - Uses Object Detection + OCR + Google Vision-like Search
/// Strategy:
/// 1. Object Detection (ML Kit) - Detect what object is in image
/// 2. OCR - Read any text/brand on the product
/// 3. Google Search with image description
class SmartScanService {
  final TextRecognizer _textRecognizer = TextRecognizer();
  late final ObjectDetector _objectDetector;
  final Dio _dio = Dio();

  static const String _googleApiKey = String.fromEnvironment('GOOGLE_API_KEY', defaultValue: '');
  static const String _searchEngineId = String.fromEnvironment('GOOGLE_SEARCH_ENGINE_ID', defaultValue: '');

  SmartScanService() {
    // Use default model for general object detection
    _objectDetector = ObjectDetector(
      options: ObjectDetectorOptions(
        mode: DetectionMode.single,
        classifyObjects: true,
        multipleObjects: true,
      ),
    );
  }

  /// Analyze image with multiple detection methods
  Future<SmartScanResult> analyzeImage(File imageFile) async {
    try {
      final inputImage = InputImage.fromFile(imageFile);

      // Step 1: Object Detection
      final objects = await _objectDetector.processImage(inputImage);
      
      // Step 2: OCR - Read text from image
      final recognizedText = await _textRecognizer.processImage(inputImage);
      final ocrText = recognizedText.text;

      // Step 3: Parse detected objects
      final detectedObjects = _parseObjects(objects);
      
      // Step 4: Extract brand/model from OCR
      final ocrData = _parseOcrData(ocrText);

      // Step 5: Build comprehensive search query
      final searchQuery = _buildSearchQuery(detectedObjects, ocrData, ocrText);

      // Step 6: Search Google for product info
      GoogleSearchData? searchData;
      if (searchQuery.isNotEmpty) {
        searchData = await _searchGoogle(searchQuery);
      }

      // Determine best product name
      String? productName;
      if (ocrData.fullName != null && ocrData.fullName!.isNotEmpty) {
        productName = ocrData.fullName;
      } else if (searchData?.productName != null) {
        productName = searchData!.productName;
      } else if (detectedObjects.isNotEmpty) {
        productName = detectedObjects.first.label;
      }

      // Determine category
      String? category = ocrData.category;
      if (category == null && detectedObjects.isNotEmpty) {
        category = _getCategoryFromObject(detectedObjects.first.label);
      }

      return SmartScanResult(
        success: true,
        labels: detectedObjects,
        ocrText: ocrText,
        searchQuery: searchQuery,
        productName: productName,
        brand: ocrData.brand,
        model: ocrData.model,
        estimatedPrice: searchData?.estimatedPrice,
        priceSources: searchData?.priceSources ?? [],
        unit: ocrData.unit,
        detectedCategory: category,
      );
    } catch (e) {
      return SmartScanResult(
        success: false,
        error: e.toString(),
      );
    }
  }

  /// Parse detected objects from ML Kit
  List<DetectedLabel> _parseObjects(List<DetectedObject> objects) {
    final labels = <DetectedLabel>[];
    
    for (final obj in objects) {
      for (final label in obj.labels) {
        // Translate to Indonesian/common name
        final translatedLabel = _translateObjectLabel(label.text);
        if (translatedLabel.isNotEmpty) {
          labels.add(DetectedLabel(
            label: translatedLabel,
            confidence: label.confidence,
            originalLabel: label.text,
          ));
        }
      }
    }
    
    // Sort by confidence
    labels.sort((a, b) => b.confidence.compareTo(a.confidence));
    
    // Remove duplicates
    final seen = <String>{};
    return labels.where((l) {
      if (seen.contains(l.label.toLowerCase())) return false;
      seen.add(l.label.toLowerCase());
      return true;
    }).toList();
  }

  /// Translate object labels to better names
  String _translateObjectLabel(String label) {
    final translations = {
      // Electronics
      'Mouse': 'Mouse Komputer',
      'Computer mouse': 'Mouse Komputer',
      'Keyboard': 'Keyboard',
      'Laptop': 'Laptop',
      'Mobile phone': 'Handphone',
      'Cell phone': 'Handphone',
      'Headphones': 'Headphone',
      'Earphones': 'Earphone',
      'Speaker': 'Speaker',
      'Monitor': 'Monitor',
      'Television': 'TV',
      'Remote control': 'Remote',
      'Camera': 'Kamera',
      'Watch': 'Jam Tangan',
      'Clock': 'Jam',
      
      // Household
      'Cup': 'Gelas/Mug',
      'Mug': 'Mug',
      'Bottle': 'Botol',
      'Bowl': 'Mangkok',
      'Plate': 'Piring',
      'Knife': 'Pisau',
      'Fork': 'Garpu',
      'Spoon': 'Sendok',
      'Scissors': 'Gunting',
      'Book': 'Buku',
      'Pen': 'Pulpen',
      'Pencil': 'Pensil',
      
      // Automotive
      'Car': 'Mobil',
      'Motorcycle': 'Motor',
      'Bicycle': 'Sepeda',
      'Tire': 'Ban',
      'Wheel': 'Roda',
      'Helmet': 'Helm',
      
      // Tools
      'Hammer': 'Palu',
      'Screwdriver': 'Obeng',
      'Wrench': 'Kunci Pas',
      'Pliers': 'Tang',
      
      // Clothing
      'Shoe': 'Sepatu',
      'Sneaker': 'Sepatu Sneaker',
      'Boot': 'Sepatu Boot',
      'Hat': 'Topi',
      'Glasses': 'Kacamata',
      'Sunglasses': 'Kacamata Hitam',
      'Bag': 'Tas',
      'Backpack': 'Tas Ransel',
      'Wallet': 'Dompet',
      
      // Food & Drink
      'Food': 'Makanan',
      'Drink': 'Minuman',
      'Fruit': 'Buah',
      'Vegetable': 'Sayuran',
      
      // Furniture
      'Chair': 'Kursi',
      'Table': 'Meja',
      'Desk': 'Meja Kerja',
      'Bed': 'Tempat Tidur',
      'Sofa': 'Sofa',
      'Lamp': 'Lampu',
      
      // Sports
      'Ball': 'Bola',
      'Racket': 'Raket',
      
      // Generic - keep as is
      'Fashion accessory': 'Aksesoris',
      'Home appliance': 'Peralatan Rumah',
      'Office supplies': 'Alat Tulis Kantor',
      'Toy': 'Mainan',
      'Game': 'Game',
      'Sports equipment': 'Peralatan Olahraga',
      'Musical instrument': 'Alat Musik',
      'Packaged goods': 'Barang Kemasan',
    };

    // Check exact match first
    if (translations.containsKey(label)) {
      return translations[label]!;
    }
    
    // Check case-insensitive
    final lowerLabel = label.toLowerCase();
    for (final entry in translations.entries) {
      if (entry.key.toLowerCase() == lowerLabel) {
        return entry.value;
      }
    }
    
    // Return original if no translation (but filter out generic ones)
    final genericLabels = {'goods', 'product', 'object', 'thing', 'item', 'unknown'};
    if (genericLabels.contains(lowerLabel)) {
      return '';
    }
    
    return label;
  }

  /// Get category from detected object
  String? _getCategoryFromObject(String objectLabel) {
    final lower = objectLabel.toLowerCase();
    
    // Electronics
    if (lower.contains('mouse') || lower.contains('keyboard')) return 'Elektronik - Komputer';
    if (lower.contains('headphone') || lower.contains('earphone') || lower.contains('speaker')) return 'Elektronik - Audio';
    if (lower.contains('handphone') || lower.contains('phone')) return 'Elektronik - HP';
    if (lower.contains('laptop') || lower.contains('monitor') || lower.contains('tv')) return 'Elektronik';
    
    // Automotive
    if (lower.contains('helm')) return 'Aksesoris Motor';
    if (lower.contains('ban') || lower.contains('tire')) return 'Ban & Velg';
    if (lower.contains('oli') || lower.contains('oil')) return 'Oli & Pelumas';
    
    // Household
    if (lower.contains('gelas') || lower.contains('mug') || lower.contains('botol')) return 'Peralatan Dapur';
    if (lower.contains('lampu')) return 'Lampu & Elektronik';
    
    // Tools
    if (lower.contains('obeng') || lower.contains('kunci') || lower.contains('tang') || lower.contains('palu')) {
      return 'Perkakas';
    }
    
    return null;
  }

  /// Build search query combining object detection and OCR
  String _buildSearchQuery(List<DetectedLabel> objects, _OcrParsedData ocrData, String rawOcrText) {
    final parts = <String>[];

    // Priority 1: Brand from OCR
    if (ocrData.brand != null) {
      parts.add(ocrData.brand!);
    }

    // Priority 2: Model from OCR
    if (ocrData.model != null) {
      parts.add(ocrData.model!);
    }

    // Priority 3: Detected object type
    if (objects.isNotEmpty) {
      // Add the most confident object detection
      final topObject = objects.first;
      // Use original English label for better Google search
      if (topObject.originalLabel != null) {
        parts.add(topObject.originalLabel!);
      } else {
        parts.add(topObject.label);
      }
    }

    // Priority 4: Specs from OCR
    parts.addAll(ocrData.specs);

    // Priority 5: Clean OCR text if nothing else found
    if (parts.isEmpty && rawOcrText.isNotEmpty) {
      final cleanedText = _extractMeaningfulText(rawOcrText);
      if (cleanedText.isNotEmpty) {
        parts.add(cleanedText);
      }
    }

    // Add "harga" for price search
    if (parts.isNotEmpty) {
      parts.add('harga indonesia');
    }

    return parts.join(' ');
  }

  /// Extract meaningful text from OCR
  String _extractMeaningfulText(String text) {
    final lines = text.split('\n')
        .map((l) => l.trim())
        .where((l) => l.length > 2 && l.length < 40)
        .where((l) => RegExp(r'[a-zA-Z]').hasMatch(l))
        .where((l) => !RegExp(r'^[\d\s\.\,\-\+]+$').hasMatch(l))
        .take(2)
        .toList();
    
    return lines.join(' ');
  }

  /// Parse OCR data for brand, model, specs
  _OcrParsedData _parseOcrData(String text) {
    final brand = _extractBrand(text);
    final model = _extractModel(text, brand);
    final specs = _extractSpecs(text);
    final category = _detectCategoryFromText(text);
    final unit = _detectUnit(text);

    String? fullName;
    if (brand != null || model != null) {
      final nameParts = <String>[];
      if (brand != null) nameParts.add(brand);
      if (model != null) nameParts.add(model);
      nameParts.addAll(specs);
      fullName = nameParts.join(' ');
    }

    return _OcrParsedData(
      brand: brand,
      model: model,
      fullName: fullName,
      specs: specs,
      category: category,
      unit: unit,
    );
  }

  /// Extract brand from OCR - comprehensive list
  String? _extractBrand(String text) {
    final brands = [
      // Computer Peripherals
      'rexus', 'logitech', 'razer', 'steelseries', 'corsair', 'hyperx', 'roccat',
      'fantech', 'nyk', 'armaggeddon', 'sades', 'dbe', 'robot', 'vortex',
      'a4tech', 'genius', 'microsoft', 'apple', 'asus rog', 'msi',
      
      // Electronics
      'samsung', 'lg', 'sony', 'jbl', 'bose', 'audio technica', 'sennheiser',
      'anker', 'baseus', 'ugreen', 'orico', 'vention', 'aukey',
      'xiaomi', 'realme', 'oppo', 'vivo', 'huawei', 'iphone',
      
      // Computers
      'asus', 'acer', 'lenovo', 'hp', 'dell', 'msi', 'gigabyte',
      
      // Automotive
      'motul', 'yamalube', 'castrol', 'shell', 'pertamina', 'federal',
      'enduro', 'top1', 'liqui moly', 'repsol', 'total', 'valvoline',
      'honda', 'yamaha', 'suzuki', 'kawasaki', 'vespa', 'tvs',
      'ngk', 'denso', 'bosch', 'iridium', 'champion',
      'aspira', 'indopart', 'tdr', 'ktc', 'uma racing',
      'michelin', 'bridgestone', 'dunlop', 'irc', 'fdr', 'corsa',
      'yuasa', 'gs', 'motobatt', 'kyt', 'ink', 'nhk', 'zeus', 'agv', 'shoei',
      
      // Tools
      'stanley', 'tekiro', 'krisbow', 'kenmaster', 'nankai', 'bosch', 'makita',
      
      // Household
      'ikea', 'ace', 'informa', 'tupperware', 'lock n lock', 'oxone',
      'philips', 'panasonic', 'sharp', 'toshiba', 'electrolux',
    ];

    final lower = text.toLowerCase();
    for (final brand in brands) {
      if (lower.contains(brand)) {
        return brand.toUpperCase();
      }
    }
    return null;
  }

  /// Extract model/product name
  String? _extractModel(String text, String? brand) {
    final lines = text.split('\n').map((l) => l.trim()).where((l) => l.isNotEmpty).toList();
    
    for (final line in lines) {
      if (brand != null && line.toUpperCase() == brand) continue;
      
      // Model patterns: RX-G7, MX518, G502, K70, etc
      if (RegExp(r'^[A-Z]{1,4}[-\s]?\d{1,4}[A-Z]?', caseSensitive: false).hasMatch(line)) {
        return line.length <= 20 ? line : line.substring(0, 20);
      }
    }
    
    // Return first meaningful line
    for (final line in lines.take(3)) {
      if (line.length >= 3 && line.length <= 30) {
        if (RegExp(r'[a-zA-Z]').hasMatch(line)) {
          if (brand == null || !line.toUpperCase().contains(brand)) {
            return line;
          }
        }
      }
    }
    
    return null;
  }

  /// Extract specs from OCR
  List<String> _extractSpecs(String text) {
    final specs = <String>[];
    
    // DPI (mouse)
    final dpi = RegExp(r'\b(\d{3,5}\s*DPI)\b', caseSensitive: false).firstMatch(text);
    if (dpi != null) specs.add(dpi.group(1)!);
    
    // Oil viscosity
    final viscosity = RegExp(r'\b(\d{1,2}W[-]?\d{2})\b', caseSensitive: false).firstMatch(text);
    if (viscosity != null) specs.add(viscosity.group(1)!);
    
    // Volume
    final volume = RegExp(r'\b(\d+(?:[.,]\d+)?\s*(?:L|liter|ml|mL))\b', caseSensitive: false).firstMatch(text);
    if (volume != null) specs.add(volume.group(1)!);
    
    // Wattage
    final watt = RegExp(r'\b(\d+\s*W(?:att)?)\b', caseSensitive: false).firstMatch(text);
    if (watt != null) specs.add(watt.group(1)!);
    
    // Size
    final size = RegExp(r'\b(\d+(?:\.\d+)?\s*(?:mm|cm|inch|"))\b', caseSensitive: false).firstMatch(text);
    if (size != null) specs.add(size.group(1)!);
    
    // Capacity (mAh for batteries)
    final mah = RegExp(r'\b(\d+\s*mAh)\b', caseSensitive: false).firstMatch(text);
    if (mah != null) specs.add(mah.group(1)!);

    return specs;
  }

  /// Detect category from text
  String? _detectCategoryFromText(String text) {
    final lower = text.toLowerCase();
    
    if (lower.contains('gaming') && lower.contains('mouse')) return 'Gaming Mouse';
    if (lower.contains('mouse')) return 'Mouse Komputer';
    if (lower.contains('keyboard')) return 'Keyboard';
    if (lower.contains('headset') || lower.contains('headphone')) return 'Audio';
    if (lower.contains('speaker')) return 'Speaker';
    if (lower.contains('oli') || lower.contains('oil')) return 'Oli & Pelumas';
    if (lower.contains('helm')) return 'Helm';
    if (lower.contains('ban') || lower.contains('tire')) return 'Ban';
    
    return null;
  }

  /// Detect unit
  String _detectUnit(String text) {
    final lower = text.toLowerCase();
    if (lower.contains('liter') || lower.contains(' l ')) return 'liter';
    if (lower.contains('set')) return 'set';
    if (lower.contains('pack') || lower.contains('pak')) return 'pack';
    if (lower.contains('pair') || lower.contains('pasang')) return 'pasang';
    return 'pcs';
  }

  /// Search Google
  Future<GoogleSearchData?> _searchGoogle(String query) async {
    try {
      final response = await _dio.get(
        'https://www.googleapis.com/customsearch/v1',
        queryParameters: {
          'key': _googleApiKey,
          'cx': _searchEngineId,
          'q': query,
          'num': 10,
          'lr': 'lang_id',
        },
      );

      if (response.statusCode == 200) {
        return _parseSearchResults(response.data);
      }
    } catch (e) {
      // Continue without search data
    }
    return null;
  }

  GoogleSearchData _parseSearchResults(Map<String, dynamic> data) {
    final items = data['items'] as List<dynamic>? ?? [];
    
    String? productName;
    double? estimatedPrice;
    List<PriceSource> priceSources = [];

    for (final item in items) {
      final title = item['title']?.toString() ?? '';
      final snippet = item['snippet']?.toString() ?? '';
      final link = item['link']?.toString() ?? '';
      final displayLink = item['displayLink']?.toString() ?? '';

      // Extract prices
      final priceMatches = RegExp(
        r'(?:rp\.?|idr\.?)\s*(\d{1,3}(?:[.,]\d{3})*)',
        caseSensitive: false,
      ).allMatches('$title $snippet');

      for (final match in priceMatches) {
        final priceStr = match.group(1)!.replaceAll(RegExp(r'[.,]'), '');
        final price = double.tryParse(priceStr);
        
        if (price != null && price >= 1000 && price <= 100000000) {
          String source = 'Web';
          if (displayLink.contains('tokopedia')) source = 'Tokopedia';
          else if (displayLink.contains('shopee')) source = 'Shopee';
          else if (displayLink.contains('bukalapak')) source = 'Bukalapak';
          else if (displayLink.contains('blibli')) source = 'Blibli';
          else if (displayLink.contains('lazada')) source = 'Lazada';
          
          priceSources.add(PriceSource(
            price: price,
            source: source,
            title: title,
            url: link,
          ));
        }
      }

      if (productName == null && title.isNotEmpty) {
        productName = title
            .replaceAll(RegExp(r'\s*[-|]\s*(tokopedia|shopee|bukalapak|blibli|lazada).*', caseSensitive: false), '')
            .replaceAll(RegExp(r'\s*[-|]\s*jual.*', caseSensitive: false), '')
            .trim();
      }
    }

    if (priceSources.isNotEmpty) {
      priceSources.sort((a, b) => a.price.compareTo(b.price));
      estimatedPrice = priceSources[priceSources.length ~/ 2].price;
    }

    return GoogleSearchData(
      productName: productName,
      estimatedPrice: estimatedPrice,
      priceSources: priceSources,
    );
  }

  void dispose() {
    _textRecognizer.close();
    _objectDetector.close();
  }
}


// Data classes
class SmartScanResult {
  final bool success;
  final List<DetectedLabel> labels;
  final String? ocrText;
  final String? searchQuery;
  final String? productName;
  final String? brand;
  final String? model;
  final double? estimatedPrice;
  final List<PriceSource> priceSources;
  final String? unit;
  final String? detectedCategory;
  final String? error;

  SmartScanResult({
    required this.success,
    this.labels = const [],
    this.ocrText,
    this.searchQuery,
    this.productName,
    this.brand,
    this.model,
    this.estimatedPrice,
    this.priceSources = const [],
    this.unit,
    this.detectedCategory,
    this.error,
  });

  bool get hasData => productName != null || brand != null || estimatedPrice != null;
}

class DetectedLabel {
  final String label;
  final double confidence;
  final String? originalLabel;
  
  DetectedLabel({
    required this.label,
    required this.confidence,
    this.originalLabel,
  });
}

class PriceSource {
  final double price;
  final String source;
  final String title;
  final String url;
  
  PriceSource({
    required this.price,
    required this.source,
    required this.title,
    required this.url,
  });
}

class GoogleSearchData {
  final String? productName;
  final double? estimatedPrice;
  final List<PriceSource> priceSources;
  
  GoogleSearchData({
    this.productName,
    this.estimatedPrice,
    this.priceSources = const [],
  });
}

class _OcrParsedData {
  final String? brand;
  final String? model;
  final String? fullName;
  final List<String> specs;
  final String? category;
  final String unit;
  
  _OcrParsedData({
    this.brand,
    this.model,
    this.fullName,
    this.specs = const [],
    this.category,
    this.unit = 'pcs',
  });
}
