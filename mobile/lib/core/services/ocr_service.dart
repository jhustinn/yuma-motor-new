import 'dart:io';
import 'package:google_mlkit_text_recognition/google_mlkit_text_recognition.dart';

class OcrService {
  final TextRecognizer _textRecognizer = TextRecognizer();

  Future<OcrResult> processImage(File imageFile) async {
    try {
      final inputImage = InputImage.fromFile(imageFile);
      final recognizedText = await _textRecognizer.processImage(inputImage);
      
      return OcrResult(
        success: true,
        rawText: recognizedText.text,
        parsedData: _parseItemData(recognizedText.text),
      );
    } catch (e) {
      return OcrResult(
        success: false,
        error: e.toString(),
      );
    }
  }

  /// Parse OCR text to extract item data
  /// Supports various formats: price tags, invoices, product labels
  Map<String, dynamic> _parseItemData(String text) {
    final lines = text.split('\n').map((l) => l.trim()).where((l) => l.isNotEmpty).toList();
    
    String? code;
    String? name;
    double? hargaBeli;
    double? hargaJual;
    String? unit;
    int? stock;
    
    for (int i = 0; i < lines.length; i++) {
      final line = lines[i].toUpperCase();
      final originalLine = lines[i];
      
      // Try to extract product code (usually alphanumeric, 4-15 chars)
      if (code == null) {
        final codeMatch = RegExp(r'\b([A-Z]{2,4}[-]?\d{2,6})\b').firstMatch(line);
        if (codeMatch != null) {
          code = codeMatch.group(1);
        }
      }
      
      // Try to extract prices
      final priceMatches = RegExp(r'(?:RP\.?|IDR\.?|@)?\s*(\d{1,3}(?:[.,]\d{3})*(?:[.,]\d{2})?)\b', caseSensitive: false)
          .allMatches(originalLine);
      
      for (final match in priceMatches) {
        final priceStr = match.group(1)!.replaceAll(RegExp(r'[.,](?=\d{3})'), '').replaceAll(',', '.');
        final price = double.tryParse(priceStr);
        
        if (price != null && price >= 1000) { // Minimum reasonable price
          if (line.contains('BELI') || line.contains('MODAL') || line.contains('HPP')) {
            hargaBeli = price;
          } else if (line.contains('JUAL') || line.contains('HARGA') || line.contains('PRICE')) {
            hargaJual = price;
          } else {
            // If no context, assume first price is buy, second is sell
            if (hargaBeli == null) {
              hargaBeli = price;
            } else if (hargaJual == null && price > hargaBeli) {
              hargaJual = price;
            }
          }
        }
      }
      
      // Try to extract unit
      if (unit == null) {
        if (line.contains('PCS') || line.contains('PIECE')) {
          unit = 'pcs';
        } else if (line.contains('SET')) {
          unit = 'set';
        } else if (line.contains('LITER') || line.contains('LTR')) {
          unit = 'liter';
        } else if (line.contains('KG') || line.contains('KILOGRAM')) {
          unit = 'kg';
        } else if (line.contains('BOTOL') || line.contains('BTL')) {
          unit = 'botol';
        } else if (line.contains('PACK') || line.contains('PAK')) {
          unit = 'pack';
        }
      }
      
      // Try to extract stock/quantity
      if (stock == null) {
        final stockMatch = RegExp(r'(?:STOK|STOCK|QTY|JUMLAH)[:\s]*(\d+)', caseSensitive: false).firstMatch(line);
        if (stockMatch != null) {
          stock = int.tryParse(stockMatch.group(1)!);
        }
      }
      
      // Try to extract product name (usually the longest meaningful text)
      if (name == null && originalLine.length > 5) {
        // Skip lines that are mostly numbers or codes
        if (!RegExp(r'^\d').hasMatch(originalLine) && 
            !RegExp(r'^[A-Z]{2,4}[-]?\d').hasMatch(line) &&
            !line.contains('RP') && !line.contains('IDR') &&
            !line.contains('HARGA') && !line.contains('PRICE')) {
          // Check if it looks like a product name
          if (RegExp(r'[A-Za-z]{3,}').hasMatch(originalLine)) {
            name = originalLine;
          }
        }
      }
    }
    
    // If no name found, try to find the longest line that looks like a name
    if (name == null) {
      String? longestName;
      for (final line in lines) {
        if (line.length > 5 && 
            RegExp(r'[A-Za-z]{3,}').hasMatch(line) &&
            !RegExp(r'^\d').hasMatch(line)) {
          if (longestName == null || line.length > longestName.length) {
            longestName = line;
          }
        }
      }
      name = longestName;
    }
    
    // Generate code from name if not found
    if (code == null && name != null) {
      final words = name.split(' ').where((w) => w.length >= 2).toList();
      if (words.isNotEmpty) {
        code = words.take(2).map((w) => w.substring(0, 2).toUpperCase()).join('') +
               DateTime.now().millisecondsSinceEpoch.toString().substring(8);
      }
    }
    
    return {
      'code': code,
      'name': name,
      'harga_beli': hargaBeli,
      'harga_jual': hargaJual,
      'unit': unit ?? 'pcs',
      'stock': stock,
    };
  }

  void dispose() {
    _textRecognizer.close();
  }
}

class OcrResult {
  final bool success;
  final String? rawText;
  final Map<String, dynamic>? parsedData;
  final String? error;

  OcrResult({
    required this.success,
    this.rawText,
    this.parsedData,
    this.error,
  });
}
