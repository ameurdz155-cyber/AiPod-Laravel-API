<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    /**
     * Get user's credit balance
     *
     * @OA\Get(
     *     path="/api/v1/credits/balance",
     *     summary="Get authenticated user's credit balance",
     *     description="Returns the credit balance for the authenticated user. Requires Bearer token authentication.",
     *     tags={"Credits","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="User credit balance",
     *         @OA\JsonContent(
     *             @OA\Property(property="credit_points", type="number", format="float"),
     *             @OA\Property(property="formatted", type="string")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function balance(Request $request)
    {
        return response()->json([
            'credit_points' => $request->user()->credit_points,
            'formatted' => number_format($request->user()->credit_points, 2) . ' points'
        ]);
    }

    /**
     * Add credits to user (Admin only)
     *
     * @OA\Post(
     *     path="/api/v1/credits/add",
     *     summary="Add credits to a user (admin only)",
     *     description="Add credits to any user account. Requires Bearer token authentication and admin role.",
     *     tags={"Credits","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_id","amount"},
     *             @OA\Property(property="user_id", type="integer", example=2),
     *             @OA\Property(property="amount", type="number", format="float", example=50)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Credits added successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="user", ref="#/components/schemas/User")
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
    public function add(Request $request)
    {
        // Check if user is admin
        if (!$request->user()->isAdmin()) {
            return response()->json([
                'message' => 'Unauthorized. Admin access required.'
            ], 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'amount' => 'required|numeric|min:0.01',
        ]);

        $user = \App\Models\User::findOrFail($request->user_id);
        $user->addCredits($request->amount);

        return response()->json([
            'message' => 'Credits added successfully',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Deduct credits from user
     *
     * @OA\Post(
     *     path="/api/v1/credits/deduct",
     *     summary="Deduct credits from authenticated user",
     *     description="Deduct credits from the current user's balance. Requires Bearer token authentication.",
     *     tags={"Credits","v1"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"amount"},
     *             @OA\Property(property="amount", type="number", format="float", example=10)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Credits deducted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="remaining_balance", type="number", format="float")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Insufficient credits",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthenticated - Bearer token required",
     *         @OA\JsonContent(ref="#/components/schemas/Error")
     *     )
     * )
     */
    public function deduct(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);

        $user = $request->user();

        if (!$user->deductCredits($request->amount)) {
            return response()->json([
                'message' => 'Insufficient credits',
                'current_balance' => $user->credit_points
            ], 400);
        }

        return response()->json([
            'message' => 'Credits deducted successfully',
            'remaining_balance' => $user->fresh()->credit_points
        ]);
    }
}
