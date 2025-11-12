<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use GuzzleHttp\Client;

class ImageController extends Controller
{
    /**
     * Generate image from prompt
     *
     * @OA\Post(
     *     path="/api/v1/images/generate",
     *     summary="Generate an image from text prompt",
     *     description="Generate an image using the configured image generation model. Requires Bearer token authentication. Deducts credits from user balance.",
     *     tags={"Image Generation","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"prompt"},
     *             @OA\Property(property="prompt", type="string", example="A beautiful sunset over mountains"),
     *             @OA\Property(property="width", type="integer", example=1024, description="Image width (optional)"),
     *             @OA\Property(property="height", type="integer", example=1024, description="Image height (optional)"),
     *             @OA\Property(property="samples", type="integer", example=1, description="Number of images to generate (optional, default: 1)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image generated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="gemini-2.5-flash-image"),
     *             @OA\Property(property="images", type="array", @OA\Items(type="string"), description="Array of base64 encoded images or URLs"),
     *             @OA\Property(property="credits_used", type="number", format="float", example=10),
     *             @OA\Property(property="remaining_credits", type="number", format="float", example=90)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request or insufficient credits",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function generate(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:2000',
            'width' => 'nullable|integer|min:256|max:2048',
            'height' => 'nullable|integer|min:256|max:2048',
            'aspect_ratio' => 'nullable|string|in:1:1,2:3,3:2,3:4,4:3,4:5,5:4,9:16,16:9,21:9',
            'samples' => 'nullable|integer|min:1|max:4',
        ]);

        $user = $request->user();
        $creditsRequired = 10; // Base cost per image
        $samples = $request->input('samples', 1);
        $totalCredits = $creditsRequired * $samples;

        // Check if user has enough credits
        if ($user->credit_points < $totalCredits) {
            return response()->json([
                'message' => 'Insufficient credits',
                'required' => $totalCredits,
                'available' => $user->credit_points
            ], 400);
        }

        try {
            // Get the configured image generation model
            $model = Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Call Google Gemini API
            $images = $this->callGeminiImageAPI(
                $request->input('prompt'),
                $request->input('aspect_ratio', '1:1'),
                $samples,
                $model
            );

            // Deduct credits only after successful generation
            $user->deductCredits($totalCredits);

            return response()->json([
                'success' => true,
                'model' => $model,
                'images' => $images,
                'credits_used' => $totalCredits,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate images',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Call Google Gemini Image Generation API
     */
    private function callGeminiImageAPI(string $prompt, string $aspectRatio, int $samples, string $model)
    {
        $apiKey = config('services.google_ai.api_key');
        
        if (!$apiKey) {
            throw new \Exception('Google AI API key not configured. Please set GOOGLE_AI_API_KEY in your .env file');
        }

        $client = new Client();
        $images = [];

        // Generate images based on samples count
        for ($i = 0; $i < $samples; $i++) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            
            $response = $client->post($url, [
                'json' => [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'responseModalities' => ['Image'],
                        'imageConfig' => [
                            'aspectRatio' => $aspectRatio
                        ]
                    ]
                ],
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]);

            $result = json_decode($response->getBody(), true);
            
            // Extract image from response
            if (isset($result['candidates'][0]['content']['parts'])) {
                foreach ($result['candidates'][0]['content']['parts'] as $part) {
                    if (isset($part['inlineData']['data'])) {
                        // Return base64 encoded image with data URI prefix
                        $mimeType = $part['inlineData']['mimeType'] ?? 'image/png';
                        $imageData = $part['inlineData']['data'];
                        $images[] = "data:{$mimeType};base64,{$imageData}";
                    }
                }
            }
        }

        if (empty($images)) {
            throw new \Exception('No images generated from API. Please check your API key and model configuration');
        }

        return $images;
    }

    /**
     * Upscale an image
     *
     * @OA\Post(
     *     path="/api/v1/images/upscale",
     *     summary="Upscale an image",
     *     description="Upscale an image using the configured upscale model. Requires Bearer token authentication. Deducts credits from user balance.",
     *     tags={"Image Generation","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"image"},
     *             @OA\Property(property="image", type="string", example="base64_encoded_image_data", description="Base64 encoded image or image URL"),
     *             @OA\Property(property="scale", type="integer", example=2, description="Upscale factor (2x, 4x, etc.)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image upscaled successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="imagen-03-002"),
     *             @OA\Property(property="image", type="string", description="Base64 encoded upscaled image"),
     *             @OA\Property(property="credits_used", type="number", format="float", example=5),
     *             @OA\Property(property="remaining_credits", type="number", format="float", example=95)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request or insufficient credits",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function upscale(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
            'prompt' => 'required|string|max:2000',
            'aspect_ratio' => 'nullable|string|in:1:1,2:3,3:2,3:4,4:3,4:5,5:4,9:16,16:9,21:9',
            'scale' => 'nullable|integer|min:2|max:4',
        ]);

        $user = $request->user();
        $creditsRequired = 5;

        // Check if user has enough credits
        if ($user->credit_points < $creditsRequired) {
            return response()->json([
                'message' => 'Insufficient credits',
                'required' => $creditsRequired,
                'available' => $user->credit_points
            ], 400);
        }

        try {
            // Get the configured upscale model (fallback to image generation model)
            $model = Setting::getUpscaleModel() ?? Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Call Google Gemini API for image editing
            $enhancedImage = $this->callGeminiImageEditAPI(
                $request->input('image'),
                $request->input('prompt'),
                $request->input('aspect_ratio', '1:1'),
                $model
            );

            // Deduct credits only after successful enhancement
            $user->deductCredits($creditsRequired);

            return response()->json([
                'success' => true,
                'model' => $model,
                'image' => $enhancedImage,
                'credits_used' => $creditsRequired,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to enhance image',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Call Google Gemini Image Editing API
     */
    private function callGeminiImageEditAPI(string $imageData, string $prompt, string $aspectRatio, string $model)
    {
        $apiKey = config('services.google_ai.api_key');
        
        if (!$apiKey) {
            throw new \Exception('Google AI API key not configured. Please set GOOGLE_AI_API_KEY in your .env file');
        }

        // Extract base64 data from data URI if present
        if (strpos($imageData, 'data:') === 0) {
            $parts = explode(',', $imageData);
            $base64Data = $parts[1] ?? $imageData;
            
            // Extract mime type
            preg_match('/data:([^;]+);/', $imageData, $matches);
            $mimeType = $matches[1] ?? 'image/png';
        } else {
            $base64Data = $imageData;
            $mimeType = 'image/png';
        }

        $client = new Client();
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
        
        $response = $client->post($url, [
            'json' => [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inlineData' => [
                                    'mimeType' => $mimeType,
                                    'data' => $base64Data
                                ]
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'responseModalities' => ['Image'],
                    'imageConfig' => [
                        'aspectRatio' => $aspectRatio
                    ]
                ]
            ],
            'headers' => [
                'Content-Type' => 'application/json'
            ]
        ]);

        $result = json_decode($response->getBody(), true);
        
        // Extract image from response
        if (isset($result['candidates'][0]['content']['parts'])) {
            foreach ($result['candidates'][0]['content']['parts'] as $part) {
                if (isset($part['inlineData']['data'])) {
                    $responseMimeType = $part['inlineData']['mimeType'] ?? 'image/png';
                    $responseImageData = $part['inlineData']['data'];
                    return "data:{$responseMimeType};base64,{$responseImageData}";
                }
            }
        }

        throw new \Exception('No image returned from API. Please check your API key and model configuration');
    }

    /**
     * Get current image generation settings
     *
     * @OA\Get(
     *     path="/api/v1/images/settings",
     *     summary="Get image generation settings",
     *     description="Get the current image generation model and upscale model. Requires Bearer token authentication.",
     *     tags={"Image Generation","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Settings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="image_generation_model", type="string", example="gemini-2.5-flash-image"),
     *             @OA\Property(property="upscale_model", type="string", example="imagen-03-002"),
     *             @OA\Property(property="credits_per_generation", type="number", example=10),
     *             @OA\Property(property="credits_per_upscale", type="number", example=5)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function settings(Request $request)
    {
        return response()->json([
            'image_generation_model' => Setting::getImageModel(),
            'upscale_model' => Setting::getUpscaleModel(),
            'credits_per_generation' => 10,
            'credits_per_upscale' => 5
        ]);
    }
}
