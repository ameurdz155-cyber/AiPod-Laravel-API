# Google Imagen Upscaling Setup Guide

## Overview
The Image Upscaling API now uses **Google Imagen 4.0** via Vertex AI for professional-grade image upscaling with 2x, 3x, or 4x resolution enhancement.

## API Endpoints

### 1. **Image Generation** (Gemini 2.5 Flash Image)
- **Endpoint**: `POST /api/v1/images/generate`
- **Purpose**: Generate images from text prompts
- **Model**: `gemini-2.5-flash-image`
- **Credits**: 10 per image

### 2. **Image Editing** (Gemini 2.5 Flash Image)
- **Endpoint**: `POST /api/v1/images/edit`
- **Purpose**: Edit/enhance images with AI instructions
- **Model**: `gemini-2.5-flash-image`
- **Credits**: 5 per edit

### 3. **Image Upscaling** (Imagen 4.0)
- **Endpoint**: `POST /api/v1/images/upscale`
- **Purpose**: Upscale images to higher resolution (2x, 3x, 4x)
- **Model**: `imagen-4.0-upscale-preview`
- **Credits**: 5 per upscale

---

## Setup Instructions

### Step 1: Google Cloud Project Setup

1. **Create Google Cloud Project**
   - Go to: https://console.cloud.google.com/
   - Click "Select a project" → "New Project"
   - Enter project name (e.g., "ai-pod-api")
   - Click "Create"

2. **Enable Vertex AI API**
   - Go to: https://console.cloud.google.com/apis/library
   - Search for "Vertex AI API"
   - Click "Enable"

3. **Get Project ID**
   - Go to: https://console.cloud.google.com/home/dashboard
   - Copy your Project ID (e.g., `my-project-12345`)

### Step 2: Authentication Setup

#### Option A: Development (Using gcloud CLI)

1. **Install Google Cloud SDK**
   ```bash
   # Download from: https://cloud.google.com/sdk/docs/install
   # Or use package manager
   ```

2. **Authenticate**
   ```bash
   gcloud auth application-default login
   ```

3. **Get Access Token**
   ```bash
   gcloud auth application-default print-access-token
   ```
   - Copy the token (starts with `ya29.`)
   - Valid for 1 hour

#### Option B: Production (Service Account)

1. **Create Service Account**
   - Go to: https://console.cloud.google.com/iam-admin/serviceaccounts
   - Click "Create Service Account"
   - Name: `imagen-api-service`
   - Click "Create and Continue"

2. **Grant Permissions**
   - Add role: `Vertex AI User`
   - Click "Continue" → "Done"

3. **Create Key**
   - Click on the service account
   - Go to "Keys" tab
   - Click "Add Key" → "Create new key"
   - Choose "JSON"
   - Download the key file
   - Save as `google-cloud-key.json` in your project root

4. **Set Environment Variable**
   ```bash
   # Windows PowerShell
   $env:GOOGLE_APPLICATION_CREDENTIALS="C:\path\to\google-cloud-key.json"
   
   # Linux/Mac
   export GOOGLE_APPLICATION_CREDENTIALS="/path/to/google-cloud-key.json"
   ```

### Step 3: Configure Laravel

1. **Update `.env` file**
   ```env
   # Google Cloud Configuration
   GOOGLE_CLOUD_PROJECT_ID=your-project-id
   GOOGLE_CLOUD_REGION=us-central1
   
   # For Development (get token from: gcloud auth application-default print-access-token)
   GOOGLE_CLOUD_ACCESS_TOKEN=ya29.your-access-token-here
   
   # For Production (path to service account key file)
   # GOOGLE_APPLICATION_CREDENTIALS=/path/to/google-cloud-key.json
   ```

2. **Available Regions**
   - `us-central1` (Iowa)
   - `us-east1` (South Carolina)
   - `us-west1` (Oregon)
   - `europe-west1` (Belgium)
   - `europe-west4` (Netherlands)
   - `asia-southeast1` (Singapore)

### Step 4: Admin Settings

1. **Configure Upscale Model**
   - Go to: http://127.0.0.1:8000/admin/settings
   - Set **Upscale Model**: `imagen-4.0-upscale-preview`
   - Click "Save"

---

## API Usage

### Upscale Image (Imagen)

**Endpoint**: `POST /api/v1/images/upscale`

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `image` | file | ✅ Yes | Image file (max 7MB, jpg/png/webp) |
| `upscale_factor` | string | ✅ Yes | `x2`, `x3`, or `x4` |
| `add_watermark` | boolean | No | Add Google watermark (default: true) |
| `output_mime_type` | string | No | `image/png` or `image/jpeg` |
| `compression_quality` | integer | No | JPEG quality 0-100 (default: 75) |

**Example Request (cURL)**:
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/upscale \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "image=@photo.jpg" \
  -F "upscale_factor=x2" \
  -F "add_watermark=false" \
  -F "output_mime_type=image/png"
```

**Example Response**:
```json
{
  "success": true,
  "model": "imagen-4.0-upscale-preview",
  "image": "http://127.0.0.1:8000/assets/images/img_20251113120530_a9f3k2x7.png",
  "upscale_factor": "x2",
  "credits_used": 5,
  "remaining_credits": 95
}
```

### Edit Image (Gemini)

**Endpoint**: `POST /api/v1/images/edit`

**Parameters**:
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| `image` | file | ✅ Yes | Image file (max 7MB) |
| `prompt` | string | ✅ Yes | Editing instructions |
| `aspect_ratio` | string | No | Output aspect ratio |
| `temperature` | float | No | Creativity (0.0-2.0) |
| `top_p` | float | No | Nucleus sampling (0.0-1.0) |
| `seed` | integer | No | Random seed |

**Example Request (cURL)**:
```bash
curl -X POST http://127.0.0.1:8000/api/v1/images/edit \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -F "image=@photo.jpg" \
  -F "prompt=Enhance quality, add vibrant colors, cinematic lighting" \
  -F "aspect_ratio=16:9" \
  -F "temperature=0.8"
```

**Example Response**:
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "image": "http://127.0.0.1:8000/assets/images/img_20251113120645_k8m2n5p9.png",
  "credits_used": 5,
  "remaining_credits": 90
}
```

---

## Upscale Factors Explained

### x2 (2x Upscaling)
- **Input**: 1024x1024 → **Output**: 2048x2048
- **Best for**: Quick enhancement, social media
- **Processing time**: ~3-5 seconds

### x3 (3x Upscaling)
- **Input**: 1024x1024 → **Output**: 3072x3072
- **Best for**: Print materials, detailed work
- **Processing time**: ~5-8 seconds

### x4 (4x Upscaling)
- **Input**: 1024x1024 → **Output**: 4096x4096
- **Best for**: Professional print, large displays
- **Processing time**: ~8-12 seconds

---

## Watermark Options

### With Watermark (`add_watermark: true`)
- Google SynthID watermark embedded
- Invisible to human eye
- Detectable by verification tools
- Recommended for public use

### Without Watermark (`add_watermark: false`)
- No watermark added
- Clean output
- Use for internal/private projects

---

## Output Formats

### PNG (`image/png`)
- **Lossless compression**
- **Transparency support**: Yes
- **File size**: Larger
- **Best for**: Graphics, screenshots, images with text
- **Compression quality**: N/A (lossless)

### JPEG (`image/jpeg`)
- **Lossy compression**
- **Transparency support**: No
- **File size**: Smaller
- **Best for**: Photos, natural images
- **Compression quality**: 0-100 (default: 75)
  - 0-50: Low quality, small file
  - 50-75: Good balance
  - 75-90: High quality
  - 90-100: Maximum quality, large file

---

## Troubleshooting

### Error: "Google Cloud project ID not configured"
**Solution**: Add `GOOGLE_CLOUD_PROJECT_ID` to `.env`
```env
GOOGLE_CLOUD_PROJECT_ID=your-project-id
```

### Error: "Vertex AI access token not configured"
**Solution**: Get access token and add to `.env`
```bash
# Run this command
gcloud auth application-default print-access-token

# Copy token to .env
GOOGLE_CLOUD_ACCESS_TOKEN=ya29.your-token-here
```

### Error: "Permission denied"
**Solution**: Enable Vertex AI API
1. Go to: https://console.cloud.google.com/apis/library
2. Search "Vertex AI API"
3. Click "Enable"

### Error: "Token expired"
**Solution**: Access tokens expire after 1 hour
```bash
# Get new token
gcloud auth application-default print-access-token

# Update .env with new token
```

### Error: "Invalid region"
**Solution**: Use supported region
```env
# Use one of these
GOOGLE_CLOUD_REGION=us-central1
GOOGLE_CLOUD_REGION=us-east1
GOOGLE_CLOUD_REGION=europe-west1
```

---

## Production Deployment

### Using Service Account (Recommended)

1. **Create service account** (see Step 2, Option B above)

2. **Update Laravel code** to use service account

   In `ImageController.php`, replace `getVertexAIAccessToken()`:
   ```php
   private function getVertexAIAccessToken(): string
   {
       $keyPath = env('GOOGLE_APPLICATION_CREDENTIALS');
       
       if (!$keyPath || !file_exists($keyPath)) {
           throw new \Exception('Service account key file not found');
       }
       
       // Use Google Auth library to get token
       putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $keyPath);
       
       $client = new \Google\Client();
       $client->useApplicationDefaultCredentials();
       $client->addScope('https://www.googleapis.com/auth/cloud-platform');
       
       $token = $client->fetchAccessTokenWithAssertion();
       return $token['access_token'];
   }
   ```

3. **Install Google Auth library**
   ```bash
   composer require google/auth
   ```

4. **Update `.env`**
   ```env
   GOOGLE_APPLICATION_CREDENTIALS=/path/to/google-cloud-key.json
   ```

---

## Cost Optimization

### Imagen Upscaling Pricing
- **x2**: ~$0.02 per image
- **x3**: ~$0.03 per image
- **x4**: ~$0.04 per image

### Tips
1. **Cache upscaled images** - Don't upscale same image twice
2. **Use appropriate factor** - Don't always use x4
3. **Batch processing** - Queue multiple requests
4. **Monitor usage** - Track API calls in Google Cloud Console

---

## Testing Checklist

- [ ] Upload image and upscale with x2 factor
- [ ] Test x3 and x4 upscaling
- [ ] Test with watermark enabled/disabled
- [ ] Test PNG output format
- [ ] Test JPEG output with different quality levels
- [ ] Verify file is saved to assets/images
- [ ] Check credits are deducted correctly
- [ ] Test with insufficient credits
- [ ] Verify access token works
- [ ] Test with different regions

---

## API Comparison

| Feature | Generate (Gemini) | Edit (Gemini) | Upscale (Imagen) |
|---------|------------------|---------------|------------------|
| **Model** | gemini-2.5-flash-image | gemini-2.5-flash-image | imagen-4.0-upscale-preview |
| **Input** | Text + optional images | Image + text prompt | Image only |
| **Output** | New image(s) | Modified image | Upscaled image |
| **Max outputs** | 10 images | 1 image | 1 image |
| **Factors** | N/A | N/A | x2, x3, x4 |
| **Credits** | 10 per image | 5 per edit | 5 per upscale |
| **Authentication** | API Key | API Key | OAuth2 Token |

---

## Related Documentation

- [GEMINI_API_FULL_PARAMETERS.md](./GEMINI_API_FULL_PARAMETERS.md) - Gemini API parameters
- [IMAGE_STORAGE_UPDATE.md](./IMAGE_STORAGE_UPDATE.md) - File storage details
- [GOOGLE_GEMINI_SETUP.md](./GOOGLE_GEMINI_SETUP.md) - Initial setup

---

## Resources

- **Imagen Documentation**: https://cloud.google.com/vertex-ai/generative-ai/docs/image/upscale-image
- **Vertex AI Console**: https://console.cloud.google.com/vertex-ai
- **Google Cloud SDK**: https://cloud.google.com/sdk/docs/install
- **Service Accounts**: https://cloud.google.com/iam/docs/service-accounts
- **Swagger UI**: http://127.0.0.1:8000/api/documentation

---

**Last Updated**: November 13, 2025  
**Laravel**: 12.37.0  
**PHP**: 8.2.12
