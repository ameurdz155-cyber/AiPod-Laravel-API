# 🔧 Admin Settings Configuration Guide

## Image Generation Model Settings

The image generation model is configured through the **Admin Settings Panel**, not through environment variables. This allows you to change models without redeploying or restarting the application.

## 📍 Accessing Admin Settings

**URL**: `http://127.0.0.1:8000/admin/settings`

**Requirements**: 
- Must be logged in as admin user
- Role: `admin`

## ⚙️ Required Settings

### 1. Image Generation Model

**Setting Key**: `image_generation_model`

**Setting Value**: `gemini-2.5-flash-image`

**Description**: The Google Gemini model used for text-to-image generation

**Available Models**:
- `gemini-2.5-flash-image` (Recommended - Latest Gemini model)
- `gemini-2.0-flash-image` (Previous version)
- `imagen-4` (Google's specialized image model)

### 2. Upscale Model (Optional)

**Setting Key**: `upscale_model`

**Setting Value**: `gemini-2.5-flash-image` or `imagen-03-002`

**Description**: The model used for image editing/enhancement

**Note**: If not set, the system will use the same model as `image_generation_model`

## 📝 How to Configure via Admin Panel

### Using Filament Admin Panel:

1. **Login to Admin Panel**
   ```
   URL: http://127.0.0.1:8000/admin
   Email: admin@example.com
   Password: password
   ```

2. **Navigate to Settings**
   ```
   Click: Settings → All Settings
   ```

3. **Add/Edit Image Model Setting**
   
   Click "Create" or edit existing setting:
   
   | Field | Value |
   |-------|-------|
   | **Key** | `image_generation_model` |
   | **Value** | `gemini-2.5-flash-image` |

4. **Add/Edit Upscale Model Setting**
   
   Click "Create" or edit existing setting:
   
   | Field | Value |
   |-------|-------|
   | **Key** | `upscale_model` |
   | **Value** | `gemini-2.5-flash-image` |

5. **Save**
   
   Click "Save" button

## 🗄️ Database Configuration

The settings are stored in the `settings` table:

```sql
-- View current settings
SELECT * FROM settings WHERE key LIKE '%model%';

-- Add image generation model
INSERT INTO settings (key, value, created_at, updated_at) 
VALUES ('image_generation_model', 'gemini-2.5-flash-image', NOW(), NOW())
ON DUPLICATE KEY UPDATE value = 'gemini-2.5-flash-image', updated_at = NOW();

-- Add upscale model
INSERT INTO settings (key, value, created_at, updated_at) 
VALUES ('upscale_model', 'gemini-2.5-flash-image', NOW(), NOW())
ON DUPLICATE KEY UPDATE value = 'gemini-2.5-flash-image', updated_at = NOW();
```

### Using Laravel Tinker:

```bash
php artisan tinker
```

```php
// Set image generation model
App\Models\Setting::set('image_generation_model', 'gemini-2.5-flash-image');

// Set upscale model
App\Models\Setting::set('upscale_model', 'gemini-2.5-flash-image');

// Verify settings
App\Models\Setting::getImageModel();  // Should return: gemini-2.5-flash-image
App\Models\Setting::getUpscaleModel(); // Should return: gemini-2.5-flash-image

// View all settings
App\Models\Setting::all();
```

## 🔍 Verify Configuration

### 1. Check via API

```bash
curl -X GET "http://127.0.0.1:8000/api/v1/images/settings" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Expected Response**:
```json
{
  "image_generation_model": "gemini-2.5-flash-image",
  "upscale_model": "gemini-2.5-flash-image",
  "credits_per_generation": 10,
  "credits_per_upscale": 5
}
```

### 2. Check via Swagger UI

1. Visit: `http://127.0.0.1:8000/api/documentation`
2. Authorize with Bearer token
3. Execute: `GET /api/v1/images/settings`
4. Verify the response shows correct models

### 3. Check via Database

```bash
php artisan tinker
```

```php
Setting::where('key', 'image_generation_model')->first();
Setting::where('key', 'upscale_model')->first();
```

## 🎯 Default Behavior

If the settings are **not configured** in the database:

- **Image Generation Model**: Falls back to `gemini-2.5-flash-image` (hardcoded in `Setting::getImageModel()`)
- **Upscale Model**: Falls back to `imagen-03-002` (hardcoded in `Setting::getUpscaleModel()`)

## 🔄 Changing Models

To change the image generation model:

### Option 1: Admin Panel (Recommended)
1. Go to `http://127.0.0.1:8000/admin/settings`
2. Edit `image_generation_model` setting
3. Change value to desired model
4. Save

### Option 2: Database Direct Update
```sql
UPDATE settings 
SET value = 'new-model-name', updated_at = NOW() 
WHERE key = 'image_generation_model';
```

### Option 3: Laravel Tinker
```php
Setting::set('image_generation_model', 'new-model-name');
```

**No server restart required!** Changes take effect immediately.

## 📊 Available Gemini Models

| Model | Version | Best For | Status |
|-------|---------|----------|--------|
| **gemini-2.5-flash-image** | Latest | All purposes | ✅ Recommended |
| gemini-2.0-flash-image | Previous | General use | ✅ Stable |
| gemini-1.5-flash-image | Older | Legacy support | ⚠️ Deprecated soon |

## 🛡️ Environment Variable (Fallback Only)

The `.env` file only contains the **API key**, not the model:

```env
# .env file
GOOGLE_AI_API_KEY=your_api_key_here

# Note: Model is configured in Admin Settings, not here!
```

This design allows:
- ✅ Hot-swapping models without code deployment
- ✅ Different models per environment (dev/staging/prod)
- ✅ A/B testing different models
- ✅ Admin control without developer intervention

## 🧪 Testing Different Models

### Test with gemini-2.5-flash-image:

```bash
# Set model
php artisan tinker
>>> Setting::set('image_generation_model', 'gemini-2.5-flash-image');

# Test generation
curl -X POST "http://127.0.0.1:8000/api/v1/images/generate" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"prompt":"A sunset","aspect_ratio":"16:9"}'
```

### Test with imagen-4:

```bash
# Set model
php artisan tinker
>>> Setting::set('image_generation_model', 'imagen-4');

# Test generation (same API call as above)
```

## 📝 Seeder for Default Settings

Create a seeder to set default values:

```php
// database/seeders/DefaultSettingsSeeder.php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class DefaultSettingsSeeder extends Seeder
{
    public function run()
    {
        Setting::set('image_generation_model', 'gemini-2.5-flash-image');
        Setting::set('upscale_model', 'gemini-2.5-flash-image');
        
        $this->command->info('✅ Default image model settings created!');
    }
}
```

Run the seeder:
```bash
php artisan db:seed --class=DefaultSettingsSeeder
```

## 🚨 Troubleshooting

### "Model not found" error

**Problem**: Invalid model name in settings

**Solution**:
```php
// Check current value
Setting::get('image_generation_model');

// Set to valid model
Setting::set('image_generation_model', 'gemini-2.5-flash-image');
```

### Settings not taking effect

**Problem**: Cached config

**Solution**:
```bash
php artisan config:clear
php artisan cache:clear
```

### Can't access admin panel

**Problem**: Not logged in as admin

**Solution**:
```bash
php artisan tinker
>>> $user = User::where('email', 'admin@example.com')->first();
>>> $user->role = 'admin';
>>> $user->save();
```

## 📖 Related Documentation

- **Setup Guide**: `GOOGLE_GEMINI_SETUP.md`
- **Quick Reference**: `API_QUICK_REFERENCE.md`
- **Implementation**: `IMPLEMENTATION_SUMMARY.md`
- **Next Steps**: `NEXT_STEPS.md`

## 🎉 Quick Setup Checklist

- [ ] Login to admin panel (`http://127.0.0.1:8000/admin`)
- [ ] Navigate to Settings
- [ ] Create/Edit `image_generation_model` = `gemini-2.5-flash-image`
- [ ] Create/Edit `upscale_model` = `gemini-2.5-flash-image`
- [ ] Add `GOOGLE_AI_API_KEY` to `.env` file
- [ ] Test via API: `GET /api/v1/images/settings`
- [ ] Generate test image to verify

---

**Admin Panel**: http://127.0.0.1:8000/admin/settings  
**Model Configuration**: Database-driven (settings table)  
**No restart required**: Changes apply immediately
