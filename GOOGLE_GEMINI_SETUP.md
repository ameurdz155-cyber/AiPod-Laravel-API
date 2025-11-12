# Google Gemini 2.5 Flash Image API Integration

This application integrates with Google's Gemini 2.5 Flash Image model for AI-powered image generation and editing.

## Features

- **Text-to-Image Generation**: Generate high-quality images from text prompts
- **Image Editing**: Enhance and modify existing images with text instructions
- **Multiple Aspect Ratios**: Support for various aspect ratios (1:1, 16:9, 9:16, etc.)
- **Batch Generation**: Generate up to 4 images in a single request
- **Credit System**: Integrated with user credit balance (10 credits/image, 5 credits/edit)

## Setup Instructions

### 1. Get Your Google AI API Key

1. Visit [Google AI Studio](https://aistudio.google.com/apikey)
2. Sign in with your Google account
3. Click on "Get API Key" or "Create API Key"
4. Copy your API key

### 2. Configure Environment Variables

Add the following to your `.env` file:

```env
# Google AI (Gemini) Configuration
GOOGLE_AI_API_KEY=your_actual_api_key_here
GEMINI_IMAGE_MODEL=gemini-2.5-flash-image
```

**Important**: Replace `your_actual_api_key_here` with your actual API key from Google AI Studio.

### 3. Verify Configuration

Check that the configuration is loaded correctly:

```bash
php artisan tinker
config('services.google_ai.api_key')
```

Should return your API key (not null).

## API Endpoints

### 1. Generate Images from Text

**Endpoint**: `POST /api/v1/images/generate`

**Authentication**: Bearer Token required

**Request Body**:
```json
{
  "prompt": "A photorealistic close-up of a nano banana dish in a fancy restaurant with a Gemini theme",
  "aspect_ratio": "1:1",
  "samples": 1
}
```

**Parameters**:
- `prompt` (required): Text description of the image to generate (max 2000 characters)
- `aspect_ratio` (optional): Image aspect ratio
  - Options: `1:1`, `2:3`, `3:2`, `3:4`, `4:3`, `4:5`, `5:4`, `9:16`, `16:9`, `21:9`
  - Default: `1:1`
- `samples` (optional): Number of images to generate (1-4)
  - Default: `1`

**Response**:
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "images": [
    "data:image/png;base64,iVBORw0KGgoAAAANS..."
  ],
  "credits_used": 10,
  "remaining_credits": 90
}
```

**Credits Cost**: 10 credits per image

### 2. Edit/Enhance Images

**Endpoint**: `POST /api/v1/images/upscale`

**Authentication**: Bearer Token required

**Request Body**:
```json
{
  "image": "data:image/png;base64,iVBORw0KGgoAAAANS...",
  "prompt": "Enhance the image quality and make it more vibrant with better lighting",
  "aspect_ratio": "1:1"
}
```

**Parameters**:
- `image` (required): Base64 encoded image (with or without data URI prefix)
- `prompt` (required): Instructions for editing/enhancing the image (max 2000 characters)
- `aspect_ratio` (optional): Output aspect ratio (same options as generate)

**Response**:
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "image": "data:image/png;base64,iVBORw0KGgoAAAANS...",
  "credits_used": 5,
  "remaining_credits": 85
}
```

**Credits Cost**: 5 credits per edit

### 3. Get Settings

**Endpoint**: `GET /api/v1/images/settings`

**Authentication**: Bearer Token required

**Response**:
```json
{
  "image_generation_model": "gemini-2.5-flash-image",
  "upscale_model": "gemini-2.5-flash-image",
  "credits_per_generation": 10,
  "credits_per_upscale": 5
}
```

## Supported Aspect Ratios

| Aspect Ratio | Resolution | Use Case |
|--------------|------------|----------|
| 1:1 | 1024x1024 | Square images, social media posts |
| 2:3 | 832x1248 | Portrait photos |
| 3:2 | 1248x832 | Standard photography |
| 3:4 | 864x1184 | Portrait orientation |
| 4:3 | 1184x864 | Classic display format |
| 4:5 | 896x1152 | Instagram portrait |
| 5:4 | 1152x896 | Traditional format |
| 9:16 | 768x1344 | Vertical video/stories |
| 16:9 | 1344x768 | Widescreen, videos |
| 21:9 | 1536x672 | Ultrawide, cinematic |

## Prompt Best Practices

### For Photorealistic Images

```
A photorealistic [shot type] of [subject], [action or expression], 
set in [environment]. The scene is illuminated by [lighting description], 
creating a [mood] atmosphere. Captured with a [camera/lens details], 
emphasizing [key textures and details].
```

Example:
```
A photorealistic close-up portrait of an elderly Japanese ceramicist, 
hands shaping wet clay on a pottery wheel, set in a traditional workshop. 
The scene is illuminated by soft, natural window light from the left, 
creating a warm, contemplative atmosphere. Captured with a Canon EOS R5 
and 85mm f/1.2 lens, emphasizing the texture of the clay and the artisan's weathered hands.
```

### For Product Images

```
A high-resolution, studio-lit product photograph of a [product description] 
on a [background surface]. The lighting is a [lighting setup] to [purpose]. 
The camera angle is a [angle type] to showcase [feature].
```

Example:
```
A high-resolution, studio-lit product photograph of a minimalist ceramic coffee mug 
on a white marble surface. The lighting is a three-point softbox setup to eliminate 
harsh shadows. The camera angle is a 45-degree overhead shot to showcase the rim 
and handle design.
```

### For Logos and Text

```
Create a [image type] for [brand/concept] with the text "[text]" 
in a [font style]. The design should be [style], with a [color scheme].
```

Example:
```
Create a modern, minimalist logo for a coffee shop called "The Daily Grind" 
in a clean sans-serif font. The design should be professional and inviting, 
with a warm brown and cream color scheme.
```

## Testing with Swagger UI

1. Navigate to `http://your-domain/api/documentation`
2. Click "Authorize" and enter your Bearer token
3. Expand the "Image Generation" section
4. Try the `/api/v1/images/generate` endpoint
5. Use the example request body and modify the prompt

## Error Handling

### Common Errors

**402 - Insufficient Credits**:
```json
{
  "message": "Insufficient credits",
  "required": 10,
  "available": 5
}
```
Solution: Add credits to user account

**500 - API Configuration Error**:
```json
{
  "success": false,
  "message": "Failed to generate images",
  "error": "Google AI API key not configured..."
}
```
Solution: Verify `GOOGLE_AI_API_KEY` in `.env` file

**500 - API Key Invalid**:
```json
{
  "success": false,
  "message": "Failed to generate images",
  "error": "API key not valid..."
}
```
Solution: Check API key validity at [Google AI Studio](https://aistudio.google.com/apikey)

## Rate Limits & Pricing

- **Free Tier**: 15 requests per minute, 1500 requests per day
- **Paid Plans**: Higher rate limits available

For current pricing, visit: [Google AI Pricing](https://ai.google.dev/gemini-api/docs/pricing)

## Additional Resources

- [Google Gemini Image Generation Docs](https://ai.google.dev/gemini-api/docs/image-generation)
- [Google AI Studio](https://aistudio.google.com/)
- [API Reference](https://ai.google.dev/api/generate-content)
- [Prompting Guide](https://ai.google.dev/gemini-api/docs/prompting-strategies)

## Troubleshooting

### Images Not Generating

1. Check API key is set correctly in `.env`
2. Verify API key is active in Google AI Studio
3. Check application logs: `tail -f storage/logs/laravel.log`
4. Test API key directly with curl:

```bash
curl "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image:generateContent?key=YOUR_API_KEY" \
  -H 'Content-Type: application/json' \
  -d '{
    "contents": [{
      "parts": [{"text": "A beautiful sunset"}]
    }],
    "generationConfig": {
      "responseModalities": ["Image"]
    }
  }'
```

### Base64 Image Too Large

If you encounter size limits with base64 images:
- Consider saving images to storage instead of returning base64
- Use image compression before sending to API
- Split large batch operations into smaller requests

## Security Notes

- **Never commit** your `GOOGLE_AI_API_KEY` to version control
- Keep `.env` file secure and out of the web root
- Rotate API keys periodically
- Monitor API usage in Google AI Studio dashboard
- Implement rate limiting on your API endpoints
