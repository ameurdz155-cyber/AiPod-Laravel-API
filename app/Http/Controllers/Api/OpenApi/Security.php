<?php

namespace App\Http\Controllers\Api\OpenApi;

/**
 * @OA\Info(
 *     title="AiPod API",
 *     version="v1",
 *     description="API documentation for AiPod Laravel API",
 * )
 *
 * @OA\Server(
 *     url="/",
 *     description="Default server"
 * )
 *
 * @OA\SecurityScheme(
 *   securityScheme="sanctum",
 *   type="http",
 *   scheme="bearer",
 *   bearerFormat="Bearer"
 * )
 *
 * @OA\Tag(
 *     name="AI Image Generation",
 *     description="AI-powered image generation, editing, and upscaling endpoints using Google Gemini and Imagen models"
 * )
 *
 * @OA\Tag(
 *     name="Authentication",
 *     description="User authentication and registration endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Credits",
 *     description="Credit management and balance endpoints"
 * )
 *
 * @OA\Tag(
 *     name="Users",
 *     description="User management endpoints"
 * )
 */
class Security
{
    // This file only contains OpenAPI annotations for security schemes.
}
