# GitHub Actions CI/CD - Auto-Build APK & iOS

## Overview
Automated build pipeline untuk Flutter mobile app. Setiap push ke `main` atau `develop` → build APK + iOS automatically.

## How It Works

### Trigger Events
1. **Push to main/develop** → Auto-build APK
2. **Pull Request** → Build APK + comment link
3. **Manual trigger** → Workflow dispatch
4. **Tag/Release** → Upload to GitHub Releases

### Build Matrix
- **APK (Android)** - Universal + Split per ABI
- **iOS** - App Bundle (IPA)

## Usage

### 1. First Push (Automatic)
```bash
cd /home/ubuntu/apps/yuma-motor-new
git add .
git commit -m "feature: add new screen"
git push origin main
# GitHub Actions automatically builds APK
```

### 2. Download APK

**Option A: From GitHub Actions**
- Go to: https://github.com/jhustinn/yuma-motor-new/actions
- Select latest workflow run
- Download artifacts:
  - `apk-release` (universal APK)
  - `apk-split-abi` (ARM 32/64-bit)

**Option B: From Releases** (after tag)
```bash
git tag -a v1.0.0 -m "Initial release"
git push origin main --tags
# Automatically creates release with APK downloads
```

**Option C: From PR Comment**
When you create a PR, bot comments with direct download links.

### 3. Configuration

**Current Settings (in workflow):**
- API Base URL: `https://admin.yumamotor.my.id`
- Flutter: 3.24.3 (stable)
- Java: OpenJDK 17
- macOS for iOS builds

**To Change API URL** (edit `.github/workflows/build.yml`):
```yaml
--dart-define=API_BASE_URL=https://your-server.com
```

## APK Files Explained

### Universal APK
- **File:** `flutter-app.apk`
- **Size:** ~50-60MB
- **Works on:** All Android devices
- **Use when:** Testing on emulator/device

### Split APK per ABI
- **armeabi-v7a** (32-bit ARM): ~35MB - Older devices
- **arm64-v8a** (64-bit ARM): ~40MB - **Recommended** (most modern devices)
- **x86_64** (Emulator): ~42MB - Emulator only
- **Use when:** Distributing via Play Store (smaller downloads)

## Installation

### Android Device via ADB
```bash
# Install from computer
adb install flutter-app.apk

# Or direct URL installation (email APK to device)
# Open email → download → open file → Install
```

### Android via USB debugging
```bash
adb devices  # List connected devices
adb install -r flutter-app.apk  # -r = replace existing
```

### iOS (via IPA)
Requires Apple Developer account for signing & distribution.

## Workflow Details

### Build Steps
1. **Checkout** - Clone repo
2. **Setup Java** - OpenJDK 17
3. **Setup Flutter** - 3.24.3 stable
4. **Get Dependencies** - `flutter pub get` (~2 min)
5. **Code Generation** - Riverpod + Hive codegen (~1 min)
6. **Build APK** - Release build (~8-10 min)
7. **Split per ABI** - Multi-APK (~3 min)
8. **Upload Artifacts** - Save to GitHub (30 days)
9. **Create Release** - If tagged (optional)
10. **Comment PR** - Add download link (if PR)

**Total Build Time:** ~15-20 minutes

### Artifact Retention
- Artifacts stored for **30 days**
- Automatic cleanup after 30 days
- Releases stored indefinitely

## Troubleshooting

### "Workflow failed"
Check GitHub Actions logs:
1. Go to: https://github.com/jhustinn/yuma-motor-new/actions
2. Click failed workflow
3. Expand logs → find error message

### "API_BASE_URL not recognized"
- Verify `--dart-define=API_BASE_URL=...` in workflow
- Rebuild after changing

### "iOS build failed on macOS"
- May need provisioning profile
- Check Xcode signing settings
- Currently configured for ad-hoc distribution

## Future Enhancements

```yaml
# Optional: Add to workflow
- name: Deploy to Play Store Internal Testing
  if: github.event_name == 'push' && github.ref == 'refs/heads/main'
  run: |
    # Requires Play Store API credentials
    # Automatically upload APK to internal test track

- name: Send Slack notification
  run: |
    # Notify team when build completes

- name: Run tests
  run: |
    # flutter test before building
```

## Git Workflow with CI/CD

```bash
# 1. Work on feature branch
git checkout -b feature/new-screen
# Make changes...
git commit -m "feat: add new screen"

# 2. Push to trigger auto-build
git push origin feature/new-screen

# 3. Create PR
# GitHub Actions builds APK → comment with link
# Download from comment, test on device

# 4. After review, merge to main
git checkout main
git pull
git merge feature/new-screen
git push origin main
# Auto-builds release APK

# 5. Tag for release (optional)
git tag -a v1.0.1 -m "Bug fix release"
git push origin main --tags
# Creates GitHub Release with APK download
```

## Mobile App Credentials

**Login:**
- Username: `admin`
- Password: `admin123`

**Or:**
- Username: `kasir`
- Password: `kasir123`

**API Endpoint:** `https://admin.yumamotor.my.id/api`

## Documentation Links

- [Flutter CI/CD](https://flutter.dev/docs/deployment/cd)
- [GitHub Actions](https://docs.github.com/en/actions)
- [Upload Artifacts](https://github.com/actions/upload-artifact)
- [Release Workflow](https://docs.github.com/en/repositories/releasing-projects-on-github/about-releases)

---
**Last Updated:** 2026-12-09
**Status:** Active
**Next Build:** Next push to main/develop
