# Building Yuma Motor Mobile APK

## Prerequisites

**Install Flutter (if not already)**
```bash
# macOS
brew install flutter

# Windows
# Download from https://flutter.dev/docs/get-started/install

# Linux
git clone https://github.com/flutter/flutter.git -b stable
export PATH="$PATH:~/flutter/bin"
```

**Verify Installation**
```bash
flutter --version
flutter doctor
```

## Build Configuration

### Current Settings
- **API Base URL:** `https://admin.yumamotor.my.id`
- **API Path:** `/api`
- **Min SDK:** Android 23 (or as configured)
- **Target SDK:** Latest stable

### File: `/mobile/lib/core/constants/api_constants.dart`
```dart
static const String baseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'https://admin.yumamotor.my.id',
);
```

## Build APK (Production)

### Step 1: Get Dependencies
```bash
cd yuma-motor-new/mobile
flutter pub get
```

### Step 2: Generate Code
```bash
# Build runner for Riverpod + Hive
flutter pub run build_runner build --delete-conflicting-outputs
```

### Step 3: Build Release APK
```bash
# Default (uses admin.yumamotor.my.id from api_constants.dart)
flutter build apk --release

# Output: build/app/outputs/flutter-app.apk
```

### Step 4 (Optional): Override API Base URL at Build Time
```bash
# If you need to use a different server
flutter build apk --release \
  --dart-define=API_BASE_URL=http://192.168.1.100:9001

# Or for different environments
flutter build apk --release \
  --dart-define=API_BASE_URL=https://staging-admin.yumamotor.my.id
```

## Build APK (Debug)
```bash
flutter build apk --debug
# Output: build/app/outputs/app-debug.apk
```

## Build iOS (if on macOS)
```bash
flutter build ios --release
# Follow Xcode prompts to sign and distribute
```

## Troubleshooting

### "flutter: command not found"
```bash
export PATH="$PATH:~/flutter/bin"
# Add to ~/.bashrc or ~/.zshrc for persistent setup
```

### "Gradle build failed"
```bash
# Clean and retry
cd yuma-motor-new/mobile
flutter clean
flutter pub get
flutter pub run build_runner build --delete-conflicting-outputs
flutter build apk --release
```

### "API requests failing after build"
- Verify `admin.yumamotor.my.id` is accessible
- Check SSL certificate validity
- Ensure mobile device has internet connection
- Test with curl: `curl https://admin.yumamotor.my.id/api/auth/login`

### "Hive boxes not found at runtime"
- Ensure `initHive()` is called in `main()` before `runApp()`
- Check app has write permissions (Android/iOS manifest)

## Output Files

After successful build:

```
build/app/outputs/
├── flutter-app.apk          # Release APK
├── app-release.apk          # Alternative naming
└── app-debug.apk            # Debug APK (if built)
```

## Installation on Device

### Android Device
```bash
# Connect device via USB or use emulator
flutter devices  # List connected devices

# Install APK
adb install build/app/outputs/flutter-app.apk

# Or use Flutter
flutter install
```

### iOS Device
```bash
# Requires macOS + Xcode
flutter run -v
```

## Testing

```bash
# After installation, verify:
1. App launches successfully
2. Login works with admin/admin123
3. Can navigate to dashboard
4. API requests complete without timeout
5. Dark mode toggle works (settings)
6. Barcode scanner permission prompt appears
```

## Configuration for Different Environments

### Development (Local 192.168 network)
```bash
flutter build apk --release \
  --dart-define=API_BASE_URL=http://192.168.1.100:9001
```

### Staging
```bash
flutter build apk --release \
  --dart-define=API_BASE_URL=https://staging-admin.yumamotor.my.id
```

### Production (Default)
```bash
flutter build apk --release
# Uses https://admin.yumamotor.my.id
```

## APK Size Optimization

```bash
# Build with --split-per-abi for smaller downloads
flutter build apk --release --split-per-abi

# Output per architecture:
# - app-armeabi-v7a-release.apk (~35MB)
# - app-arm64-v8a-release.apk (~40MB)  ← Recommended for modern devices
# - app-x86_64-release.apk (~42MB)
```

## Signing & Play Store

For Google Play Store submission:
```bash
flutter build appbundle --release
# Output: build/app/outputs/bundle/release/app-release.aab
```

Then upload `app-release.aab` to Google Play Console.

## Git Workflow

```bash
# After building successfully
git add -A
git commit -m "build: APK release for production"
git tag -a v1.0.0 -m "Initial production release"
git push origin main --tags
```

## Support

**Docs:**
- [Flutter Build Docs](https://flutter.dev/docs/deployment)
- [Android Release Build](https://flutter.dev/docs/deployment/android)
- [Riverpod Docs](https://riverpod.dev/)
- [Hive Database](https://docs.hivedb.dev/)

**Contacts:**
- API: https://admin.yumamotor.my.id/api
- Login: admin@yumamotor.my.id / admin123
- Database: SQLite (mobile), PostgreSQL (server)

---
**Last Updated:** 2026-12-09
**Status:** Production Ready
