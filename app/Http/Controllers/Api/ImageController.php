<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageController extends Controller
{
    /**
     * Generate image from prompt
     *
     * @OA\Post(
     *     path="/api/v1/images/generate",
     *     summary="Generate an image from text prompt",
     *     description="Generate images using Google Gemini 2.5 Flash Image. Supports text-to-image generation with optional reference images. Requires Bearer token authentication.",
     *     tags={"Image Generation","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"prompt"},
     *                 @OA\Property(property="prompt", type="string", example="A beautiful sunset over mountains with vibrant colors", description="Text description of the image to generate"),
     *                 @OA\Property(property="aspect_ratio", type="string", example="16:9", description="Image aspect ratio: 1:1, 3:2, 2:3, 3:4, 4:3, 4:5, 5:4, 9:16, 16:9, 21:9", enum={"1:1", "3:2", "2:3", "3:4", "4:3", "4:5", "5:4", "9:16", "16:9", "21:9"}),
     *                 @OA\Property(property="num_images", type="integer", example=2, description="Number of images to generate (1-10, default: 1)"),
     *                 @OA\Property(property="reference_images", type="array", @OA\Items(type="string", format="binary"), description="Optional reference images (up to 3 images, max 7MB each)"),
     *                 @OA\Property(property="temperature", type="number", format="float", example=1.0, description="Controls randomness (0.0-2.0, default: 1.0). Lower = more deterministic"),
     *                 @OA\Property(property="top_p", type="number", format="float", example=0.95, description="Nucleus sampling (0.0-1.0, default: 0.95)"),
     *                 @OA\Property(property="max_output_tokens", type="integer", example=8192, description="Maximum tokens in response"),
     *                 @OA\Property(property="seed", type="integer", example=12345, description="Random seed for deterministic output"),
     *                 @OA\Property(property="safety_block_threshold", type="string", example="BLOCK_MEDIUM_AND_ABOVE", description="Safety filter threshold", enum={"BLOCK_NONE", "BLOCK_LOW_AND_ABOVE", "BLOCK_MEDIUM_AND_ABOVE", "BLOCK_ONLY_HIGH"})
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image generated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="gemini-2.5-flash-image"),
     *             @OA\Property(property="images", type="array", @OA\Items(type="string", example="http://127.0.0.1:8000/assets/images/img_20251112143025_a8f3k2x9.png"), description="Array of image URLs"),
     *             @OA\Property(property="credits_used", type="number", format="float", example=20),
     *             @OA\Property(property="remaining_credits", type="number", format="float", example=80)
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
            'aspect_ratio' => 'nullable|string|in:1:1,2:3,3:2,3:4,4:3,4:5,5:4,9:16,16:9,21:9',
            'num_images' => 'nullable|integer|min:1|max:10',
            'reference_images' => 'nullable|array|max:3',
            'reference_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:7168', // 7MB in KB
            'temperature' => 'nullable|numeric|min:0|max:2',
            'top_p' => 'nullable|numeric|min:0|max:1',
            'max_output_tokens' => 'nullable|integer|min:1|max:32768',
            'seed' => 'nullable|integer',
            'safety_block_threshold' => 'nullable|string|in:BLOCK_NONE,BLOCK_LOW_AND_ABOVE,BLOCK_MEDIUM_AND_ABOVE,BLOCK_ONLY_HIGH',
        ]);

        $user = $request->user();
        $creditsRequired = 10; // Base cost per image
        $numImages = $request->input('num_images', 1);
        $totalCredits = $creditsRequired * $numImages;

        // Check if user has enough credits
        if ($user->credit_points < $totalCredits) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits',
                'required' => $totalCredits,
                'available' => $user->credit_points
            ], 400);
        }

        try {
            // Get the configured image generation model
            $model = Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Process reference images if provided
            $referenceImages = [];
            if ($request->hasFile('reference_images')) {
                foreach ($request->file('reference_images') as $image) {
                    $imageData = base64_encode(file_get_contents($image->getRealPath()));
                    $mimeType = $image->getMimeType();
                    $referenceImages[] = [
                        'data' => $imageData,
                        'mimeType' => $mimeType
                    ];
                }
            }
            
            // Call Google Gemini API with all parameters
            $images = $this->callGeminiImageAPI(
                prompt: $request->input('prompt'),
                aspectRatio: $request->input('aspect_ratio', '1:1'),
                numImages: $numImages,
                model: $model,
                referenceImages: $referenceImages,
                temperature: $request->input('temperature'),
                topP: $request->input('top_p'),
                maxOutputTokens: $request->input('max_output_tokens'),
                seed: $request->input('seed'),
                safetyThreshold: $request->input('safety_block_threshold')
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
     * Call Google Gemini Image Generation API with full parameter support and save images to assets folder
     */
    private function callGeminiImageAPI(
        string $prompt, 
        string $aspectRatio, 
        int $numImages, 
        string $model,
        array $referenceImages = [],
        ?float $temperature = null,
        ?float $topP = null,
        ?int $maxOutputTokens = null,
        ?int $seed = null,
        ?string $safetyThreshold = null
    )
    {
        $apiKey = config('services.google_ai.api_key');
        
        if (!$apiKey) {
            throw new \Exception('Google AI API key not configured. Please set GOOGLE_AI_API_KEY in your .env file');
        }

        $client = new Client();
        $imageUrls = [];

        // Build content parts (text prompt + optional reference images)
        $contentParts = [
            ['text' => $prompt]
        ];
        
        // Add reference images to content
        foreach ($referenceImages as $refImage) {
            $contentParts[] = [
                'inlineData' => [
                    'mimeType' => $refImage['mimeType'],
                    'data' => $refImage['data']
                ]
            ];
        }

        // Build generation config
        $generationConfig = [
            'responseModalities' => ['Image'],
            'imageConfig' => [
                'aspectRatio' => $aspectRatio
            ]
        ];
        
        // Add optional generation parameters
        if ($temperature !== null) {
            $generationConfig['temperature'] = $temperature;
        }
        if ($topP !== null) {
            $generationConfig['topP'] = $topP;
        }
        if ($maxOutputTokens !== null) {
            $generationConfig['maxOutputTokens'] = $maxOutputTokens;
        }
        if ($seed !== null) {
            $generationConfig['seed'] = $seed;
        }
        
        // Build safety settings
        $safetySettings = [];
        if ($safetyThreshold) {
            $categories = [
                'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'HARM_CATEGORY_HATE_SPEECH',
                'HARM_CATEGORY_HARASSMENT',
                'HARM_CATEGORY_DANGEROUS_CONTENT'
            ];
            foreach ($categories as $category) {
                $safetySettings[] = [
                    'category' => $category,
                    'threshold' => $safetyThreshold
                ];
            }
        }

        // Generate images based on num_images count
        for ($i = 0; $i < $numImages; $i++) {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            
            $requestBody = [
                'contents' => [
                    [
                        'parts' => $contentParts
                    ]
                ],
                'generationConfig' => $generationConfig
            ];
            
            // Add safety settings if configured
            if (!empty($safetySettings)) {
                $requestBody['safetySettings'] = $safetySettings;
            }
            
            $response = $client->post($url, [
                'json' => $requestBody,
                'headers' => [
                    'Content-Type' => 'application/json'
                ]
            ]);

            $result = json_decode($response->getBody(), true);
            
            // Extract image from response and save to file
            if (isset($result['candidates'][0]['content']['parts'])) {
                foreach ($result['candidates'][0]['content']['parts'] as $part) {
                    if (isset($part['inlineData']['data'])) {
                        $mimeType = $part['inlineData']['mimeType'] ?? 'image/png';
                        $imageData = $part['inlineData']['data'];
                        
                        // Save image to assets folder and get URL
                        $imageUrl = $this->saveImageToAssets($imageData, $mimeType);
                        $imageUrls[] = $imageUrl;
                    }
                }
            }
        }

        if (empty($imageUrls)) {
            throw new \Exception('No images generated from API. Please check your API key and model configuration');
        }

        return $imageUrls;
    }

    /**
     * Save base64 image to public/assets/images folder
     */
    private function saveImageToAssets(string $base64Data, string $mimeType): string
    {
        // Decode base64 data
        $imageContent = base64_decode($base64Data);
        
        // Determine file extension from mime type
        $extension = match($mimeType) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            default => 'png'
        };
        
        // Generate random filename with timestamp
        $timestamp = now()->format('YmdHis');
        $randomString = Str::random(8);
        $filename = "img_{$timestamp}_{$randomString}.{$extension}";
        
        // Create assets/images directory if it doesn't exist
        $directory = public_path('assets/images');
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }
        
        // Save file to public/assets/images
        $filePath = $directory . '/' . $filename;
        file_put_contents($filePath, $imageContent);
        
        // Return public URL
        return url('assets/images/' . $filename);
    }

    /**
     * Upscale/Edit an image
     *
     * @OA\Post(
     *     path="/api/v1/images/upscale",
     *     summary="Edit or upscale an image",
     *     description="Edit, enhance, or upscale an image using Google Gemini 2.5 Flash Image. Upload an image file and provide instructions. Requires Bearer token authentication.",
     *     tags={"Image Generation","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"image", "prompt"},
     *                 @OA\Property(property="image", type="string", format="binary", description="Image file to edit/upscale (max 7MB, formats: jpg, png, webp)"),
     *                 @OA\Property(property="prompt", type="string", example="Enhance quality, add vibrant colors, and improve details", description="Instructions for image editing"),
     *                 @OA\Property(property="aspect_ratio", type="string", example="16:9", description="Output aspect ratio", enum={"1:1", "3:2", "2:3", "3:4", "4:3", "4:5", "5:4", "9:16", "16:9", "21:9"}),
     *                 @OA\Property(property="temperature", type="number", format="float", example=1.0, description="Controls creativity (0.0-2.0)"),
     *                 @OA\Property(property="top_p", type="number", format="float", example=0.95, description="Nucleus sampling (0.0-1.0)"),
     *                 @OA\Property(property="max_output_tokens", type="integer", example=8192, description="Maximum tokens in response"),
     *                 @OA\Property(property="seed", type="integer", example=12345, description="Random seed for consistent results"),
     *                 @OA\Property(property="safety_block_threshold", type="string", example="BLOCK_MEDIUM_AND_ABOVE", enum={"BLOCK_NONE", "BLOCK_LOW_AND_ABOVE", "BLOCK_MEDIUM_AND_ABOVE", "BLOCK_ONLY_HIGH"})
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image edited successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="gemini-2.5-flash-image"),
     *             @OA\Property(property="image", type="string", example="http://127.0.0.1:8000/assets/images/img_20251112143530_f9k2h4x7.png", description="Enhanced image URL"),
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
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:7168', // 7MB in KB
            'prompt' => 'required|string|max:2000',
            'aspect_ratio' => 'nullable|string|in:1:1,2:3,3:2,3:4,4:3,4:5,5:4,9:16,16:9,21:9',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'top_p' => 'nullable|numeric|min:0|max:1',
            'max_output_tokens' => 'nullable|integer|min:1|max:32768',
            'seed' => 'nullable|integer',
            'safety_block_threshold' => 'nullable|string|in:BLOCK_NONE,BLOCK_LOW_AND_ABOVE,BLOCK_MEDIUM_AND_ABOVE,BLOCK_ONLY_HIGH',
        ]);

        $user = $request->user();
        $creditsRequired = 5;

        // Check if user has enough credits
        if ($user->credit_points < $creditsRequired) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient credits',
                'required' => $creditsRequired,
                'available' => $user->credit_points
            ], 400);
        }

        try {
            // Get the configured upscale model (fallback to image generation model)
            $model = Setting::getUpscaleModel() ?? Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Process uploaded image file
            $image = $request->file('image');
            $imageData = base64_encode(file_get_contents($image->getRealPath()));
            $mimeType = $image->getMimeType();
            
            // Call Google Gemini API for image editing with all parameters
            $enhancedImage = $this->callGeminiImageEditAPI(
                imageData: $imageData,
                mimeType: $mimeType,
                prompt: $request->input('prompt'),
                aspectRatio: $request->input('aspect_ratio', '1:1'),
                model: $model,
                temperature: $request->input('temperature'),
                topP: $request->input('top_p'),
                maxOutputTokens: $request->input('max_output_tokens'),
                seed: $request->input('seed'),
                safetyThreshold: $request->input('safety_block_threshold')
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
     * Call Google Gemini Image Editing API with full parameter support and save to assets folder
     */
    private function callGeminiImageEditAPI(
        string $imageData,
        string $mimeType,
        string $prompt,
        string $aspectRatio,
        string $model,
        ?float $temperature = null,
        ?float $topP = null,
        ?int $maxOutputTokens = null,
        ?int $seed = null,
        ?string $safetyThreshold = null
    )
    {
        $apiKey = config('services.google_ai.api_key');
        
        if (!$apiKey) {
            throw new \Exception('Google AI API key not configured. Please set GOOGLE_AI_API_KEY in your .env file');
        }

        $client = new Client();
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
        
        // Build generation config
        $generationConfig = [
            'responseModalities' => ['Image'],
            'imageConfig' => [
                'aspectRatio' => $aspectRatio
            ]
        ];
        
        // Add optional generation parameters
        if ($temperature !== null) {
            $generationConfig['temperature'] = $temperature;
        }
        if ($topP !== null) {
            $generationConfig['topP'] = $topP;
        }
        if ($maxOutputTokens !== null) {
            $generationConfig['maxOutputTokens'] = $maxOutputTokens;
        }
        if ($seed !== null) {
            $generationConfig['seed'] = $seed;
        }
        
        // Build safety settings
        $safetySettings = [];
        if ($safetyThreshold) {
            $categories = [
                'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                'HARM_CATEGORY_HATE_SPEECH',
                'HARM_CATEGORY_HARASSMENT',
                'HARM_CATEGORY_DANGEROUS_CONTENT'
            ];
            foreach ($categories as $category) {
                $safetySettings[] = [
                    'category' => $category,
                    'threshold' => $safetyThreshold
                ];
            }
        }
        
        $requestBody = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        [
                            'inlineData' => [
                                'mimeType' => $mimeType,
                                'data' => $imageData
                            ]
                        ]
                    ]
                ]
            ],
            'generationConfig' => $generationConfig
        ];
        
        // Add safety settings if configured
        if (!empty($safetySettings)) {
            $requestBody['safetySettings'] = $safetySettings;
        }
        
        $response = $client->post($url, [
            'json' => $requestBody,
            'headers' => [
                'Content-Type' => 'application/json'
            ]
        ]);

        $result = json_decode($response->getBody(), true);
        
        // Extract image from response and save to file
        if (isset($result['candidates'][0]['content']['parts'])) {
            foreach ($result['candidates'][0]['content']['parts'] as $part) {
                if (isset($part['inlineData']['data'])) {
                    $responseMimeType = $part['inlineData']['mimeType'] ?? 'image/png';
                    $responseImageData = $part['inlineData']['data'];
                    
                    // Save image to assets folder and return URL
                    return $this->saveImageToAssets($responseImageData, $responseMimeType);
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
