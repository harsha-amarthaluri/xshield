# XShield — Parental Monitoring Platform

XShield is an Android-based parental monitoring platform consisting of:
- **Parent/Guardian App** (`app/`) — Jetpack Compose dashboard for monitoring and controlling a child device
- **Child/Safety App** (`childagent/`) — Background agent running silently on the child device
- **PHP Backend** (`backend_php/`) — File upload/delete API hosted on Hostinger
- **Web Dashboard** (`web/`) — React + TypeScript admin panel (Firebase-hosted)

> ⚠️ This project uses **4 separate Firebase projects** for data isolation. You must create all four.

---

## Project Structure

```
XShield/
├── app/                          # Parent/Guardian Android app (Jetpack Compose)
│   ├── src/main/
│   │   └── java/com/example/xshield/
│   │       ├── XshieldConfig.kt  ← Set HOSTINGER_BASE_URL here
│   │       ├── XshieldRepository.kt
│   │       ├── MainActivity.kt
│   │       └── ...
│   └── google-services.json      ← Download from YOUR Firebase project
│
├── childagent/                   # Child/Safety Android app
│   ├── src/main/
│   │   └── java/com/example/xshield/childagent/
│   │       ├── XshieldConfig.kt  ← Set HOSTINGER_BASE_URL here
│   │       ├── MonitoringService.kt
│   │       └── ...
│   └── google-services.json      ← Download from YOUR Firebase project
│
├── backend_php/                  # PHP backend (upload to Hostinger public_html)
│   ├── upload.php
│   ├── upload_file.php
│   ├── upload_preview.php
│   ├── upload_recording.php
│   ├── upload_video.php
│   ├── delete_file.php
│   ├── delete_video.php
│   └── cleanup.php
│
├── web/                          # React web dashboard
│   └── src/firebase/config/
│       ├── web1.json             ← Primary Firebase config (replace with yours)
│       ├── web2.json             ← Storage Firebase config
│       ├── web3.json             ← WebRTC Firebase config
│       └── web4.json             ← Media Firebase config
│
├── .env.example                  # Copy to .env and fill in your values
├── .gitignore
└── README.md
```

---

## Phase 1 — Firebase Setup (4 Projects Required)

The app uses 4 Firebase projects for data isolation:

| Alias | Purpose | Services Needed |
|---|---|---|
| `primary` (default) | Live tracking, Auth, main Firestore | Firestore, RTDB, Auth, Analytics |
| `secondary` (storage) | Contacts, calls, SMS logs | Firestore |
| `webrtc` | WebRTC signalling, app blocking, web history | Firestore, RTDB |
| `media` | Photos, videos, audio recordings | Firestore, RTDB |

### Steps for EACH Firebase Project

1. Go to [console.firebase.google.com](https://console.firebase.google.com)
2. Click **Add project**, name it (e.g. `xshield-live`, `xshield-storage`, `xshield-webrtc`, `xshield-media`)
3. Enable **Google Analytics** (optional but recommended for primary)
4. In the project, go to **Project Settings → Your apps**
5. Add an **Android app**:
   - For **primary** and **secondary**: add package `com.example.xshield` AND `com.example.xshield.childagent`
   - For **webrtc** and **media**: add both packages too
6. Download `google-services.json` — use the one that contains **both** package names for `app/google-services.json` and `childagent/google-services.json`
7. Enable required services:
   - **Firestore Database** → Start in test mode (then apply proper rules)
   - **Realtime Database** (for primary, webrtc, media)
   - **Authentication → Anonymous** (required — the app signs in anonymously)

### Firestore Security Rules (apply to all 4 projects)
```
rules_version = '2';
service cloud.firestore {
  match /databases/{database}/documents {
    match /{document=**} {
      allow read, write: if request.auth != null;
    }
  }
}
```

### Realtime Database Rules
```json
{
  "rules": {
    ".read": "auth != null",
    ".write": "auth != null"
  }
}
```

---

## Phase 2 — Android Configuration

### Step 1: Download Your google-services.json Files

- From **primary** Firebase project → download `google-services.json` → place at `app/google-services.json`
- From **primary** Firebase project (childagent registration) → place at `childagent/google-services.json`
  - OR use same file if both packages are registered in the same project

### Step 2: Set Your Hostinger URL

Edit **both** files:
- [`app/src/main/java/com/example/xshield/XshieldConfig.kt`](app/src/main/java/com/example/xshield/XshieldConfig.kt)
- [`childagent/src/main/java/com/example/xshield/childagent/XshieldConfig.kt`](childagent/src/main/java/com/example/xshield/childagent/XshieldConfig.kt)

```kotlin
const val HOSTINGER_BASE_URL = "https://YOUR-ACTUAL-DOMAIN.com/"
```

### Step 3: Configure Secondary Firebase Apps in Kotlin

In `XshieldRepository.kt` and `MonitoringService.kt`, the app tries to get named Firebase instances (`"secondary"`, `"webrtc"`, `"media"`). You must initialize them correctly using your own Firebase project credentials.

Add an `initSecondaryApps(context: Context)` helper or configure `FirebaseOptions` at startup using your real values from Steps 1–7 above.

---

## Phase 3 — Hostinger PHP Backend Deployment

### Requirements
- PHP 8.x with `fileinfo` extension
- HTTPS enabled (Let's Encrypt via Hostinger control panel)

### Deployment Steps

1. Log in to [hPanel](https://hpanel.hostinger.com)
2. Go to **Files → File Manager** or use FTP/SFTP
3. Upload all files from `backend_php/` to `public_html/` (or your API subdomain root)
4. Ensure these folders are writable (chmod 755 or 777):
   ```
   public_html/videos/
   public_html/thumbnails/
   public_html/recordings/
   public_html/previews/
   public_html/downloads/
   public_html/uploads/
   ```
5. Create an `.htaccess` file in `public_html/` with:
   ```apache
   Options -Indexes
   <FilesMatch "\.(php)$">
       Order Allow,Deny
       Allow from all
   </FilesMatch>
   ```
6. Set up a **cron job** in Hostinger (hPanel → Advanced → Cron Jobs):
   ```
   0 3 * * * php /home/YOUR_USERNAME/public_html/cleanup.php
   ```

### Test Endpoints
After deployment, verify each endpoint manually using curl or Postman:
```bash
curl -F "file=@test.jpg" https://YOUR-DOMAIN.com/upload_preview.php
curl -F "file=@test.txt" https://YOUR-DOMAIN.com/upload_file.php
```

### CORS
`upload_video.php` and `delete_video.php` already have CORS headers. For other endpoints add to `.htaccess`:
```apache
Header always set Access-Control-Allow-Origin "*"
Header always set Access-Control-Allow-Methods "POST, OPTIONS"
```

---

## Phase 4 — Build Android APKs

### Prerequisites
- Android Studio (latest stable)
- JDK 17 or 21
- Android SDK (API 35)

### Local Properties
Create/update `local.properties` at the repo root:
```properties
sdk.dir=C\:\\Users\\YOUR_USERNAME\\AppData\\Local\\Android\\Sdk
```

### Debug Build (for testing)
```powershell
.\gradlew.bat assembleDebug
```

Output locations:
- **Parent App:** `app/build/outputs/apk/debug/app-debug.apk`
- **Child App:** `childagent/build/outputs/apk/debug/childagent-debug.apk`

### Release Build (for distribution)

1. Generate a signing key (one-time):
   ```powershell
   keytool -genkeypair -v -keystore xshield-release.jks -alias xshield -keyalg RSA -keysize 2048 -validity 10000
   ```
   ⚠️ Store the `.jks` file securely — **never commit it to Git**.

2. Add to `app/build.gradle.kts` and `childagent/build.gradle.kts`:
   ```kotlin
   android {
       signingConfigs {
           create("release") {
               storeFile = file(System.getenv("KEYSTORE_PATH") ?: "xshield-release.jks")
               storePassword = System.getenv("KEYSTORE_PASSWORD")
               keyAlias = System.getenv("KEY_ALIAS")
               keyPassword = System.getenv("KEY_PASSWORD")
           }
       }
       buildTypes {
           release {
               signingConfig = signingConfigs.getByName("release")
               isMinifyEnabled = false
           }
       }
   }
   ```

3. Build release:
   ```powershell
   .\gradlew.bat assembleRelease
   .\gradlew.bat bundleRelease  # For Google Play (AAB)
   ```

---

## Phase 5 — Web Dashboard

```bash
cd web
npm install
# Fill in web/src/firebase/config/web*.json with YOUR Firebase project values
npm run dev      # Development
npm run build    # Production build → web/dist/
```

Deploy to Firebase Hosting:
```bash
cd web
npm run build
firebase deploy --only hosting
```

---

## Package IDs

| App | Package ID |
|---|---|
| Parent/Guardian | `com.example.xshield` |
| Child/Safety | `com.example.xshield.childagent` |

> **Before publishing to Google Play**, you should rename these to a domain you own (e.g. `com.yourname.xshield`). This requires updating all occurrences in `build.gradle.kts`, manifest files, and Firebase app registrations.

---

## Required Accounts & Services

| Service | Why | Free/Paid |
|---|---|---|
| Firebase (×4 projects) | Real-time database, auth, analytics | Free (Spark) |
| Hostinger | PHP file upload backend | Paid (~$3–5/mo) |
| Google Play (optional) | APK distribution | $25 one-time |

---

## Security Notes

- `google-services.json` files are **excluded** from Git — always download fresh from Firebase Console
- Web Firebase config files (`web*.json`) are **excluded** from Git
- `local.properties` is **excluded** from Git
- The `.jks` keystore file must **never** be committed
- If any secret was previously committed, assume it is compromised — rotate it immediately

---

## Git History Warning

> ⚠️ The original project had real Firebase API keys and Hostinger URLs committed in source history. Since this is a **fresh repository** (no prior git history), there is no secret in git history. However, **the original Firebase project's API keys have been exposed**. Your friend must:
> 1. Restrict or rotate the Firebase API keys in the Firebase Console
> 2. Ensure Firebase Security Rules are not open (test mode with no expiry)
> 3. Rotate any Hostinger FTP/SFTP credentials

---

## Deployment Order

1. Create 4 Firebase projects → enable services → download `google-services.json` files
2. Deploy `backend_php/` to Hostinger
3. Set `HOSTINGER_BASE_URL` in both `XshieldConfig.kt` files
4. Replace all `web*.json` files with your Firebase configs
5. Build debug APKs and test on real devices
6. Generate release signing key → build release APKs/AABs
