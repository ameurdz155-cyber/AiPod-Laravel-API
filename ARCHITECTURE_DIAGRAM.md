# 🎨 Google Gemini Image Generation - Architecture Diagram

## System Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                     CLIENT APPLICATION                           │
│  (Mobile App, Web App, Postman, cURL, Swagger UI)              │
└────────────────────┬────────────────────────────────────────────┘
                     │
                     │ 1. POST /api/v1/images/generate
                     │    Authorization: Bearer {token}
                     │    {"prompt": "A sunset", "aspect_ratio": "16:9"}
                     │
                     ▼
┌─────────────────────────────────────────────────────────────────┐
│                    LARAVEL APPLICATION                           │
│                    (Port 8000)                                   │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  1. Route Middleware (auth:sanctum)                     │   │
│  │     - Validates Bearer token                            │   │
│  │     - Authenticates user                                │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
│                     ▼                                           │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  2. ImageController@generate                            │   │
│  │     - Validate request (prompt, aspect_ratio, samples)  │   │
│  │     - Check user credits                                │   │
│  │     - Calculate required credits (10 × samples)         │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
│                     ▼                                           │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  3. callGeminiImageAPI() Method                         │   │
│  │     - Get API key from config('services.google_ai.api_key')│
│  │     - Build request payload                             │   │
│  │     - Loop for each sample (1-4)                        │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
└─────────────────────┼───────────────────────────────────────────┘
                     │
                     │ 4. HTTP POST Request
                     │    https://generativelanguage.googleapis.com/
                     │    v1beta/models/gemini-2.5-flash-image:
                     │    generateContent?key={API_KEY}
                     │
                     ▼
┌─────────────────────────────────────────────────────────────────┐
│                  GOOGLE GEMINI API                               │
│               (Cloud-based AI Service)                           │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  5. Process Request                                     │   │
│  │     - Validate API key                                  │   │
│  │     - Parse prompt                                      │   │
│  │     - Generate image using Gemini 2.5 Flash Image      │   │
│  │     - Apply aspect ratio configuration                 │   │
│  │     - Encode image as base64                            │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
│                     ▼                                           │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  6. Return Response                                     │   │
│  │     {                                                   │   │
│  │       "candidates": [{                                  │   │
│  │         "content": {                                    │   │
│  │           "parts": [{                                   │   │
│  │             "inlineData": {                             │   │
│  │               "mimeType": "image/png",                 │   │
│  │               "data": "base64_image_data..."           │   │
│  │             }                                            │   │
│  │           }]                                             │   │
│  │         }                                                │   │
│  │       }]                                                 │   │
│  │     }                                                    │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
└─────────────────────┼───────────────────────────────────────────┘
                     │
                     │ 7. HTTP Response (JSON)
                     │
                     ▼
┌─────────────────────────────────────────────────────────────────┐
│                    LARAVEL APPLICATION                           │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  8. Process Response                                    │   │
│  │     - Extract base64 data from inlineData               │   │
│  │     - Format as data URI: data:image/png;base64,{data} │   │
│  │     - Add to images array                               │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
│                     ▼                                           │
│  ┌────────────────────────────────────────────────────────┐   │
│  │  9. Deduct Credits & Return                             │   │
│  │     - $user->deductCredits($totalCredits)               │   │
│  │     - Return JSON response to client                    │   │
│  │     {                                                   │   │
│  │       "success": true,                                  │   │
│  │       "model": "gemini-2.5-flash-image",               │   │
│  │       "images": ["data:image/png;base64,..."],         │   │
│  │       "credits_used": 10,                               │   │
│  │       "remaining_credits": 90                           │   │
│  │     }                                                    │   │
│  └──────────────────┬─────────────────────────────────────┘   │
│                     │                                           │
└─────────────────────┼───────────────────────────────────────────┘
                     │
                     │ 10. HTTP Response 200 OK
                     │     Content-Type: application/json
                     │
                     ▼
┌─────────────────────────────────────────────────────────────────┐
│                     CLIENT APPLICATION                           │
│  - Receives base64-encoded images                               │
│  - Displays images in UI                                        │
│  - Shows updated credit balance                                 │
└─────────────────────────────────────────────────────────────────┘
```

## Request/Response Detail

### API Request to Google Gemini
```json
POST https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-image:generateContent?key={API_KEY}
Content-Type: application/json

{
  "contents": [
    {
      "parts": [
        {
          "text": "A photorealistic sunset over mountains"
        }
      ]
    }
  ],
  "generationConfig": {
    "responseModalities": ["Image"],
    "imageConfig": {
      "aspectRatio": "16:9"
    }
  }
}
```

### Google Gemini Response
```json
{
  "candidates": [
    {
      "content": {
        "parts": [
          {
            "inlineData": {
              "mimeType": "image/png",
              "data": "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADU..."
            }
          }
        ]
      },
      "finishReason": "STOP",
      "safetyRatings": [...]
    }
  ],
  "usageMetadata": {
    "promptTokenCount": 10,
    "candidatesTokenCount": 1290,
    "totalTokenCount": 1300
  }
}
```

### Laravel API Response to Client
```json
{
  "success": true,
  "model": "gemini-2.5-flash-image",
  "images": [
    "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADU..."
  ],
  "credits_used": 10,
  "remaining_credits": 90
}
```

## Image Editing Flow

```
┌──────────────┐
│   CLIENT     │ 1. POST /api/v1/images/upscale
│              │    - image: base64 string
│              │    - prompt: "Enhance quality"
└──────┬───────┘    - aspect_ratio: "1:1"
       │
       ▼
┌──────────────────────────────────┐
│  ImageController@upscale         │
│  2. Validate & check credits     │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│  callGeminiImageEditAPI()        │
│  3. Extract base64 from data URI │
│  4. Build request with:          │
│     - text prompt                │
│     - inlineData (image)         │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│  Google Gemini API               │
│  5. Process image + prompt       │
│  6. Generate enhanced image      │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────────────────────────┐
│  Laravel Response                │
│  7. Return enhanced image        │
│  8. Deduct 5 credits             │
└──────┬───────────────────────────┘
       │
       ▼
┌──────────────┐
│   CLIENT     │ Receives enhanced image
└──────────────┘
```

## Database Schema

```
┌─────────────────────────┐
│        users            │
├─────────────────────────┤
│ id                      │
│ name                    │
│ email                   │
│ password                │
│ role (admin/user)       │
│ credit_points (decimal) │◄──── Credits for API usage
│ created_at              │
│ updated_at              │
└─────────────────────────┘

┌─────────────────────────┐
│       settings          │
├─────────────────────────┤
│ id                      │
│ key                     │
│ value                   │
│ created_at              │
│ updated_at              │
└─────────────────────────┘
     ▲
     │
     └─ image_generation_model → "gemini-2.5-flash-image"
     └─ upscale_model → "gemini-2.5-flash-image"
```

## Configuration Flow

```
.env file
   │
   │ GOOGLE_AI_API_KEY=AIzaSy...
   │ GEMINI_IMAGE_MODEL=gemini-2.5-flash-image
   │
   ▼
config/services.php
   │
   │ 'google_ai' => [
   │   'api_key' => env('GOOGLE_AI_API_KEY'),
   │   'model' => env('GEMINI_IMAGE_MODEL', 'gemini-2.5-flash-image'),
   │ ]
   │
   ▼
ImageController.php
   │
   │ $apiKey = config('services.google_ai.api_key');
   │ $model = Setting::getImageModel() ?? 'gemini-2.5-flash-image';
   │
   ▼
Google Gemini API Request
```

## Security Layers

```
┌─────────────────────────────────┐
│  1. HTTPS/TLS Encryption        │
│     (Secure communication)      │
└────────┬────────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  2. Laravel Sanctum             │
│     Bearer Token Authentication │
│     - Validates token           │
│     - Identifies user           │
└────────┬────────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  3. CSRF Protection Bypass      │
│     (API routes excluded)       │
└────────┬────────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  4. Input Validation            │
│     - Request validation rules  │
│     - Type checking             │
│     - Length limits             │
└────────┬────────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  5. Credit Authorization        │
│     - Check user balance        │
│     - Verify sufficient credits │
└────────┬────────────────────────┘
         │
         ▼
┌─────────────────────────────────┐
│  6. API Key Security            │
│     - Stored in .env            │
│     - Not in version control    │
│     - Server-side only          │
└─────────────────────────────────┘
```

## Error Handling Flow

```
Request → Validation Error → 400 Bad Request
                                   ↓
                            {"message": "validation errors"}

Request → No Auth Token → 401 Unauthorized
                                ↓
                         {"message": "Unauthenticated"}

Request → Low Credits → 400 Bad Request
                              ↓
                       {"message": "Insufficient credits",
                        "required": 10,
                        "available": 5}

Request → API Key Missing → 500 Internal Error
                                  ↓
                           {"success": false,
                            "message": "Failed to generate",
                            "error": "API key not configured"}

Request → Google API Error → 500 Internal Error
                                   ↓
                            {"success": false,
                             "message": "Failed to generate",
                             "error": "API error details"}
```

## Component Dependencies

```
┌────────────────────────┐
│   GuzzleHttp\Client    │ ← HTTP client for API calls
└───────────┬────────────┘
            │
            ▼
┌────────────────────────┐
│   ImageController      │ ← Main controller
└───────────┬────────────┘
            │
            ├──────► Setting Model (get models)
            │
            ├──────► User Model (check/deduct credits)
            │
            └──────► Google Gemini API (generate images)
```

---

**Visual Guide Version**: 1.0  
**Created**: January 2025  
**System**: Laravel + Google Gemini 2.5 Flash Image
