# 🎯 Configuration Summary - Image Model Settings

## How It Works

The Google Gemini image generation integration uses a **database-first** configuration approach:

### 🗄️ Model Configuration (Database)
**Primary Source**: Admin Settings Panel  
**Location**: `settings` table in database  
**Access**: http://127.0.0.1:8000/admin/settings

**Required Settings**:
```
Key: image_generation_model
Value: gemini-2.5-flash-image

Key: upscale_model  
Value: gemini-2.5-flash-image
```

### 🔑 API Key (Environment Variable)
**Source**: `.env` file  
**Variable**: `GOOGLE_AI_API_KEY`

```env
# .env
GOOGLE_AI_API_KEY=AIzaSy...your_key_here...
```

## 📊 Configuration Flow

```
┌─────────────────────────────────────┐
│  Request: Generate Image            │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  ImageController@generate           │
│  1. Get API key from .env           │
│     config('services.google_ai.     │
│     api_key')                        │
│                                      │
│  2. Get model from database         │
│     Setting::getImageModel()        │
│     → Queries: settings table       │
│     → Key: image_generation_model   │
│     → Fallback: gemini-2.5-flash... │
└──────────────┬──────────────────────┘
               │
               ▼
┌─────────────────────────────────────┐
│  Google Gemini API Call             │
│  URL: /models/{MODEL}:generate...   │
│  Auth: ?key={API_KEY}               │
└─────────────────────────────────────┘
```

## ✅ Why Database Configuration?

### Advantages:
- ✅ **No deployment needed** to change models
- ✅ **Hot-swappable** - changes apply immediately
- ✅ **Admin control** - non-developers can update
- ✅ **Per-environment** - different models in dev/staging/prod
- ✅ **A/B testing** - easily test different models
- ✅ **Centralized** - all config in one place (Admin Panel)

### Traditional .env Approach (Not Used):
- ❌ Requires code deployment
- ❌ Needs server restart
- ❌ Developer intervention required
- ❌ Same config across environments

## 🔧 Configuration Methods

### Method 1: Admin Panel (Recommended ⭐)
```
1. Visit: http://127.0.0.1:8000/admin/settings
2. Login as admin
3. Create/Edit settings:
   - image_generation_model → gemini-2.5-flash-image
   - upscale_model → gemini-2.5-flash-image
4. Save
```

### Method 2: Laravel Tinker
```bash
php artisan tinker
```
```php
Setting::set('image_generation_model', 'gemini-2.5-flash-image');
Setting::set('upscale_model', 'gemini-2.5-flash-image');

// Verify
Setting::getImageModel();  // gemini-2.5-flash-image
Setting::getUpscaleModel(); // gemini-2.5-flash-image
```

### Method 3: Database Direct
```sql
INSERT INTO settings (key, value, created_at, updated_at) 
VALUES 
  ('image_generation_model', 'gemini-2.5-flash-image', NOW(), NOW()),
  ('upscale_model', 'gemini-2.5-flash-image', NOW(), NOW())
ON DUPLICATE KEY UPDATE 
  value = VALUES(value), 
  updated_at = NOW();
```

### Method 4: Database Seeder
```php
// database/seeders/ImageModelSeeder.php
public function run()
{
    Setting::set('image_generation_model', 'gemini-2.5-flash-image');
    Setting::set('upscale_model', 'gemini-2.5-flash-image');
}
```
```bash
php artisan db:seed --class=ImageModelSeeder
```

## 📁 File Structure

```
.env
├── GOOGLE_AI_API_KEY=...        ← API Key (Required)
└── (No model config here!)

database/settings table
├── image_generation_model         ← Model Name (Required)
└── upscale_model                 ← Upscale Model (Optional)

app/Models/Setting.php
├── getImageModel()               ← Getter with fallback
└── getUpscaleModel()             ← Getter with fallback

config/services.php
└── google_ai.api_key             ← References .env
```

## 🧪 Verification Commands

```bash
# Check API key is set
php artisan tinker
>>> config('services.google_ai.api_key')
# Should return: "AIzaSy..."

# Check image model is set
>>> Setting::getImageModel()
# Should return: "gemini-2.5-flash-image"

# Check upscale model is set
>>> Setting::getUpscaleModel()
# Should return: "gemini-2.5-flash-image"

# View all settings
>>> Setting::all()

# View specific settings
>>> Setting::where('key', 'LIKE', '%model%')->get()
```

## 🔄 Changing Models (No Restart Needed!)

```bash
# Change to a different model
php artisan tinker
>>> Setting::set('image_generation_model', 'gemini-2.0-flash-image');

# Test immediately - no restart!
curl -X POST "http://127.0.0.1:8000/api/v1/images/generate" \
  -H "Authorization: Bearer TOKEN" \
  -d '{"prompt":"test"}'
  
# Response will use new model immediately!
```

## 📋 Default Values

If settings are **not in database**, these defaults are used:

```php
// app/Models/Setting.php

public static function getImageModel(): string
{
    return self::get('image_generation_model', 'gemini-2.5-flash-image');
    //                                          ↑ Fallback default
}

public static function getUpscaleModel(): string
{
    return self::get('upscale_model', 'imagen-03-002');
    //                                 ↑ Fallback default
}
```

## 🎓 Best Practices

1. **Always use Admin Panel** for model changes
2. **Document model changes** in change log
3. **Test before changing** in production
4. **Monitor costs** after switching models
5. **Keep API key secure** in .env (never commit!)

## 📖 Related Documentation

- **ADMIN_SETTINGS_GUIDE.md** - Detailed admin panel guide
- **GOOGLE_GEMINI_SETUP.md** - Initial setup instructions
- **NEXT_STEPS.md** - Quick start guide

---

**Summary**: 
- API Key → `.env` file
- Model Name → Admin Settings (database)
- No restart needed for model changes!
