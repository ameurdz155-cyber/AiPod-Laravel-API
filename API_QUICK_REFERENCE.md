# 🎨 AI Pod - Image Generation API Quick Reference

## 📋 Quick Start

### 1. Get API Key
```
Visit: https://aistudio.google.com/apikey
Add to .env: GOOGLE_AI_API_KEY=your_key_here
```

### 2. Test Endpoints
```
Swagger UI: http://127.0.0.1:8000/api/documentation
Section: Image Generation
```

## 🚀 API Endpoints

### Generate Image
```http
POST /api/v1/images/generate
Authorization: Bearer {token}
Content-Type: application/json

{
  "prompt": "A beautiful sunset over mountains",
  "aspect_ratio": "16:9",
  "samples": 1
}
```

**Cost**: 10 credits/image

### Edit Image
```http
POST /api/v1/images/upscale
Authorization: Bearer {token}
Content-Type: application/json

{
  "image": "data:image/png;base64,...",
  "prompt": "Enhance quality and add vibrant colors",
  "aspect_ratio": "1:1"
}
```

**Cost**: 5 credits/edit

### Get Settings
```http
GET /api/v1/images/settings
Authorization: Bearer {token}
```

## 📐 Aspect Ratios

| Ratio | Size | Best For |
|-------|------|----------|
| **1:1** | 1024×1024 | Social media, Instagram posts |
| **16:9** | 1344×768 | YouTube thumbnails, websites |
| **9:16** | 768×1344 | Instagram stories, TikTok |
| **4:5** | 896×1152 | Instagram feed (portrait) |
| **21:9** | 1536×672 | Cinematic, ultrawide |

## ✍️ Prompt Templates

### Photorealistic
```
A photorealistic [shot type] of [subject], [action], set in [environment]. 
Illuminated by [lighting], creating [mood]. Captured with [camera details].
```

### Logo/Text
```
Create a [style] logo for [brand] with text "[text]" in [font]. 
Design should be [adjectives] with [colors].
```

### Product
```
A high-resolution product photo of [product] on [background]. 
Lighting: [setup]. Angle: [type] to showcase [feature].
```

## ⚡ cURL Examples

### Generate Image
```bash
curl -X POST "http://127.0.0.1:8000/api/v1/images/generate" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "prompt": "A photorealistic coffee cup on a wooden table",
    "aspect_ratio": "4:5",
    "samples": 2
  }'
```

### Edit Image
```bash
curl -X POST "http://127.0.0.1:8000/api/v1/images/upscale" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "image": "data:image/png;base64,...",
    "prompt": "Make the colors more vibrant",
    "aspect_ratio": "1:1"
  }'
```

## 🔧 Configuration

### .env Setup
```env
GOOGLE_AI_API_KEY=AIzaSy...your_key_here
GEMINI_IMAGE_MODEL=gemini-2.5-flash-image
```

### Database Settings
Update in `settings` table:
- `image_generation_model` → Model name
- `upscale_model` → Upscale model name

## 💳 Credits System

| Action | Cost |
|--------|------|
| Generate 1 image | 10 credits |
| Generate 4 images | 40 credits |
| Edit 1 image | 5 credits |

Check balance:
```http
GET /api/v1/credits/balance
Authorization: Bearer {token}
```

## ⚠️ Error Codes

| Code | Meaning | Solution |
|------|---------|----------|
| **400** | Bad request | Check request format |
| **401** | No auth token | Add Bearer token |
| **402** | Insufficient credits | Add credits to account |
| **500** | API error | Check API key & logs |

## 🔍 Testing

### 1. Login
```bash
curl -X POST "http://127.0.0.1:8000/api/v1/login" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

### 2. Save Token
```bash
export TOKEN="your_token_here"
```

### 3. Generate
```bash
curl -X POST "http://127.0.0.1:8000/api/v1/images/generate" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"prompt":"A sunset","aspect_ratio":"16:9"}'
```

## 📊 Monitoring

### Check Logs
```bash
tail -f storage/logs/laravel.log
```

### Test API Key
```bash
curl "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image:generateContent?key=YOUR_KEY" \
  -H 'Content-Type: application/json' \
  -d '{"contents":[{"parts":[{"text":"test"}]}],"generationConfig":{"responseModalities":["Image"]}}'
```

## 🔗 Resources

- **API Docs**: http://127.0.0.1:8000/api/documentation
- **Full Guide**: GOOGLE_GEMINI_SETUP.md
- **Google AI Studio**: https://aistudio.google.com
- **Gemini Docs**: https://ai.google.dev/gemini-api/docs/image-generation

## 💡 Pro Tips

1. **Be Specific**: More details = better results
2. **Use Templates**: Follow prompt structure for consistency
3. **Iterate**: Start simple, refine with follow-up edits
4. **Save Costs**: Generate at lower resolution first, upscale later
5. **Batch Wisely**: Max 4 images/request to avoid timeouts

---

**Need Help?** Check GOOGLE_GEMINI_SETUP.md for detailed documentation
