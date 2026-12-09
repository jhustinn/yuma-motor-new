import 'package:flutter/material.dart';

/// Material 3 color scheme - optimized for Yuma Motor brand
class AppColors {
  // Primary Colors - Indigo-based Material 3
  static const Color primary = Color(0xFF6366F1); // Indigo
  static const Color primaryLight = Color(0xFF818CF8);
  static const Color primaryDark = Color(0xFF4F46E5);
  
  // Secondary Colors - Cyan accent
  static const Color secondary = Color(0xFF06B6D4); // Cyan
  static const Color secondaryLight = Color(0xFF22D3EE);
  static const Color secondaryDark = Color(0xFF0891B2);
  
  // Tertiary Colors - Purple for variety
  static const Color tertiary = Color(0xFF8B5CF6); // Purple
  static const Color tertiaryLight = Color(0xFFA78BFA);
  static const Color tertiaryDark = Color(0xFF7C3AED);
  
  // Status Colors
  static const Color success = Color(0xFF10B981); // Emerald
  static const Color warning = Color(0xFFF59E0B); // Amber
  static const Color error = Color(0xFFEF4444); // Red
  static const Color info = Color(0xFF06B6D4); // Cyan
  
  // Light Mode Background Colors
  static const Color lightBackground = Color(0xFFFAFAFA);
  static const Color lightSurface = Color(0xFFFFFFFF);
  static const Color lightCardBackground = Color(0xFFFBFBFB);
  static const Color lightOutlineVariant = Color(0xFFE2E8F0);
  
  // Dark Mode Background Colors
  static const Color darkBackground = Color(0xFF0F172A); // Slate-900
  static const Color darkSurface = Color(0xFF1E293B); // Slate-800
  static const Color darkCardBackground = Color(0xFF334155); // Slate-700
  static const Color darkOutlineVariant = Color(0xFF475569); // Slate-600
  
  // Text Colors - Light Mode
  static const Color textPrimary = Color(0xFF1E293B); // Slate-800
  static const Color textSecondary = Color(0xFF64748B); // Slate-500
  static const Color textHint = Color(0xFF94A3B8); // Slate-400
  static const Color textOnPrimary = Color(0xFFFFFFFF);
  
  // Text Colors - Dark Mode
  static const Color darkTextPrimary = Color(0xFFF8FAFC); // Slate-50
  static const Color darkTextSecondary = Color(0xFFCBD5E1); // Slate-300
  static const Color darkTextHint = Color(0xFF94A3B8); // Slate-400
  
  // Border & Divider
  static const Color border = Color(0xFFE2E8F0);
  static const Color darkBorder = Color(0xFF475569);
  static const Color divider = Color(0xFFF1F5F9);
  static const Color darkDivider = Color(0xFF334155);
  
  // Gradient combinations
  static const List<Color> primaryGradient = [
    Color(0xFF6366F1),
    Color(0xFF8B5CF6),
  ];
  static const List<Color> accentGradient = [
    Color(0xFF06B6D4),
    Color(0xFF22D3EE),
  ];
  static const List<Color> successGradient = [
    Color(0xFF10B981),
    Color(0xFF34D399),
  ];
  static const List<Color> warningGradient = [
    Color(0xFFF59E0B),
    Color(0xFFFBBF24),
  ];
  
  // Shadow colors
  static const Color shadowLight = Color(0x1A6366F1);
  static const Color shadowDark = Color(0x40000000);
  
  // Glass/Transparency effects
  static const Color glassWhiteLight = Color(0x80FFFFFF);
  static const Color glassWhiteDark = Color(0x40000000);
  
  // Aliases for compatibility
  static const Color surface = lightSurface;
  static const Color glassWhite = glassWhiteLight;
}
