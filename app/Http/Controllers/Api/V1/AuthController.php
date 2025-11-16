<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * @group Authentication
 * 
 * APIs for user authentication and authorization
 */
class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Register a new user
     * 
     * Creates a new user account with the provided credentials.
     * 
     * @bodyParam name string required The user's full name. Example: John Doe
     * @bodyParam email string required The user's email address. Must be unique. Example: john@example.com
     * @bodyParam password string required The user's password. Must be at least 8 characters. Example: password123
     * @bodyParam password_confirmation string required Password confirmation. Must match password. Example: password123
     * @bodyParam role string optional The user's role (admin, vendor, customer). Defaults to customer. Example: customer
     * 
     * @response 201 {
     *   "message": "User registered successfully",
     *   "data": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "role": "customer",
     *     "created_at": "2025-01-01T12:00:00Z"
     *   }
     * }
     * @response 422 {
     *   "error": "Validation failed",
     *   "messages": {
     *     "email": ["The email has already been taken."]
     *   }
     * }
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'sometimes|in:admin,vendor,customer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $result = $this->authService->register($validator->validated());

        return response()->json([
            'message' => 'User registered successfully',
            'data' => $result
        ], 201);
    }

    /**
     * User login
     * 
     * Authenticates a user with email and password credentials.
     * Returns JWT access token and refresh token.
     * 
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password. Example: password123
     * 
     * @response 200 {
     *   "message": "Login successful",
     *   "data": {
     *     "user": {
     *       "id": 1,
     *       "name": "John Doe",
     *       "email": "john@example.com",
     *       "role": "customer"
     *     },
     *     "access_token": "eyJhbGc...",
     *     "refresh_token": "eyJhbGc...",
     *     "expires_in": 3600
     *   }
     * }
     * @response 401 {
     *   "error": "Unauthorized",
     *   "message": "Invalid credentials"
     * }
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $result = $this->authService->login(
            $request->input('email'),
            $request->input('password')
        );

        if (!$result) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid credentials'
            ], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'data' => $result
        ]);
    }

    /**
     * Refresh access token
     * 
     * Generates a new access token using a valid refresh token.
     * 
     * @bodyParam refresh_token string required The refresh token received during login. Example: eyJhbGc...
     * 
     * @response 200 {
     *   "message": "Token refreshed successfully",
     *   "data": {
     *     "access_token": "eyJhbGc...",
     *     "expires_in": 3600
     *   }
     * }
     * @response 401 {
     *   "error": "Unauthorized",
     *   "message": "Invalid or expired refresh token"
     * }
     */
    public function refresh(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'refresh_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $validator->errors()
            ], 422);
        }

        $result = $this->authService->refreshToken($request->input('refresh_token'));

        if (!$result) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Invalid or expired refresh token'
            ], 401);
        }

        return response()->json([
            'message' => 'Token refreshed successfully',
            'data' => $result
        ]);
    }

    /**
     * User logout
     * 
     * Logs out the authenticated user and invalidates their refresh token.
     * 
     * @authenticated
     * @bodyParam refresh_token string required The refresh token to invalidate. Example: eyJhbGc...
     * 
     * @response 200 {
     *   "message": "Logout successful"
     * }
     */
    public function logout(Request $request): JsonResponse
    {
        $user = auth()->user();
        $refreshToken = $request->input('refresh_token');

        $this->authService->logout($user->id, $refreshToken);

        return response()->json([
            'message' => 'Logout successful'
        ]);
    }

    /**
     * Get authenticated user details
     * 
     * Retrieves the profile information of the currently authenticated user.
     * 
     * @authenticated
     * 
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "role": "customer",
     *     "created_at": "2025-01-01T12:00:00Z"
     *   }
     * }
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => auth()->user()
        ]);
    }
}
