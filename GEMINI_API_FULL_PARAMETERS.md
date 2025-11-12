# Google Gemini 2.5 Flash Image - Full API Parameters Guide

## Overview
The Image Generation API now supports **all parameters** available in the Google Gemini 2.5 Flash Image API, including:
- ✅ File upload support (browse and select images)
- ✅ Reference images (up to 3 images)
- ✅ Advanced generation parameters (temperature, topP, seed, etc.)
- ✅ Safety settings
- ✅ Multiple output formats

## Updated: November 12, 2025

---

## 1. Generate Image Endpoint

### `POST /api/v1/images/generate`

Generate images from text prompts with optional reference images.

### Content-Type
```
multipart/form-data
```

### Parameters

| Parameter | Type | Required | Description | Example |
|-----------|------|----------|-------------|---------|
| `prompt` | string | ✅ Yes | Text description of the image | "A beautiful sunset over mountains" |
| `aspect_ratio` | string | No | Output aspect ratio | "16:9" (default: "1:1") |
| `num_images` | integer | No | Number of images to generate (1-10) | 2 (default: 1) |
| `reference_images` | file[] | No | Reference images (max 3, 7MB each) | Browse and select images |
| `temperature` | float | No | Creativity control (0.0-2.0) | 1.0 (default: 1.0) |
| `top_p` | float | No | Nucleus sampling (0.0-1.0) | 0.95 (default: 0.95) |
| `max_output_tokens` | integer | No | Max tokens in response (1-32768) | 8192 |
| `seed` | integer | No | Random seed for consistency | 12345 |
| `safety_block_threshold` | string | No | Safety filter level | "BLOCK_MEDIUM_AND_ABOVE" |

#### Aspect Ratios
```
1:1, 3:2, 2:3, 3:4, 4:3, 4:5, 5:4, 9:16, 16:9, 21:9
```

#### Safety Thresholds
```
BLOCK_NONE
BLOCK_LOW_AND_ABOVE
BLOCK_MEDIUM_AND_ABOVE  (recommended)
BLOCK_ONLY_HIGH
```

### Request Example (cURL)
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "prompt=A futuristic city with flying cars at sunset" \
  -F "aspect_ratio=16:9" \
  -F "num_images=2" \
  -F "temperature=1.2" \
  -F "top_p=0.9" \
  -F "seed=42" \
  -F "reference_images[]=@/path/to/image1.jpg" \
  -F "reference_images[]=@/path/to/image2.png"
```

### Request Example (Swagger UI)
In Swagger UI at `http://127.0.0.1:8000/api/documentation`:
1. Click "Authorize" and enter Bearer token
2. Expand `POST /api/v1/images/generate`
3. Click "Try it out"
4. Fill in parameters:
   - **prompt**: "A beautiful landscape with mountains"
   - **aspect_ratio**: Select from dropdown (e.g., "16:9")
   - **num_images**: 2
   - **temperature**: 1.0
   - **reference_images**: Click "Choose File" to browse and select images
5. Click "Execute"

### Response Example
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "images": [
    "http://127.0.0.1:8000/assets/images/img_20251112143025_a8f3k2x9.png",
    "http://127.0.0.1:8000/assets/images/img_20251112143026_k5m9n2p4.png"
  ],
  "credits_used": 20,
  "remaining_credits": 80
}
```

### Credits Cost
- **10 credits** per image
- Example: `num_images=2` costs 20 credits

---

## 2. Edit/Upscale Image Endpoint

### `POST /api/v1/images/upscale`

Edit, enhance, or upscale an existing image with AI.

### Content-Type
```
multipart/form-data
```

### Parameters

| Parameter | Type | Required | Description | Example |
|-----------|------|----------|-------------|---------|
| `image` | file | ✅ Yes | Image file to edit (max 7MB) | Browse and select image |
| `prompt` | string | ✅ Yes | Instructions for editing | "Enhance quality, add vibrant colors" |
| `aspect_ratio` | string | No | Output aspect ratio | "16:9" (default: "1:1") |
| `temperature` | float | No | Creativity control (0.0-2.0) | 1.0 (default: 1.0) |
| `top_p` | float | No | Nucleus sampling (0.0-1.0) | 0.95 (default: 0.95) |
| `max_output_tokens` | integer | No | Max tokens in response | 8192 |
| `seed` | integer | No | Random seed for consistency | 12345 |
| `safety_block_threshold` | string | No | Safety filter level | "BLOCK_MEDIUM_AND_ABOVE" |

#### Supported Image Formats
```
JPEG (.jpg, .jpeg)
PNG (.png)
WebP (.webp)
```

### Request Example (cURL)
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/upscale \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "image=@/path/to/photo.jpg" \
  -F "prompt=Enhance the image quality, increase sharpness, and make colors more vibrant" \
  -F "aspect_ratio=16:9" \
  -F "temperature=0.8" \
  -F "seed=100"
```

### Request Example (Swagger UI)
1. Click "Authorize" and enter Bearer token
2. Expand `POST /api/v1/images/upscale`
3. Click "Try it out"
4. Fill in parameters:
   - **image**: Click "Choose File" to browse and select
   - **prompt**: "Enhance quality and add cinematic lighting"
   - **aspect_ratio**: "16:9"
   - **temperature**: 1.0
5. Click "Execute"

### Response Example
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "image": "http://127.0.0.1:8000/assets/images/img_20251112143530_f9k2h4x7.png",
  "credits_used": 5,
  "remaining_credits": 95
}
```

### Credits Cost
- **5 credits** per edit/upscale

---

## 3. Parameter Details

### Temperature (`temperature`)
Controls the randomness and creativity of the output.

- **Range**: 0.0 - 2.0
- **Default**: 1.0
- **Low (0.0-0.5)**: More deterministic, consistent results
- **Medium (0.6-1.2)**: Balanced creativity
- **High (1.3-2.0)**: More creative, diverse outputs

**Use Cases**:
- Logo design → 0.3-0.5 (consistency)
- Artistic images → 1.0-1.5 (creativity)
- Experimental art → 1.5-2.0 (maximum creativity)

### Top-P (`top_p`)
Nucleus sampling - controls diversity by considering only the most probable tokens.

- **Range**: 0.0 - 1.0
- **Default**: 0.95
- **Low (0.1-0.5)**: More focused, less diverse
- **High (0.8-1.0)**: More diverse options

**Recommendation**: Keep at 0.95 for best results

### Max Output Tokens (`max_output_tokens`)
Limits the complexity of the generated image.

- **Range**: 1 - 32,768
- **Default**: Auto (model decides)
- **Usage**: Rarely needed, let model decide

### Seed (`seed`)
Makes generation deterministic for reproducibility.

- **Type**: Integer
- **Purpose**: Same prompt + same seed = same image
- **Use Case**: When you need consistent results across multiple runs

**Example**:
```bash
# First request
seed=42 → generates image A

# Second request with same prompt and seed
seed=42 → generates same image A
```

### Safety Block Threshold (`safety_block_threshold`)
Controls content filtering.

- **BLOCK_NONE**: No filtering (not recommended)
- **BLOCK_LOW_AND_ABOVE**: Very strict filtering
- **BLOCK_MEDIUM_AND_ABOVE**: ✅ Recommended (default)
- **BLOCK_ONLY_HIGH**: Only block extreme content

**Applied to**:
- Sexually explicit content
- Hate speech
- Harassment
- Dangerous content

---

## 4. File Upload Guide

### Using Swagger UI
1. Navigate to `http://127.0.0.1:8000/api/documentation`
2. Authorize with Bearer token
3. Select the endpoint (generate or upscale)
4. Click "Try it out"
5. For file fields:
   - **Single file**: Click "Choose File" → Select image
   - **Multiple files** (`reference_images`): Click "Choose Files" → Select up to 3 images
6. Fill other parameters
7. Click "Execute"

### Using Postman
1. Create new request: POST `http://127.0.0.1:8000/api/v1/images/generate`
2. Headers:
   - `Authorization`: Bearer YOUR_TOKEN
3. Body → Select "form-data"
4. Add fields:
   - `prompt`: Text input
   - `aspect_ratio`: Text input
   - `num_images`: Text input
   - `reference_images`: File → Click "Select Files"
   - `temperature`: Text input
5. Send request

### Using JavaScript (Fetch)
```javascript
const formData = new FormData();
formData.append('prompt', 'A futuristic city');
formData.append('aspect_ratio', '16:9');
formData.append('num_images', '2');
formData.append('temperature', '1.0');

// Add reference images
const file1 = document.getElementById('file1').files[0];
const file2 = document.getElementById('file2').files[0];
formData.append('reference_images[]', file1);
formData.append('reference_images[]', file2);

fetch('http://127.0.0.1:8000/api/v1/images/generate', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer YOUR_TOKEN'
  },
  body: formData
})
.then(response => response.json())
.then(data => console.log(data));
```

### Using Python (Requests)
```python
import requests

url = 'http://127.0.0.1:8000/api/v1/images/generate'
headers = {
    'Authorization': 'Bearer YOUR_TOKEN'
}

files = {
    'reference_images[]': ('image1.jpg', open('image1.jpg', 'rb'), 'image/jpeg'),
    'reference_images[]': ('image2.png', open('image2.png', 'rb'), 'image/png')
}

data = {
    'prompt': 'A beautiful landscape',
    'aspect_ratio': '16:9',
    'num_images': '2',
    'temperature': '1.0',
    'seed': '42'
}

response = requests.post(url, headers=headers, files=files, data=data)
print(response.json())
```

---

## 5. Reference Images

### What are Reference Images?
Reference images guide the AI to generate images with similar:
- Style
- Composition
- Color palette
- Visual elements

### Limits
- **Maximum**: 3 images per request
- **Max size**: 7MB per image
- **Formats**: JPEG, PNG, WebP

### Example Use Cases

#### 1. Style Transfer
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "prompt=A portrait of a woman in this artistic style" \
  -F "reference_images[]=@picasso_painting.jpg" \
  -F "aspect_ratio=3:4"
```

#### 2. Product Variations
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "prompt=Same product but in a modern minimalist setting" \
  -F "reference_images[]=@product_original.jpg" \
  -F "num_images=3"
```

#### 3. Scene Recreation
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/generate \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "prompt=Recreate this scene but at night with city lights" \
  -F "reference_images[]=@daytime_city.jpg"
```

---

## 6. Best Practices

### For Image Generation

1. **Be Specific in Prompts**
   - ❌ "A car"
   - ✅ "A red sports car driving on a coastal highway at sunset, cinematic lighting"

2. **Use Appropriate Aspect Ratios**
   - Social media posts: 1:1
   - Desktop wallpapers: 16:9
   - Mobile wallpapers: 9:16
   - Portraits: 3:4 or 2:3

3. **Temperature Settings**
   - Product photos: 0.3-0.5
   - Creative art: 1.0-1.5
   - Experimental: 1.5-2.0

4. **Reference Images**
   - Use high-quality reference images
   - Ensure references match your desired style
   - Don't mix conflicting styles

### For Image Editing/Upscaling

1. **Clear Instructions**
   - ❌ "Make it better"
   - ✅ "Increase sharpness, enhance colors, add depth of field, improve lighting"

2. **Aspect Ratio Changes**
   - Changing aspect ratio may crop or add content
   - Use prompts to guide what should be added

3. **Quality Enhancement**
   ```
   "Upscale image quality, enhance details, improve sharpness, 
   reduce noise, increase color vibrancy, professional photo quality"
   ```

---

## 7. Error Handling

### Common Errors

#### Insufficient Credits
```json
{
  "success": false,
  "message": "Insufficient credits",
  "required": 20,
  "available": 5
}
```
**Solution**: Add more credits via `/api/v1/credits/add`

#### File Too Large
```json
{
  "success": false,
  "message": "The image must not be greater than 7168 kilobytes."
}
```
**Solution**: Compress image or use smaller file

#### Invalid Aspect Ratio
```json
{
  "success": false,
  "message": "The selected aspect ratio is invalid."
}
```
**Solution**: Use one of: 1:1, 3:2, 2:3, 3:4, 4:3, 4:5, 5:4, 9:16, 16:9, 21:9

#### API Key Not Configured
```json
{
  "success": false,
  "message": "Google AI API key not configured"
}
```
**Solution**: Set `GOOGLE_AI_API_KEY` in `.env` file

---

## 8. Testing Checklist

### Basic Tests
- [ ] Generate single image with text prompt
- [ ] Generate multiple images (2-3)
- [ ] Upload and edit an image
- [ ] Test different aspect ratios
- [ ] Test with reference images

### Advanced Tests
- [ ] Test temperature variations (0.5, 1.0, 1.5)
- [ ] Test with seed for consistency
- [ ] Test safety thresholds
- [ ] Test maximum file size (7MB)
- [ ] Test with 3 reference images
- [ ] Test with 10 output images

### Error Handling Tests
- [ ] Test with insufficient credits
- [ ] Test with oversized images
- [ ] Test with unsupported formats
- [ ] Test with invalid parameters
- [ ] Test without authentication

---

## 9. Swagger UI Examples

### Example 1: Simple Text-to-Image
```
Endpoint: POST /api/v1/images/generate

Parameters:
- prompt: "A majestic lion in the African savanna at golden hour"
- aspect_ratio: "16:9"
- num_images: 1

Result: 1 image, 10 credits
```

### Example 2: Multiple Images with Style
```
Endpoint: POST /api/v1/images/generate

Parameters:
- prompt: "Modern minimalist logo for a tech startup"
- aspect_ratio: "1:1"
- num_images: 4
- temperature: 0.5
- seed: 12345

Result: 4 similar images, 40 credits
```

### Example 3: Image Enhancement
```
Endpoint: POST /api/v1/images/upscale

Parameters:
- image: [Upload file]
- prompt: "Professional photo quality, enhance details, vibrant colors, 4K quality"
- aspect_ratio: "16:9"
- temperature: 0.8

Result: 1 enhanced image, 5 credits
```

### Example 4: Style Transfer
```
Endpoint: POST /api/v1/images/generate

Parameters:
- prompt: "A portrait in this artistic style"
- reference_images: [Upload reference style image]
- aspect_ratio: "3:4"
- num_images: 2

Result: 2 images in reference style, 20 credits
```

---

## 10. API Limits & Quotas

### Gemini 2.5 Flash Image Limits

| Feature | Limit |
|---------|-------|
| Maximum input tokens | 32,768 |
| Maximum output tokens | 32,768 |
| Maximum images per prompt (input) | 3 |
| Maximum image size (input) | 7 MB |
| Maximum output images per prompt | 10 |
| Supported MIME types | image/png, image/jpeg, image/webp |
| Temperature range | 0.0 - 2.0 |
| Top-P range | 0.0 - 1.0 |

### Our API Limits

| Feature | Limit |
|---------|-------|
| Maximum reference images | 3 |
| Maximum output images | 10 |
| Maximum file size | 7 MB |
| Credits per generation | 10 per image |
| Credits per edit/upscale | 5 per image |

---

## 11. Related Documentation

- [IMAGE_STORAGE_UPDATE.md](./IMAGE_STORAGE_UPDATE.md) - File storage implementation
- [GOOGLE_GEMINI_SETUP.md](./GOOGLE_GEMINI_SETUP.md) - Initial setup guide
- [API_QUICK_REFERENCE.md](./API_QUICK_REFERENCE.md) - Quick reference
- [ADMIN_SETTINGS_GUIDE.md](./ADMIN_SETTINGS_GUIDE.md) - Admin configuration

---

## 12. Support & Resources

- **Swagger UI**: http://127.0.0.1:8000/api/documentation
- **Admin Panel**: http://127.0.0.1:8000/admin/settings
- **Google Gemini Docs**: https://cloud.google.com/vertex-ai/generative-ai/docs/models/gemini/2-5-flash-image
- **API Reference**: https://cloud.google.com/vertex-ai/generative-ai/docs/model-reference/inference

---

**Last Updated**: November 12, 2025  
**Version**: 2.0  
**Laravel**: 12.37.0  
**PHP**: 8.2.12
