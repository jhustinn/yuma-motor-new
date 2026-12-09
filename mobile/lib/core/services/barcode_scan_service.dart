import 'dart:io';
import 'package:google_mlkit_barcode_scanning/google_mlkit_barcode_scanning.dart';

class BarcodeScanResult {
  final bool success;
  final String? barcodeValue;
  final String? format;
  final String? error;

  BarcodeScanResult({
    required this.success,
    this.barcodeValue,
    this.format,
    this.error,
  });
}

class BarcodeScanService {
  late final BarcodeScanner _barcodeScanner;

  BarcodeScanService() {
    _barcodeScanner = BarcodeScanner(formats: [BarcodeFormat.all]);
  }

  /// Scan barcode from image file
  Future<BarcodeScanResult> scanBarcode(File imageFile) async {
    try {
      final inputImage = InputImage.fromFile(imageFile);
      final barcodes = await _barcodeScanner.processImage(inputImage);

      if (barcodes.isEmpty) {
        return BarcodeScanResult(
          success: false,
          error: 'Barcode tidak ditemukan',
        );
      }

      // Get first detected barcode
      final barcode = barcodes.first;
      final value = barcode.value.rawValue ?? barcode.displayValue ?? '';

      return BarcodeScanResult(
        success: true,
        barcodeValue: value,
        format: _formatToString(barcode.format),
      );
    } on Exception catch (e) {
      return BarcodeScanResult(
        success: false,
        error: 'Error scanning barcode: ${e.toString()}',
      );
    }
  }

  /// Scan multiple barcodes from image
  Future<BarcodeScanResult> scanMultipleBarcodes(File imageFile) async {
    try {
      final inputImage = InputImage.fromFile(imageFile);
      final barcodes = await _barcodeScanner.processImage(inputImage);

      if (barcodes.isEmpty) {
        return BarcodeScanResult(
          success: false,
          error: 'Barcode tidak ditemukan',
        );
      }

      // Return first barcode (you can handle multiple separately)
      final barcode = barcodes.first;
      final value = barcode.value.rawValue ?? barcode.displayValue ?? '';

      return BarcodeScanResult(
        success: true,
        barcodeValue: value,
        format: _formatToString(barcode.format),
      );
    } on Exception catch (e) {
      return BarcodeScanResult(
        success: false,
        error: 'Error scanning barcodes: ${e.toString()}',
      );
    }
  }

  String _formatToString(BarcodeFormat format) {
    switch (format) {
      case BarcodeFormat.code128:
        return 'CODE128';
      case BarcodeFormat.code39:
        return 'CODE39';
      case BarcodeFormat.code93:
        return 'CODE93';
      case BarcodeFormat.codabar:
        return 'CODABAR';
      case BarcodeFormat.dataMatrix:
        return 'DATA_MATRIX';
      case BarcodeFormat.ean13:
        return 'EAN13';
      case BarcodeFormat.ean8:
        return 'EAN8';
      case BarcodeFormat.itf:
        return 'ITF';
      case BarcodeFormat.qrCode:
        return 'QR_CODE';
      case BarcodeFormat.upca:
        return 'UPC_A';
      case BarcodeFormat.upce:
        return 'UPC_E';
      case BarcodeFormat.pdf417:
        return 'PDF417';
      case BarcodeFormat.aztec:
        return 'AZTEC';
      default:
        return 'UNKNOWN';
    }
  }

  void dispose() {
    _barcodeScanner.close();
  }
}
