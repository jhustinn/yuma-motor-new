import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:hive_flutter/hive_flutter.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'core/database/cache_service.dart';
import 'core/theme/app_theme.dart';
import 'core/constants/app_strings.dart';
import 'providers/auth_provider.dart';
import 'ui/screens/splash_screen.dart';
import 'ui/screens/pos_screen.dart';
import 'ui/screens/add_item_screen.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // Initialize Hive for local storage
  await Hive.initFlutter();
  
  // Initialize cache service
  final cacheService = CacheService();
  await cacheService.init();
  
  await initializeDateFormatting('id_ID', null);
  
  // Set preferred orientations
  await SystemChrome.setPreferredOrientations([
    DeviceOrientation.portraitUp,
    DeviceOrientation.portraitDown,
  ]);
  
  runApp(
    ProviderScope(
      child: const YumaMotorApp(),
    ),
  );
}

class YumaMotorApp extends ConsumerWidget {
  const YumaMotorApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // Check auth status on app start
    ref.read(authProvider.notifier).checkAuthStatus();
    
    final isDarkMode = MediaQuery.of(context).platformBrightness == Brightness.dark;
    
    return MaterialApp(
      title: AppStrings.appName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      themeMode: isDarkMode ? ThemeMode.dark : ThemeMode.light,
      home: const SplashScreen(),
      routes: {
        '/pos': (context) => const PosScreen(),
        '/add-item': (context) => const AddItemScreen(),
      },
    );
  }
}
