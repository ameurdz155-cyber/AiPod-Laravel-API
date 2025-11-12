# Image Storage Update

## Overview
The Image Generation API has been updated to save generated images as files instead of returning base64-encoded data. This significantly reduces API response sizes and provides permanent URLs for accessing images.

## Changes Made

### 1. File Storage Implementation
- **Location**: `public/assets/images/`
- **Auto-creation**: Directory is created automatically if it doesn't exist
- **Permissions**: 0755 (read/write/execute for owner, read/execute for others)

### 2. Filename Format
Generated images use a timestamp + random string naming pattern:
```
img_{YmdHis}_{8-character-random}.{extension}
```

**Example**: `img_20251112143025_a8f3k2x9.png`

**Components**:
- `img_` - Prefix
- `20251112143025` - Timestamp (YmdHis format)
- `a8f3k2x9` - Random 8-character string
- `.png` - File extension (based on mime type)

### 3. Supported Image Formats
- PNG (`.png`) - `image/png`
- JPEG (`.jpg`) - `image/jpeg`
- GIF (`.gif`) - `image/gif`
- WebP (`.webp`) - `image/webp`

### 4. Response Format Change

**Before** (Base64):
```json
{
  "success": true,
  "images": [
    "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAA..."
  ]
}
```

**After** (URLs):
```json
{
  "success": true,
  "images": [
    "http://127.0.0.1:8000/assets/images/img_20251112143025_a8f3k2x9.png"
  ]
}
```

## Modified Files

### 1. `app/Http/Controllers/Api/ImageController.php`

#### New Imports
```php
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
```

#### New Method: `saveImageToAssets()`
```php
private function saveImageToAssets(string $base64Data, string $mimeType): string
{
    // Decode base64 image
    $imageContent = base64_decode($base64Data);
    
    // Determine file extension from mime type
    $extension = match($mimeType) {
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => 'png',
    };
    
    // Generate unique filename with timestamp and random string
    $timestamp = now()->format('YmdHis');
    $randomString = Str::random(8);
    $filename = "img_{$timestamp}_{$randomString}.{$extension}";
    
    // Create directory if it doesn't exist
    $directory = public_path('assets/images');
    if (!file_exists($directory)) {
        mkdir($directory, 0755, true);
    }
    
    // Save file
    $filePath = $directory . '/' . $filename;
    file_put_contents($filePath, $imageContent);
    
    // Return public URL
    return url('assets/images/' . $filename);
}
```

#### Modified Methods
- `callGeminiImageAPI()`: Now saves images to files and returns URLs
- `callGeminiImageEditAPI()`: Now saves edited images to files and returns URLs

### 2. Swagger Documentation
Updated OpenAPI annotations to reflect URL responses instead of base64 strings.

## Benefits

### 1. **Reduced Response Size**
- Base64 encoding increases data size by ~33%
- Image URLs are only a few bytes
- Faster API responses, especially for multiple images

### 2. **Permanent Storage**
- Images persist on the server
- Can be accessed directly via URL
- No need to decode base64 on client side

### 3. **Better Caching**
- Images can be cached by browsers
- CDN integration possible
- Reduced bandwidth usage

### 4. **Easier Integration**
- Direct image URLs work with `<img>` tags
- No JavaScript required for display
- Compatible with all platforms

## Git Configuration

Added `.gitignore` in `public/assets/images/`:
```gitignore
# Ignore all generated images
*.png
*.jpg
*.jpeg
*.gif
*.webp

# Keep this directory in git
!.gitignore
```

This ensures:
- Generated images are not committed to repository
- Directory structure is preserved
- Version control stays clean

## Usage Examples

### Generate Image
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "prompt": "A beautiful sunset over mountains",
    "num_images": 2
  }'
```

**Response**:
```json
{
  "success": true,
  "images": [
    "http://127.0.0.1:8000/assets/images/img_20251112143025_a8f3k2x9.png",
    "http://127.0.0.1:8000/assets/images/img_20251112143026_k5m9n2p4.png"
  ],
  "message": "2 image(s) generated successfully",
  "credits_used": 20,
  "remaining_credits": 980
}
```

### Edit/Upscale Image
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/upscale \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "image_url": "https://example.com/input.jpg",
    "prompt": "Enhance quality and add vibrant colors",
    "aspect_ratio": "16:9"
  }'
```

**Response**:
```json
{
  "success": true,
  "image": "http://127.0.0.1:8000/assets/images/img_20251112143530_x7y8z9a1.png",
  "message": "Image edited successfully",
  "credits_used": 5,
  "remaining_credits": 975
}
```

## Testing Checklist

- [ ] Generate single image and verify file is created
- [ ] Generate multiple images and verify unique filenames
- [ ] Verify images are accessible via returned URLs
- [ ] Test with different image formats (PNG, JPEG, etc.)
- [ ] Verify directory is created if it doesn't exist
- [ ] Check file permissions (should be 0755)
- [ ] Verify .gitignore is working (images not tracked)
- [ ] Test image edit/upscale functionality
- [ ] Verify credit deduction still works correctly
- [ ] Test Swagger UI with new response format

## Maintenance

### Cleanup Old Images
To prevent disk space issues, consider implementing:

1. **Scheduled cleanup** (Laravel scheduler):
```php
// In app/Console/Kernel.php
$schedule->command('images:cleanup')->daily();
```

2. **Custom artisan command**:
```php
// Delete images older than 30 days
$files = glob(public_path('assets/images/img_*.{png,jpg,gif,webp}'), GLOB_BRACE);
foreach ($files as $file) {
    if (filemtime($file) < strtotime('-30 days')) {
        unlink($file);
    }
}
```

### Monitor Disk Usage
```bash
# Check directory size
du -sh public/assets/images/

# Count files
ls -1 public/assets/images/*.* | wc -l
```

## Security Considerations

1. **File Validation**: Images are generated by trusted AI service
2. **Unique Names**: Timestamp + random string prevents collisions
3. **Public Access**: Files are in public directory (intended behavior)
4. **No User Upload**: Only server-generated images (no upload vulnerability)

## Troubleshooting

### Images Not Accessible
1. Check directory permissions: `chmod -R 755 public/assets/images`
2. Verify Apache/Nginx serves public directory
3. Check `.htaccess` or server config

### Directory Not Created
1. Check parent directory permissions
2. Verify PHP has write access to `public/`
3. Check disk space: `df -h`

### Wrong File Extension
1. Verify Google Gemini API returns correct mime type
2. Check `saveImageToAssets()` match expression
3. Default extension is PNG if mime type unknown

## Related Documentation
- [IMPLEMENTATION_SUMMARY.md](./IMPLEMENTATION_SUMMARY.md) - Complete feature overview
- [GOOGLE_GEMINI_SETUP.md](./GOOGLE_GEMINI_SETUP.md) - API integration guide
- [API_QUICK_REFERENCE.md](./API_QUICK_REFERENCE.md) - Endpoint reference
- [ADMIN_SETTINGS_GUIDE.md](./ADMIN_SETTINGS_GUIDE.md) - Model configuration

## Version
- **Updated**: 2025-11-12
- **Laravel**: 12.37.0
- **PHP**: 8.2.12
