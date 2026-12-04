<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user account.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', 'nullable', 'string', 'max:50'],
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json([
            'status' => true,
            'message' => 'User created successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 201);
    }

    /**
     * Authenticate user and issue a Sanctum token with scoped abilities.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'mode' => ['sometimes', 'string', 'in:read,edit,delete,manage'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Credentials tidak valid.'],
            ]);
        }

        $mode = $data['mode'] ?? 'manage';
        $abilities = match ($mode) {
            'read' => ['events:read'],
            'edit' => ['events:read', 'events:update'],
            'delete' => ['events:read', 'events:delete'],
            default => ['events:read', 'events:create', 'events:update', 'events:delete'],
        };

        $token = $user->createToken("event-{$mode}", $abilities)->plainTextToken;

        return response()->json([
            'status' => true,
            'token_type' => 'Bearer',
            'token' => $token,
            'abilities' => $abilities,
        ], 200);
    }

    /**
     * Return the authenticated user's profile.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'status' => true,
            'message' => "User {$user->name}",
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 200);
    }

    /**
     * Revoke the authenticated user's current access token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'Logout',
        ], 200);
    }
}
