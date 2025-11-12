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
 */
class Security
{
    // This file only contains OpenAPI annotations for security schemes.
}
