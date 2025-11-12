<?php

namespace App\Http\Controllers\Api\OpenApi;

/**
 * @OA\Schema(
 *   schema="User",
 *   type="object",
 *   title="User",
 *   description="A user of the application",
 *   @OA\Property(property="id", type="integer", example=1),
 *   @OA\Property(property="name", type="string", example="John Doe"),
 *   @OA\Property(property="email", type="string", format="email", example="john@example.com"),
 *   @OA\Property(property="role", type="string", example="user"),
 *   @OA\Property(property="credit_points", type="number", format="float", example=100.0)
 * )
 *
 * @OA\Schema(
 *   schema="Error",
 *   type="object",
 *   title="Error",
 *   description="Error response",
 *   @OA\Property(property="message", type="string", example="Unauthorized"),
 *   @OA\Property(property="errors", type="object")
 * )
 */
class Schemas
{
    // Only contains OpenAPI schema annotations
}
