<?php

namespace App\Services;

use App\Models\RefreshToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class AuthService
{
    private string $secretKey;
    private string $refreshSecretKey;
    private int $accessTokenExpiry = 3600; // 1 hour
    private int $refreshTokenExpiry = 604800; // 7 days

    public function __construct()
    {
        $this->secretKey = config('app.jwt_secret', env('JWT_SECRET', 'your-secret-key'));
        $this->refreshSecretKey = config('app.jwt_refresh_secret', env('JWT_REFRESH_SECRET', 'your-refresh-secret-key'));
    }

    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] ?? 'customer',
        ]);

        return $this->generateTokens($user);
    }

    public function login(string $email, string $password): ?array
    {
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }

        return $this->generateTokens($user);
    }

    public function refreshToken(string $refreshToken): ?array
    {
        try {
            $decoded = JWT::decode($refreshToken, new Key($this->refreshSecretKey, 'HS256'));

            $tokenRecord = RefreshToken::where('token', $refreshToken)
                ->where('user_id', $decoded->sub)
                ->first();

            if (!$tokenRecord || !$tokenRecord->isValid()) {
                return null;
            }

            $user = User::find($decoded->sub);
            if (!$user) {
                return null;
            }

            // Revoke old refresh token
            $tokenRecord->revoke();

            // Generate new tokens
            return $this->generateTokens($user);
        } catch (\Exception $e) {
            return null;
        }
    }

    public function logout(int $userId, ?string $refreshToken = null): bool
    {
        if ($refreshToken) {
            RefreshToken::where('user_id', $userId)
                ->where('token', $refreshToken)
                ->update(['revoked' => true]);
        } else {
            // Revoke all refresh tokens
            RefreshToken::where('user_id', $userId)
                ->update(['revoked' => true]);
        }

        return true;
    }

    public function validateAccessToken(string $token): ?User
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, 'HS256'));
            return User::find($decoded->sub);
        } catch (\Exception $e) {
            return null;
        }
    }

    private function generateTokens(User $user): array
    {
        $accessToken = $this->generateAccessToken($user);
        $refreshToken = $this->generateRefreshToken($user);

        // Store refresh token in database
        RefreshToken::create([
            'user_id' => $user->id,
            'token' => $refreshToken,
            'expires_at' => Carbon::now()->addSeconds($this->refreshTokenExpiry),
        ]);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => $this->accessTokenExpiry,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ];
    }

    private function generateAccessToken(User $user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + $this->accessTokenExpiry;

        $payload = [
            'iss' => config('app.url'),
            'sub' => $user->id,
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'role' => $user->role,
            'email' => $user->email,
        ];

        return JWT::encode($payload, $this->secretKey, 'HS256');
    }

    private function generateRefreshToken(User $user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + $this->refreshTokenExpiry;

        $payload = [
            'iss' => config('app.url'),
            'sub' => $user->id,
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'type' => 'refresh',
        ];

        return JWT::encode($payload, $this->refreshSecretKey, 'HS256');
    }
}
