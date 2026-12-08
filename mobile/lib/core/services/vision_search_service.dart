import 'dart:convert';
import 'dart:io';
import 'package:dio/dio.dart';

class VisionSearchService {
  static const String _apiKey = String.fromEnvironment('GOOGLE_API_KEY', defaultValue: '');
  static const String _visionUrl = 'https://vision.googleapis.com/v1/images:annotate';

  final Dio _dio = Dio();

  /// Analyze image using Google Cloud Vision API
  Future<VisionSearchResult> analyzeImage(File imageFile) async {
    try {
      // Convert image to base64
      final bytes = await imageFile.readAsBytes();
      final base64Image = base64Encode(bytes);

      // Request body for Vision API
      final requestBody = {
        'requests': [
          {
            'image': {'content': base64Image},
            'features': [
              {'type': 'WEB_DETECTION', 'maxResults': 10},
              {'type': 'LOGO_DETECTION', 'maxResults': 5},
              {'type': 'LABEL_DETECTION', 'maxResults': 10},
              {'type': 'TEXT_DETECTION', 'maxResults': 1},
            ],
          },
        ],
      };

      final response = await _dio.post(
        '$_visionUrl?key=$_apiKey',
        data: requestBody,
        options: Options(
          headers: {'Content-Type': 'application/json'},
        ),
      );

      if (response.statusCode == 200) {
        final data = response.data;
        final responses = data['responses'] as List<dynamic>?;
        
        if (responses != null && responses.isNotEmpty) {
          return _parseVisionResponse(responses.first);
        }
      }

      return VisionSearchResult(
        success: false,
        error: 'Failed to analyze image: ${response.statusCode}',
      );
    } on DioException catch (e) {
      String errorMsg = e.message ?? 'Network error';
      if (e.response?.data != null) {
        final errorData = e.response!.data;
        if (errorData is Map && errorData['error'] != null) {
          errorMsg = errorData['error']['message'] ?? errorMsg;
        }
      }
      return VisionSearchResult(success: false, error: errorMsg);
    } catch (e) {
      return VisionSearchResult(success: false, error: e.toString());
    }
  }

  VisionSearchResult _parseVisionResponse(Map<String, dynamic> response) {
    // Parse Web Detection (most useful for product search)
    final webDetection = response['webDetection'] as Map<String, dynamic>?;
    final logoAnnotations = response['logoAnnotations'] as List<dynamic>?;
    final labelAnnotations = response['labelAnnotations'] as List<dynamic>?;
    final textAnnotations = response['textAnnotations'] as List<dynamic>?;

    String? productName;
    String? brand;
    List<String> labels = [];
    List<WebEntity> webEntities = [];
    List<WebPage> webPages = [];
    List<VisualMatch> visualMatches = [];
    String? detectedText;

    // Extract detected text
    if (textAnnotations != null && textAnnotations.isNotEmpty) {
      detectedText = textAnnotations.first['description']?.toString();
    }

    // Extract brand from logo detection
    if (logoAnnotations != null && logoAnnotations.isNotEmpty) {
      brand = logoAnnotations.first['description']?.toString();
    }

    // Extract labels
    if (labelAnnotations != null) {
      labels = labelAnnotations
          .map((l) => l['description']?.toString() ?? '')
          .where((l) => l.isNotEmpty)
          .toList();
    }

    // Extract web detection results
    if (webDetection != null) {
      // Web entities (product names, brands)
      final entities = webDetection['webEntities'] as List<dynamic>?;
      if (entities != null) {
        webEntities = entities.map((e) => WebEntity(
          description: e['description']?.toString() ?? '',
          score: (e['score'] as num?)?.toDouble() ?? 0,
        )).where((e) => e.description.isNotEmpty).toList();

        // Best guess for product name
        if (webEntities.isNotEmpty) {
          productName = webEntities.first.description;
        }
      }

      // Pages with matching images
      final pages = webDetection['pagesWithMatchingImages'] as List<dynamic>?;
      if (pages != null) {
        webPages = pages.take(10).map((p) => WebPage(
          url: p['url']?.toString() ?? '',
          title: p['pageTitle']?.toString() ?? '',
        )).where((p) => p.url.isNotEmpty).toList();
      }

      // Visually similar images
      final similar = webDetection['visuallySimilarImages'] as List<dynamic>?;
      if (similar != null) {
        visualMatches = similar.take(5).map((s) => VisualMatch(
          url: s['url']?.toString() ?? '',
        )).where((v) => v.url.isNotEmpty).toList();
      }

      // Best guess labels
      final bestGuess = webDetection['bestGuessLabels'] as List<dynamic>?;
      if (bestGuess != null && bestGuess.isNotEmpty) {
        productName = bestGuess.first['label']?.toString() ?? productName;
      }
    }

    // Parse product info from web pages
    final productInfo = _extractProductInfo(webPages, productName, brand);

    return VisionSearchResult(
      success: true,
      productName: productInfo.name ?? productName,
      brand: productInfo.brand ?? brand,
      estimatedPrice: productInfo.price,
      labels: labels,
      webEntities: webEntities,
      webPages: webPages,
      visualMatches: visualMatches,
      detectedText: detectedText,
      priceSources: productInfo.priceSources,
    );
  }

  ProductInfo _extractProductInfo(List<WebPage> pages, String? name, String? brand) {
    String? productName = name;
    String? productBrand = brand;
    double? price;
    List<PriceSource> priceSources = [];

    for (final page in pages) {
      final title = page.title.toLowerCase();
      final url = page.url.toLowerCase();

      // Extract prices from page titles
      final priceMatches = RegExp(
        r'(?:rp\.?|idr\.?)\s*(\d{1,3}(?:[.,]\d{3})*)',
        caseSensitive: false,
      ).allMatches(page.title);

      for (final match in priceMatches) {
        final priceStr = match.group(1)!.replaceAll(RegExp(r'[.,]'), '');
        final parsedPrice = double.tryParse(priceStr);
        
        if (parsedPrice != null && parsedPrice >= 1000 && parsedPrice <= 50000000) {
          String source = 'Unknown';
          if (url.contains('tokopedia')) source = 'Tokopedia';
          else if (url.contains('shopee')) source = 'Shopee';
          else if (url.contains('bukalapak')) source = 'Bukalapak';
          else if (url.contains('blibli')) source = 'Blibli';
          else if (url.contains('lazada')) source = 'Lazada';
          
          priceSources.add(PriceSource(
            price: parsedPrice,
            source: source,
            title: page.title,
            url: page.url,
          ));
        }
      }

      // Try to extract brand from known brands
      if (productBrand == null) {
        final brands = ['motul', 'yamalube', 'castrol', 'shell', 'pertamina', 
                       'federal', 'aspira', 'honda', 'yamaha', 'suzuki',
                       'ngk', 'denso', 'bosch', 'iridium', 'tdr', 'ktc'];
        for (final b in brands) {
          if (title.contains(b)) {
            productBrand = b.toUpperCase();
            break;
          }
        }
      }
    }

    // Calculate median price
    if (priceSources.isNotEmpty) {
      priceSources.sort((a, b) => a.price.compareTo(b.price));
      price = priceSources[priceSources.length ~/ 2].price;
    }

    return ProductInfo(
      name: productName,
      brand: productBrand,
      price: price,
      priceSources: priceSources,
    );
  }
}

class VisionSearchResult {
  final bool success;
  final String? productName;
  final String? brand;
  final double? estimatedPrice;
  final List<String> labels;
  final List<WebEntity> webEntities;
  final List<WebPage> webPages;
  final List<VisualMatch> visualMatches;
  final String? detectedText;
  final List<PriceSource> priceSources;
  final String? error;

  VisionSearchResult({
    required this.success,
    this.productName,
    this.brand,
    this.estimatedPrice,
    this.labels = const [],
    this.webEntities = const [],
    this.webPages = const [],
    this.visualMatches = const [],
    this.detectedText,
    this.priceSources = const [],
    this.error,
  });

  bool get hasProductInfo => productName != null || brand != null || estimatedPrice != null;
}

class WebEntity {
  final String description;
  final double score;
  WebEntity({required this.description, required this.score});
}

class WebPage {
  final String url;
  final String title;
  WebPage({required this.url, required this.title});
}

class VisualMatch {
  final String url;
  VisualMatch({required this.url});
}

class PriceSource {
  final double price;
  final String source;
  final String title;
  final String url;
  PriceSource({required this.price, required this.source, required this.title, required this.url});
}

class ProductInfo {
  final String? name;
  final String? brand;
  final double? price;
  final List<PriceSource> priceSources;
  ProductInfo({this.name, this.brand, this.price, this.priceSources = const []});
}
