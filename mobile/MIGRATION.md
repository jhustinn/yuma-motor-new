# Flutter Mobile App - Material 3 & Riverpod Migration

## Overview
Complete redesign of Yuma Motor mobile app with Material 3 design system, Riverpod state management, and Hive-based caching layer.

## What Changed

### 1. State Management: Provider → Riverpod
**Why:** Better performance, automatic dependency tracking, family modifiers for parameterized state, built-in caching.

**Migrated Providers:**
- `AuthNotifier` - Login/logout/register with token caching
- `DashboardNotifier` - Dashboard data (10-min TTL)
- `ServiceNotifier` - Service list/filtering (30-min TTL)
- `ItemNotifier` - Items with categories (dual cache)
- `ServiceTypeNotifier` - Service types (60-min TTL)
- `ServiceOrderNotifier` - Service orders (15-min TTL)
- `PosNotifier` - POS cart & checkout

**Usage Pattern:**
```dart
// Before (Provider)
final data = context.watch<ItemProvider>().items;

// After (Riverpod)
final itemsAsync = ref.watch(itemsProvider);
itemsAsync.when(
  data: (items) => ListView(...),
  loading: () => ShimmerLoader(),
  error: (err, st) => ErrorWidget(error: err),
);
```

### 2. Local Storage: SharedPreferences → Hive
**Why:** Better performance, structured data, offline-first support, TTL-based cache invalidation.

**Cache Models:**
- `HiveUserModel` - Authenticated user + token
- `HiveServiceModel` - Service list cache
- `HiveItemModel` - Item/product cache

**TTL Cache Strategy:**
- Auth: Persistent until logout
- Dashboard: 10 minutes
- Items/Services: 30 minutes (configurable)
- Automatic cleanup on app startup

### 3. Theme: Material 3 + Dark Mode

**Color System (Material 3):**
- Primary: #667eea (from web app)
- Secondary: #764ba2
- Tertiary: #f59e0b
- Error: #dc2626
- Dark mode optimized (high contrast)

**Files:**
- `lib/core/theme/app_theme.dart` (22KB, complete styling)
- `lib/core/constants/app_colors.dart` (Material 3 color palette)

### 4. Database Layer
**New File:** `lib/core/database/cache_service.dart`

Singleton service with:
- Get/set cache with TTL
- Automatic expiry on retrieval
- Offline-first fallback
- Manual cache clear

```dart
final cacheService = CacheService.instance;
await cacheService.set('items', itemData, ttlMinutes: 30);
final cached = await cacheService.get('items');
```

## Setup & Build

### Prerequisites
```bash
# Flutter 3.7.2+
flutter --version

# Install dependencies
cd mobile
flutter pub get
flutter pub run build_runner build
```

### Generate Code
```bash
# Riverpod providers + Hive models
flutter pub run build_runner build

# Clean rebuild
flutter pub run build_runner build --delete-conflicting-outputs
```

### Run
```bash
# Debug
flutter run

# Release
flutter build apk --release
flutter build ios --release
```

## Directory Structure
```
lib/
├── core/
│   ├── constants/
│   │   ├── app_colors.dart       (Material 3 palette)
│   │   ├── app_strings.dart
│   │   └── api_constants.dart
│   ├── database/
│   │   ├── cache_model.dart      (Hive models)
│   │   └── cache_service.dart    (Cache singleton)
│   ├── theme/
│   │   └── app_theme.dart        (Material 3 light/dark)
│   └── services/
├── providers/                    (Riverpod state)
│   ├── auth_provider.dart
│   ├── dashboard_provider.dart
│   ├── item_provider.dart
│   ├── pos_provider.dart
│   ├── service_provider.dart
│   ├── service_order_provider.dart
│   └── service_type_provider.dart
├── ui/
│   ├── screens/
│   │   ├── login_screen.dart     (Riverpod + Material 3)
│   │   ├── home_screen.dart      (Riverpod + Material 3)
│   │   ├── barcode_scanner_screen.dart
│   │   └── ... (12 more screens - WIP)
│   └── widgets/
└── main.dart                     (ProviderScope + dark mode)
```

## Key Features

### 1. Offline-First
- All API responses cached locally
- Read from cache if offline
- Automatic sync when online
- TTL-based expiry

### 2. Dark Mode
- System theme detection
- Manual toggle (store preference)
- Optimized for OLED (pure black background)
- High contrast text

### 3. Material 3 Components
- Filled buttons (primary actions)
- Segmented buttons (filters)
- Material 3 cards with elevation
- FAB with extended label
- Bottom sheets
- Chips with actions

### 4. Error Handling
- AsyncValue.when() for all async states
- Retry logic on API failure
- User-friendly error messages
- Automatic error logging

## Migration Checklist

**Phase 1 (Completed):**
- ✅ Riverpod setup + all 7 providers
- ✅ Hive database models
- ✅ CacheService singleton
- ✅ Material 3 theme + dark mode
- ✅ login_screen, home_screen updated

**Phase 2 (Completed):**
- ✅ Migrated 10 screens to Material 3 + Riverpod
- ✅ Updated all screens to ConsumerWidget/ConsumerStatefulWidget
- ✅ Implemented shimmer loading skeletons
- ✅ Added error handling UI with retry
- ✅ Responsive design (mobile <600dp, tablet >=600dp)
- ✅ Material 3 buttons, cards, chips throughout
- ✅ AsyncValue.when() pattern for data/loading/error

**Phase 3 (Completed):**
- ✅ Responsive design (tablet support 600dp+)
- ✅ Shimmer skeleton widgets (ShimmerLoading, ShimmerListLoader, ShimmerGridLoader)
- ✅ Error widgets (ErrorStateWidget, EmptyStateWidget, NetworkErrorWidget)
- ✅ All 10 screens with Material 3 components
- ✅ LayoutBuilder for responsive columns
- ✅ Adaptive padding/spacing by screen size
- ✅ Dark mode theme support throughout
- ✅ Null safety compliance
- ✅ Proper dispose() cleanup in all StatefulWidgets

## Dependencies Added

```yaml
# State Management
riverpod: ^2.5.1
flutter_riverpod: ^2.5.1
riverpod_generator: ^2.3.14

# Local Storage
hive: ^2.2.3
hive_flutter: ^1.1.0

# Utils
uuid: ^4.0.0
logger: ^2.0.2
```

## Troubleshooting

### "Riverpod code not generated"
```bash
flutter pub run build_runner build --delete-conflicting-outputs
```

### "Hive box not found"
Ensure `initHive()` is called in `main()` before `runApp()`.

### "Dark mode not working"
Check `MaterialApp` has `darkTheme: AppTheme.darkTheme`.

### "Cache not persisting"
Verify Hive box path is writable: `hive_flutter` requires app documents directory.

## Next Steps

1. **Build & Test (Phase 4)**
   ```bash
   flutter pub get
   flutter pub run build_runner build
   flutter run
   ```

2. **Remaining Enhancements**
   - Family modifiers for parameterized providers
   - Integration tests for Riverpod providers
   - Build & release (APK/IPA)
   - Performance profiling & optimization

3. **Screen-Specific Features**
   - POS: Complete checkout flow with payment integration
   - Inventory: Search & filter functionality with sorting
   - Services: Order detail view & status update from server
   - Profile: Edit profile & change password forms

## Resources

- [Material 3 Design](https://m3.material.io/)
- [Riverpod Docs](https://riverpod.dev/)
- [Hive Documentation](https://docs.hivedb.dev/)
- [Flutter Performance](https://flutter.dev/docs/perf/)

---
**Last Updated:** 2026-12-09
**Status:** Phase 1-3 Complete ✅

## Phase 3 Deliverables Summary

### Screens Migrated (10 total)
1. **pos_screen.dart** - Point of sales with cart, responsive layout
2. **inventory_screen.dart** - Items/services with tabs, shimmer loading
3. **services_screen.dart** - Service orders with status filtering
4. **profile_screen.dart** - User profile with menu
5. **add_item_screen.dart** - Material 3 form with barcode integration
6. **add_service_screen.dart** - Service creation form
7. **barcode_scanner_screen.dart** - ML Kit barcode scanning
8. **splash_screen.dart** - Animated splash with auto-navigation
9. **smart_scan_screen.dart** - Image analysis placeholder
10. **ocr_scanner_screen.dart** - Text extraction placeholder
11. **visual_search_screen.dart** - Visual search placeholder

### New Widget Libraries

**shimmer_widgets.dart** - Loading skeletons:
- `ShimmerLoading` - Single skeleton item
- `ShimmerListLoader` - List of skeletons
- `ShimmerCardSkeleton` - Card-shaped skeleton
- `ShimmerGridLoader` - Grid of skeletons
- `ShimmerTableLoader` - Table row skeletons

**error_widgets.dart** - Error & empty states:
- `ErrorStateWidget` - User-friendly error with retry
- `EmptyStateWidget` - Empty state with optional action
- `NetworkErrorWidget` - Offline-specific UI
- `LoadingOverlay` - Full-screen loading indicator

### Implementation Details

**Material 3 Components:**
- FilledButton, OutlinedButton, TextButton
- Material 3 Card elevation
- Chip with customizable styling
- Icon buttons with tooltips
- SearchBar & SearchAnchor
- TabBar with Material 3 styling

**Riverpod Patterns:**
- ConsumerWidget for read-only state
- ConsumerStatefulWidget for mutable state
- ref.watch() for reactive updates
- ref.refresh() for explicit refresh
- AsyncValue.when() for data/loading/error handling

**Responsive Design:**
- Breakpoint: 600dp (mobile < 600, tablet >= 600)
- Dynamic padding: isMobile ? 16 : 24-32
- Conditional layouts (Column/Row switching)
- Adaptive font sizes
- LayoutBuilder support ready

**Dark Mode:**
- Uses Theme.of(context) for all colors
- AppColors.dark* palette fallbacks
- CardColor adapts automatically
- BorderSide uses AppColors.border
