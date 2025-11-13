<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\ImageGenerationLog;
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
     *     tags={"AI Image Generation"},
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
            'reference_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:7168', // 7MB in KB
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

        $startTime = microtime(true);
        try {
            // Get the configured image generation model
            $model = Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Collect input parameters for logging
            $inputParams = [
                'aspect_ratio' => $request->input('aspect_ratio', '1:1'),
                'num_images' => $numImages,
                'temperature' => $request->input('temperature'),
                'top_p' => $request->input('top_p'),
                'max_output_tokens' => $request->input('max_output_tokens'),
                'seed' => $request->input('seed'),
                'safety_block_threshold' => $request->input('safety_block_threshold'),
                'has_reference_images' => $request->hasFile('reference_images'),
            ];
            
            // Process reference images if provided
            $referenceImages = [];
            if ($request->hasFile('reference_images')) {
                $uploadedFiles = $request->file('reference_images');
                
                // Ensure it's an array
                if (!is_array($uploadedFiles)) {
                    $uploadedFiles = [$uploadedFiles];
                }
                
                // Check max 3 images
                if (count($uploadedFiles) > 3) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Maximum 3 reference images allowed'
                    ], 400);
                }
                
                $inputParams['reference_images_count'] = count($uploadedFiles);
                
                foreach ($uploadedFiles as $image) {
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

            $responseTime = round((microtime(true) - $startTime) * 1000); // in milliseconds

            // Log the successful generation
            ImageGenerationLog::create([
                'user_id' => $user->id,
                'endpoint' => 'generate',
                'model' => $model,
                'prompt' => $request->input('prompt'),
                'input_parameters' => $inputParams,
                'output_images' => $images,
                'credits_used' => $totalCredits,
                'status' => 'success',
                'response_time' => $responseTime,
            ]);

            return response()->json([
                'success' => true,
                'model' => $model,
                'images' => $images,
                'credits_used' => $totalCredits,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            $responseTime = round((microtime(true) - $startTime) * 1000);

            // Log the failed generation
            ImageGenerationLog::create([
                'user_id' => $user->id,
                'endpoint' => 'generate',
                'model' => $model ?? 'gemini-2.5-flash-image',
                'prompt' => $request->input('prompt'),
                'input_parameters' => $inputParams ?? [],
                'output_images' => [],
                'credits_used' => 0,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'response_time' => $responseTime,
            ]);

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
     *     summary="Upscale an image using Imagen",
     *     description="Upscale an image to higher resolution using Google Imagen. Supports 2x, 3x, or 4x upscaling. Requires Bearer token authentication.",
     *     tags={"AI Image Generation"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"image", "upscale_factor"},
     *                 @OA\Property(property="image", type="string", format="binary", description="Image file to upscale (max 7MB, formats: jpg, png, webp)"),
     *                 @OA\Property(property="upscale_factor", type="string", example="x2", description="Upscaling factor", enum={"x2", "x3", "x4"}),
     *                 @OA\Property(property="add_watermark", type="boolean", example=false, description="Add watermark to output (default: true)"),
     *                 @OA\Property(property="output_mime_type", type="string", example="image/png", description="Output format", enum={"image/png", "image/jpeg"}),
     *                 @OA\Property(property="compression_quality", type="integer", example=85, description="JPEG compression quality (0-100, default: 75)")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image upscaled successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="imagen-4.0-upscale-preview"),
     *             @OA\Property(property="image", type="string", example="http://127.0.0.1:8000/assets/images/img_20251112143530_f9k2h4x7.png", description="Upscaled image URL"),
     *             @OA\Property(property="upscale_factor", type="string", example="x2"),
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
            'upscale_factor' => 'required|string|in:x2,x3,x4',
            'add_watermark' => 'nullable|in:true,false,1,0',
            'output_mime_type' => 'nullable|string|in:image/png,image/jpeg',
            'compression_quality' => 'nullable|integer|min:0|max:100',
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
            // Get the upscale model from settings
            $model = Setting::getUpscaleModel() ?? 'imagen-4.0-upscale-preview';
            
            // Process uploaded image file
            $image = $request->file('image');
            $imageData = base64_encode(file_get_contents($image->getRealPath()));
            
            // Convert string boolean to actual boolean
            $addWatermark = filter_var($request->input('add_watermark', true), FILTER_VALIDATE_BOOLEAN);
            
            // Call Imagen Upscale API
            $upscaledImage = $this->callImagenUpscaleAPI(
                imageData: $imageData,
                upscaleFactor: $request->input('upscale_factor'),
                model: $model,
                addWatermark: $addWatermark,
                outputMimeType: $request->input('output_mime_type', 'image/png'),
                compressionQuality: $request->input('compression_quality', 75)
            );

            // Deduct credits only after successful upscaling
            $user->deductCredits($creditsRequired);

            return response()->json([
                'success' => true,
                'model' => $model,
                'image' => $upscaledImage,
                'upscale_factor' => $request->input('upscale_factor'),
                'credits_used' => $creditsRequired,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upscale image',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Edit an image with Gemini
     *
     * @OA\Post(
     *     path="/api/v1/images/edit",
     *     summary="Edit an image using Gemini AI",
     *     description="Edit, enhance, or transform an image using Google Gemini 2.5 Flash Image with AI instructions. Requires Bearer token authentication.",
     *     tags={"AI Image Generation"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"image", "prompt"},
     *                 @OA\Property(property="image", type="string", format="binary", description="Image file to edit (max 7MB, formats: jpg, png, webp)"),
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
     *             @OA\Property(property="image", type="string", example="http://127.0.0.1:8000/assets/images/img_20251112143530_f9k2h4x7.png", description="Edited image URL"),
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
    public function edit(Request $request)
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
            // Use Gemini for image editing
            $model = Setting::getImageModel() ?? 'gemini-2.5-flash-image';
            
            // Process uploaded image file
            $image = $request->file('image');
            $imageData = base64_encode(file_get_contents($image->getRealPath()));
            $mimeType = $image->getMimeType();
            
            // Call Google Gemini API for image editing with all parameters
            $editedImage = $this->callGeminiImageEditAPI(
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

            // Deduct credits only after successful editing
            $user->deductCredits($creditsRequired);

            return response()->json([
                'success' => true,
                'model' => $model,
                'image' => $editedImage,
                'credits_used' => $creditsRequired,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to edit image',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Edit image with mask using Imagen
     *
     * @OA\Post(
     *     path="/api/v1/images/edit-mask",
     *     summary="Edit image content using a mask with Imagen",
     *     description="Edit specific areas of an image using a mask. The mask defines which parts of the image to modify according to the prompt. White areas in the mask indicate regions to edit, black areas remain unchanged. Requires Bearer token authentication.",
     *     tags={"AI Image Generation"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"base_image", "mask_image", "prompt"},
     *                 @OA\Property(property="base_image", type="string", format="binary", description="Original image to edit (max 7MB, formats: jpg, png, webp)"),
     *                 @OA\Property(property="mask_image", type="string", format="binary", description="Mask image defining edit area - white=edit, black=keep (max 7MB, formats: jpg, png, webp)"),
     *                 @OA\Property(property="prompt", type="string", example="Replace with a beautiful sunset sky", description="Description of what to place in the masked area"),
     *                 @OA\Property(property="seed", type="integer", example=1, description="Random seed for consistent results (optional)"),
     *                 @OA\Property(property="guidance_scale", type="integer", example=21, description="Prompt strength: 0-9 (low), 10-20 (medium), 21+ (high). Default: 21"),
     *                 @OA\Property(property="number_of_images", type="integer", example=1, description="Number of variations to generate (1-8, default: 1)")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Image edited successfully with mask",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="model", type="string", example="imagegeneration@002"),
     *             @OA\Property(property="images", type="array", @OA\Items(type="string", example="http://127.0.0.1:8000/assets/images/img_20251113143530_f9k2h4x7.png"), description="Array of edited image URLs"),
     *             @OA\Property(property="credits_used", type="number", format="float", example=8),
     *             @OA\Property(property="remaining_credits", type="number", format="float", example=92)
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
    public function editWithMask(Request $request)
    {
        $request->validate([
            'base_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:7168',
            'mask_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:7168',
            'prompt' => 'required|string|max:2000',
            'seed' => 'nullable|integer',
            'guidance_scale' => 'nullable|integer|min:0|max:100',
            'number_of_images' => 'nullable|integer|min:1|max:8',
        ]);

        $user = $request->user();
        $numberOfImages = $request->input('number_of_images', 1);
        $creditsRequired = 8 * $numberOfImages; // 8 credits per masked edit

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
            // Process uploaded images
            $baseImage = $request->file('base_image');
            $maskImage = $request->file('mask_image');
            
            $baseImageData = base64_encode(file_get_contents($baseImage->getRealPath()));
            $maskImageData = base64_encode(file_get_contents($maskImage->getRealPath()));
            
            // Call Imagen Mask Edit API
            $editedImages = $this->callImagenMaskEditAPI(
                baseImageData: $baseImageData,
                maskImageData: $maskImageData,
                prompt: $request->input('prompt'),
                seed: $request->input('seed'),
                guidanceScale: $request->input('guidance_scale', 21),
                numberOfImages: $numberOfImages
            );

            // Deduct credits only after successful editing
            $user->deductCredits($creditsRequired);

            return response()->json([
                'success' => true,
                'model' => 'imagegeneration@002',
                'images' => $editedImages,
                'credits_used' => $creditsRequired,
                'remaining_credits' => $user->fresh()->credit_points
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to edit image with mask',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Call Google Imagen Upscale API
     */
    private function callImagenUpscaleAPI(
        string $imageData,
        string $upscaleFactor,
        string $model,
        bool $addWatermark = true,
        string $outputMimeType = 'image/png',
        int $compressionQuality = 75
    )
    {
        $projectId = config('services.google_cloud.project_id');
        $region = config('services.google_cloud.region', 'us-central1');
        
        if (!$projectId) {
            throw new \Exception('Google Cloud project ID not configured. Please set GOOGLE_CLOUD_PROJECT_ID in your .env file');
        }

        // Get access token (you'll need to implement OAuth2 for Vertex AI)
        $accessToken = $this->getVertexAIAccessToken();
        
        $client = new Client();
        // Use imagegeneration endpoint for Imagen upscaling (not the model name from settings)
        // The model parameter is ignored for upscaling - it uses the imagegeneration endpoint
        $url = "https://{$region}-aiplatform.googleapis.com/v1/projects/{$projectId}/locations/{$region}/publishers/google/models/imagegeneration@006:predict";
        
        $requestBody = [
            'instances' => [
                [
                    'image' => [
                        'bytesBase64Encoded' => $imageData
                    ]
                ]
            ],
            'parameters' => [
                'sampleCount' => 1,
                'mode' => 'upscale',
                'upscaleConfig' => [
                    'upscaleFactor' => $upscaleFactor
                ]
            ]
        ];
        
        // Add watermark only if requested
        if ($addWatermark) {
            $requestBody['parameters']['addWatermark'] = true;
        }
        
        // Add optional output options
        if ($outputMimeType === 'image/jpeg') {
            $requestBody['parameters']['outputOptions'] = [
                'mimeType' => $outputMimeType,
                'compressionQuality' => $compressionQuality
            ];
        } elseif ($outputMimeType === 'image/png') {
            $requestBody['parameters']['outputOptions'] = [
                'mimeType' => $outputMimeType
            ];
        }
        
        try {
            $response = $client->post($url, [
                'json' => $requestBody,
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json'
                ],
                'expect' => false, // Disable Expect: 100-continue header completely
                'http_errors' => true,
                'timeout' => 120 // Increase timeout for large image processing
            ]);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            \Log::error('Imagen API Error: ' . $e->getMessage());
            \Log::error('Response: ' . $e->getResponse()->getBody()->getContents());
            throw new \Exception('Imagen API request failed: ' . $e->getMessage());
        }

        $result = json_decode($response->getBody(), true);
        
        // Extract upscaled image from response
        if (isset($result['predictions'][0]['bytesBase64Encoded'])) {
            $upscaledImageData = $result['predictions'][0]['bytesBase64Encoded'];
            $responseMimeType = $result['predictions'][0]['mimeType'] ?? $outputMimeType;
            
            // Save image to assets folder and return URL
            return $this->saveImageToAssets($upscaledImageData, $responseMimeType);
        }

        throw new \Exception('No image returned from Imagen API. Please check your configuration');
    }

    /**
     * Get Vertex AI access token using service account key file
     */
    private function getVertexAIAccessToken(): string
    {
        $keyPath = base_path('vertex_key.json');
        
        if (!file_exists($keyPath)) {
            throw new \Exception('Service account key file not found: vertex_key.json. Please place your Google Cloud service account key file in the project root.');
        }
        
        try {
            // Read the service account key file
            $keyData = json_decode(file_get_contents($keyPath), true);
            
            if (!isset($keyData['private_key']) || !isset($keyData['client_email'])) {
                throw new \Exception('Invalid service account key file format');
            }
            
            // Create JWT for OAuth2
            $now = time();
            $expiry = $now + 3600; // 1 hour
            
            $header = [
                'alg' => 'RS256',
                'typ' => 'JWT'
            ];
            
            $claimSet = [
                'iss' => $keyData['client_email'],
                'scope' => 'https://www.googleapis.com/auth/cloud-platform',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $expiry,
                'iat' => $now
            ];
            
            // Encode header and claim set
            $base64UrlHeader = $this->base64UrlEncode(json_encode($header));
            $base64UrlClaimSet = $this->base64UrlEncode(json_encode($claimSet));
            
            // Create signature
            $signatureInput = $base64UrlHeader . '.' . $base64UrlClaimSet;
            $privateKey = openssl_pkey_get_private($keyData['private_key']);
            
            if (!$privateKey) {
                throw new \Exception('Failed to parse private key from service account file');
            }
            
            openssl_sign($signatureInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            openssl_free_key($privateKey);
            
            $base64UrlSignature = $this->base64UrlEncode($signature);
            $jwt = $signatureInput . '.' . $base64UrlSignature;
            
            // Exchange JWT for access token
            $client = new Client();
            $response = $client->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt
                ]
            ]);
            
            $result = json_decode($response->getBody(), true);
            
            if (!isset($result['access_token'])) {
                throw new \Exception('Failed to obtain access token from Google OAuth2');
            }
            
            return $result['access_token'];
            
        } catch (\Exception $e) {
            throw new \Exception('Failed to get Vertex AI access token: ' . $e->getMessage());
        }
    }
    
    /**
     * Base64 URL encode (JWT compatible)
     */
    private function base64UrlEncode($data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Call Imagen Mask-Based Edit API
     */
    private function callImagenMaskEditAPI(
        string $baseImageData,
        string $maskImageData,
        string $prompt,
        ?int $seed = null,
        int $guidanceScale = 21,
        int $numberOfImages = 1
    ): array
    {
        $projectId = config('services.google_cloud.project_id');
        $region = config('services.google_cloud.region', 'us-central1');
        
        if (!$projectId) {
            throw new \Exception('Google Cloud project ID not configured. Please set GOOGLE_CLOUD_PROJECT_ID in your .env file');
        }

        // Get access token
        $accessToken = $this->getVertexAIAccessToken();
        
        $client = new Client();
        // Use imagegeneration@002 for mask-based editing
        $url = "https://{$region}-aiplatform.googleapis.com/v1/projects/{$projectId}/locations/{$region}/publishers/google/models/imagegeneration@002:predict";
        
        $requestBody = [
            'instances' => [
                [
                    'prompt' => $prompt,
                    'image' => [
                        'bytesBase64Encoded' => $baseImageData
                    ],
                    'mask' => [
                        'image' => [
                            'bytesBase64Encoded' => $maskImageData
                        ]
                    ]
                ]
            ],
            'parameters' => [
                'sampleCount' => $numberOfImages
            ]
        ];
        
        // Add optional parameters
        if ($seed !== null) {
            $requestBody['parameters']['seed'] = $seed;
        }
        
        if ($guidanceScale !== null) {
            $requestBody['parameters']['guidanceScale'] = $guidanceScale;
        }
        
        try {
            $response = $client->post($url, [
                'json' => $requestBody,
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json'
                ],
                'expect' => false,
                'http_errors' => true,
                'timeout' => 120
            ]);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            \Log::error('Imagen Mask Edit API Error: ' . $e->getMessage());
            \Log::error('Response: ' . $e->getResponse()->getBody()->getContents());
            throw new \Exception('Imagen Mask Edit API request failed: ' . $e->getMessage());
        }

        $result = json_decode($response->getBody(), true);
        
        // Extract edited images from response
        $imageUrls = [];
        if (isset($result['predictions'])) {
            foreach ($result['predictions'] as $prediction) {
                if (isset($prediction['bytesBase64Encoded'])) {
                    $imageData = $prediction['bytesBase64Encoded'];
                    $mimeType = $prediction['mimeType'] ?? 'image/png';
                    
                    // Save image to assets folder and get URL
                    $imageUrl = $this->saveImageToAssets($imageData, $mimeType);
                    $imageUrls[] = $imageUrl;
                }
            }
        }

        if (empty($imageUrls)) {
            throw new \Exception('No images returned from Imagen Mask Edit API. Please check your configuration');
        }

        return $imageUrls;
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
     *     tags={"AI Image Generation"},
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

    /**
     * Get user's image generation logs
     *
     * @OA\Get(
     *     path="/api/v1/images/logs",
     *     summary="Get image generation logs",
     *     description="Get the authenticated user's image generation history with pagination. Requires Bearer token authentication.",
     *     tags={"AI Image Generation"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page (max 100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=15)
     *     ),
     *     @OA\Parameter(
     *         name="endpoint",
     *         in="query",
     *         description="Filter by endpoint type",
     *         required=false,
     *         @OA\Schema(type="string", enum={"generate", "edit", "edit-mask", "upscale"})
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter by status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"success", "failed"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Logs retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="endpoint", type="string", example="generate"),
     *                 @OA\Property(property="model", type="string", example="gemini-2.5-flash-image"),
     *                 @OA\Property(property="prompt", type="string", example="A beautiful sunset"),
     *                 @OA\Property(property="status", type="string", example="success"),
     *                 @OA\Property(property="credits_used", type="integer", example=10),
     *                 @OA\Property(property="created_at", type="string", example="2025-11-13T01:30:00.000000Z")
     *             )),
     *             @OA\Property(property="pagination", type="object",
     *                 @OA\Property(property="total", type="integer", example=100),
     *                 @OA\Property(property="per_page", type="integer", example=15),
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="last_page", type="integer", example=7)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function logs(Request $request)
    {
        $perPage = min($request->input('per_page', 15), 100);
        
        $query = ImageGenerationLog::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc');
        
        // Apply filters
        if ($request->has('endpoint')) {
            $query->where('endpoint', $request->input('endpoint'));
        }
        
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        
        $logs = $query->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $logs->items(),
            'pagination' => [
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
            ]
        ]);
    }

    /**
     * Get specific log details
     *
     * @OA\Get(
     *     path="/api/v1/images/logs/{id}",
     *     summary="Get image generation log details",
     *     description="Get detailed information about a specific image generation log. Requires Bearer token authentication.",
     *     tags={"AI Image Generation"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Log ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Log details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="endpoint", type="string", example="generate"),
     *                 @OA\Property(property="model", type="string", example="gemini-2.5-flash-image"),
     *                 @OA\Property(property="prompt", type="string", example="A beautiful sunset over mountains"),
     *                 @OA\Property(property="input_parameters", type="object"),
     *                 @OA\Property(property="output_images", type="array", @OA\Items(type="string")),
     *                 @OA\Property(property="credits_used", type="integer", example=10),
     *                 @OA\Property(property="status", type="string", example="success"),
     *                 @OA\Property(property="error_message", type="string", nullable=true),
     *                 @OA\Property(property="response_time", type="integer", example=15000),
     *                 @OA\Property(property="created_at", type="string", example="2025-11-13T01:30:00.000000Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Log not found",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function logDetail(Request $request, $id)
    {
        $log = ImageGenerationLog::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();
        
        if (!$log) {
            return response()->json([
                'success' => false,
                'message' => 'Log not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $log
        ]);
    }
}
