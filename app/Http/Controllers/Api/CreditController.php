<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CreditController extends Controller
{
    /**
     * Get user's credit balance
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
