# Mask-Based Image Editing with Imagen

This document explains how to use the mask-based image editing feature powered by Google Imagen.

## Overview

Mask-based editing allows you to modify specific areas of an image using a mask. The mask defines which parts of the image should be edited according to your text prompt, while other areas remain unchanged.

## How It Works

1. **Base Image**: The original image you want to edit
2. **Mask Image**: A black and white image where:
   - **White areas** = regions to edit/replace
   - **Black areas** = regions to keep unchanged
   - Gray areas = partial blending
3. **Prompt**: Text description of what you want in the masked area

## API Endpoint

```
POST /api/v1/images/edit-mask
```

### Authentication
Requires Bearer token authentication via Laravel Sanctum.

### Request Parameters

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `base_image` | file | Yes | Original image to edit (max 7MB, jpg/png/webp) |
| `mask_image` | file | Yes | Mask defining edit area (max 7MB, jpg/png/webp) |
| `prompt` | string | Yes | Description of what to place in masked area (max 2000 chars) |
| `seed` | integer | No | Random seed for consistent results |
| `guidance_scale` | integer | No | Prompt strength: 0-9 (low), 10-20 (medium), 21+ (high). Default: 21 |
| `number_of_images` | integer | No | Number of variations (1-8, default: 1) |

### Example Request

```bash
curl -X POST "http://127.0.0.1:8000/api/v1/images/edit-mask" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json" \
  -F "base_image=@path/to/original.jpg" \
  -F "mask_image=@path/to/mask.png" \
  -F "prompt=Replace with a beautiful sunset sky" \
  -F "guidance_scale=21" \
  -F "number_of_images=1" \
  -F "seed=42"
```

### Response

```json
{
  "success": true,
  "model": "imagegeneration@002",
  "images": [
    "http://127.0.0.1:8000/assets/images/img_20251113143530_f9k2h4x7.png",
    "http://127.0.0.1:8000/assets/images/img_20251113143531_a2b3c4d5.png"
  ],
  "credits_used": 16,
  "remaining_credits": 84
}
```

## Creating Mask Images

### Option 1: Manual Creation
1. Use an image editor (Photoshop, GIMP, etc.)
2. Create a new layer with the same dimensions as your base image
3. Paint white over areas you want to edit
4. Keep the rest black
5. Export as PNG

### Option 2: Programmatic Creation (PHP)
```php
// Create a white mask for the top half of an image
$img = imagecreatetruecolor(1024, 1024);
$white = imagecolorallocate($img, 255, 255, 255);
$black = imagecolorallocate($img, 0, 0, 0);

// Fill with black
imagefill($img, 0, 0, $black);

// Draw white rectangle on top half
imagefilledrectangle($img, 0, 0, 1024, 512, $white);

// Save mask
imagepng($img, 'mask.png');
```

### Option 3: AI Tools
Use AI tools like:
- Photoshop's "Select Subject"
- GIMP's "Foreground Select"
- Online tools like remove.bg for background masks

## Use Cases

### 1. Background Replacement
- **Mask**: White background, black subject
- **Prompt**: "Beautiful mountain landscape with sunset"

### 2. Object Addition
- **Mask**: White area where you want to add something
- **Prompt**: "A red sports car"

### 3. Sky Replacement
- **Mask**: White sky area, black foreground
- **Prompt**: "Dramatic stormy clouds with lightning"

### 4. Product Mockups
- **Mask**: White area around product
- **Prompt**: "Modern minimalist studio background with soft shadows"

### 5. Face Modification
- **Mask**: White face area, black background
- **Prompt**: "Smiling expression with professional makeup"

## Tips for Best Results

1. **High Quality Masks**
   - Use clean, sharp edges in your mask
   - Avoid jagged or blurry mask edges
   - Ensure mask matches base image dimensions

2. **Effective Prompts**
   - Be specific and descriptive
   - Include style, colors, lighting
   - Example: "Sunset sky with vibrant orange and pink colors, dramatic clouds"

3. **Guidance Scale**
   - **Low (0-9)**: More creative, less prompt adherence
   - **Medium (10-20)**: Balanced creativity and prompt following
   - **High (21+)**: Strict prompt adherence, less creativity

4. **Seed Parameter**
   - Use same seed for reproducible results
   - Different seeds generate different variations
   - Useful for A/B testing different prompts

## Credits Cost

- **8 credits per image**
- If requesting multiple images: `8 × number_of_images`
- Example: 3 images = 24 credits

## Error Handling

### Common Errors

1. **"Insufficient credits"**
   - Check your credit balance
   - Purchase more credits if needed

2. **"Imagen Mask Edit API request failed: 400"**
   - Verify image formats (jpg, png, webp only)
   - Check file sizes (max 7MB each)
   - Ensure mask dimensions match base image

3. **"Failed to edit image with mask"**
   - Check internet connection
   - Verify Google Cloud project is configured
   - Ensure vertex_key.json is present

## Technical Details

### Model Used
- **Model**: `imagegeneration@002` (Imagen 2)
- **Mode**: `inpainting-insert`
- **Region**: us-central1 (configurable)

### API Configuration
The endpoint uses Vertex AI's Imagen model with the following setup:

```php
// In .env file
GOOGLE_CLOUD_PROJECT_ID=your-project-id
GOOGLE_CLOUD_REGION=us-central1

// Service account key
// Place vertex_key.json in project root
```

### Image Storage
- Edited images are saved to: `public/assets/images/`
- Filename format: `img_{timestamp}_{random8}.{extension}`
- Images are publicly accessible via URL

## Swagger UI Testing

1. Navigate to: `http://127.0.0.1:8000/api/documentation`
2. Authorize with your Bearer token
3. Find: **POST /api/v1/images/edit-mask**
4. Click "Try it out"
5. Upload base image and mask image
6. Enter prompt and optional parameters
7. Execute and view results

## Integration Examples

### JavaScript/Fetch
```javascript
const formData = new FormData();
formData.append('base_image', baseImageFile);
formData.append('mask_image', maskImageFile);
formData.append('prompt', 'Beautiful sunset sky');
formData.append('guidance_scale', 21);
formData.append('number_of_images', 2);

fetch('http://127.0.0.1:8000/api/v1/images/edit-mask', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer YOUR_TOKEN',
    'Accept': 'application/json'
  },
  body: formData
})
.then(response => response.json())
.then(data => console.log(data.images));
```

### Python/Requests
```python
import requests

url = "http://127.0.0.1:8000/api/v1/images/edit-mask"
headers = {
    "Authorization": "Bearer YOUR_TOKEN",
    "Accept": "application/json"
}
files = {
    'base_image': open('original.jpg', 'rb'),
    'mask_image': open('mask.png', 'rb')
}
data = {
    'prompt': 'Replace with a beautiful sunset sky',
    'guidance_scale': 21,
    'number_of_images': 1,
    'seed': 42
}

response = requests.post(url, headers=headers, files=files, data=data)
print(response.json()['images'])
```

### cURL
```bash
curl -X POST "http://127.0.0.1:8000/api/v1/images/edit-mask" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json" \
  -F "base_image=@original.jpg" \
  -F "mask_image=@mask.png" \
  -F "prompt=Beautiful sunset with vibrant colors" \
  -F "guidance_scale=21" \
  -F "seed=123"
```

## Comparison with Other Edit Methods

| Feature | Gemini Edit (/edit) | Mask Edit (/edit-mask) | Upscale (/upscale) |
|---------|-------------------|----------------------|-------------------|
| Model | Gemini 2.5 Flash | Imagen 2 | Imagen 3 |
| Input | 1 image + prompt | 2 images + prompt | 1 image |
| Precision | General editing | Precise area editing | Resolution only |
| Credits | 5 per image | 8 per image | 5 per image |
| Use Case | Style transfer, enhancement | Targeted modifications | Quality improvement |

## Troubleshooting

### Images Look Wrong
- Check mask contrast (pure white/black works best)
- Adjust guidance_scale (try 15-25 range)
- Be more specific in prompt

### Slow Response
- Normal for complex edits (up to 2 minutes)
- Timeout set to 120 seconds
- Larger images take longer

### Inconsistent Results
- Use seed parameter for consistency
- Same seed + prompt = similar results
- Change seed for more variations

## Support

For issues or questions:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Review error responses for details
3. Verify Google Cloud credentials
4. Ensure sufficient API quotas

## References

- [Google Imagen Documentation](https://cloud.google.com/vertex-ai/generative-ai/docs/image/edit-images)
- [Vertex AI API Reference](https://cloud.google.com/vertex-ai/docs/reference/rest)
- [Laravel Sanctum Documentation](https://laravel.com/docs/sanctum)
