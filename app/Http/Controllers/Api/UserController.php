<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;

class UserController extends Controller
{
    /**
     * Display a listing of users
     *
     * @OA\Get(
     *     path="/api/v1/users",
     *     summary="Get all users (admin)",
     *     description="Returns a list of all users. Requires Bearer token authentication and admin role.",
     *     tags={"Users","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="A list of users",
     *         @OA\JsonContent(
     *             @OA\Property(property="users", type="array", @OA\Items(ref="#/components/schemas/User"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     ),
     *     @OA\Response(response=403, description="Unauthorized - Admin access required", @OA\JsonContent(ref="#/components/schemas/Error"))
     * )
     */
    public function index()
    {
        $users = User::all();
        
        return response()->json([
            'users' => $users
        ]);
    }
}
