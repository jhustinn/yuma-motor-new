import 'package:dio/dio.dart';

class GoogleSearchService {
  static const String _apiKey = String.fromEnvironment('GOOGLE_API_KEY', defaultValue: '');
  static const String _searchEngineId = String.fromEnvironment('GOOGLE_SEARCH_ENGINE_ID', defaultValue: '');
  static const String _baseUrl = 'https://www.googleapis.com/customsearch/v1';

  final Dio _dio = Dio();

  /// Search Google for product information
  Future<GoogleSearchResult> searchProduct(String query) async {
    try {
      // Add sparepart/otomotif context to query for better results
      final searchQuery = '$query harga sparepart motor';
      
      final response = await _dio.get(
        _baseUrl,
        queryParameters: {
          'key': _apiKey,
          'cx': _searchEngineId,
          'q': searchQuery,
          'num': 10, // Get top 10 results
          'lr': 'lang_id', // Prefer Indonesian results
        },
      );

      if (response.statusCode == 200) {
        final data = response.data;
        final items = data['items'] as List<dynamic>? ?? [];
        
        final results = items.map((item) => SearchResultItem(
          title: item['title'] ?? '',
          link: item['link'] ?? '',
          snippet: item['snippet'] ?? '',
          displayLink: item['displayLink'] ?? '',
        )).toList();

        // Parse product info from results
        final productInfo = _parseProductInfo(results, query);

        return GoogleSearchResult(
          success: true,
          query: query,
          items: results,
          parsedProduct: productInfo,
        );
      }

      return GoogleSearchResult(
        success: false,
        query: query,
        error: 'Failed to search: ${response.statusCode}',
      );
    } on DioException catch (e) {
      return GoogleSearchResult(
        success: false,
        query: query,
        error: e.message ?? 'Network error',
      );
    } catch (e) {
      return GoogleSearchResult(
        success: false,
        query: query,
        error: e.toString(),
      );
    }
  }

  /// Parse product information from search results
  ParsedProductInfo _parseProductInfo(List<SearchResultItem> results, String originalQuery) {
    String? name;
    double? estimatedPrice;
    String? brand;
    String? partNumber;
    List<PriceSource> priceSources = [];

    for (final result in results) {
      final text = '${result.title} ${result.snippet}'.toLowerCase();
      
      // Extract prices from snippets (Indonesian Rupiah format)
      final priceMatches = RegExp(
        r'(?:rp\.?|idr\.?)\s*(\d{1,3}(?:[.,]\d{3})*(?:[.,]\d{2})?)',
        caseSensitive: false,
      ).allMatches(text);

      for (final match in priceMatches) {
        final priceStr = match.group(1)!
            .replaceAll(RegExp(r'[.,](?=\d{3})'), '')
            .replaceAll(',', '.');
        final price = double.tryParse(priceStr);
        
        if (price != null && price >= 1000 && price <= 50000000) {
          priceSources.add(PriceSource(
            price: price,
            source: result.displayLink,
            title: result.title,
          ));
        }
      }

      // Try to extract brand
      if (brand == null) {
        final brands = ['yamaha', 'honda', 'suzuki', 'kawasaki', 'tvs', 'vespa', 
                       'ngk', 'denso', 'bosch', 'federal', 'aspira', 'indopart',
                       'yamalube', 'castrol', 'shell', 'pertamina', 'motul'];
        for (final b in brands) {
          if (text.contains(b)) {
            brand = b.toUpperCase();
            break;
          }
        }
      }

      // Try to extract part number
      if (partNumber == null) {
        final partMatch = RegExp(r'\b([A-Z]{2,4}[-]?\d{4,8}[-]?[A-Z0-9]*)\b')
            .firstMatch(result.title.toUpperCase());
        if (partMatch != null) {
          partNumber = partMatch.group(1);
        }
      }
    }

    // Calculate average/median price from sources
    if (priceSources.isNotEmpty) {
      priceSources.sort((a, b) => a.price.compareTo(b.price));
      // Use median price
      estimatedPrice = priceSources[priceSources.length ~/ 2].price;
    }

    // Use first result title as product name if not found
    if (results.isNotEmpty) {
      name = _cleanProductName(results.first.title, originalQuery);
    }

    return ParsedProductInfo(
      name: name,
      estimatedPrice: estimatedPrice,
      brand: brand,
      partNumber: partNumber,
      priceSources: priceSources,
    );
  }

  String _cleanProductName(String title, String query) {
    // Remove common suffixes like "- Tokopedia", "| Shopee", etc.
    var cleaned = title
        .replaceAll(RegExp(r'\s*[-|]\s*(tokopedia|shopee|bukalapak|lazada|blibli).*', caseSensitive: false), '')
        .replaceAll(RegExp(r'\s*[-|]\s*jual.*', caseSensitive: false), '')
        .replaceAll(RegExp(r'\s*[-|]\s*harga.*', caseSensitive: false), '')
        .trim();
    
    return cleaned.isNotEmpty ? cleaned : query;
  }
}

class GoogleSearchResult {
  final bool success;
  final String query;
  final List<SearchResultItem> items;
  final ParsedProductInfo? parsedProduct;
  final String? error;

  GoogleSearchResult({
    required this.success,
    required this.query,
    this.items = const [],
    this.parsedProduct,
    this.error,
  });
}

class SearchResultItem {
  final String title;
  final String link;
  final String snippet;
  final String displayLink;

  SearchResultItem({
    required this.title,
    required this.link,
    required this.snippet,
    required this.displayLink,
  });
}

class ParsedProductInfo {
  final String? name;
  final double? estimatedPrice;
  final String? brand;
  final String? partNumber;
  final List<PriceSource> priceSources;

  ParsedProductInfo({
    this.name,
    this.estimatedPrice,
    this.brand,
    this.partNumber,
    this.priceSources = const [],
  });

  bool get hasData => name != null || estimatedPrice != null || partNumber != null;
}

class PriceSource {
  final double price;
  final String source;
  final String title;

  PriceSource({
    required this.price,
    required this.source,
    required this.title,
  });
}
