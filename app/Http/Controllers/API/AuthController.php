<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Handle user login request
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string',
        ]);

        // Find the user by email
        $user = User::where('email', $request->email)->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Generate device name if not provided
        $deviceName = $request->device_name ?? 'POS Terminal-' . time();

        // Create a token with appropriate abilities
        $tokenAbilities = [];
        
        // Add abilities based on user role
        if ($user->isMasterAdmin() || $user->isAdmin()) {
            $tokenAbilities[] = 'admin';
        }
        
        if ($user->canAccessPOS()) {
            $tokenAbilities[] = 'pos';
        }
        
        if ($user->canManageProducts()) {
            $tokenAbilities[] = 'products:manage';
        }

        // Create the token
        $token = $user->createToken($deviceName, $tokenAbilities);

        return response()->json([
            'success' => true,
            'token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'abilities' => $tokenAbilities,
            ]
        ]);
    }

    /**
     * Handle user logout request
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        // Revoke the token that was used to authenticate the current request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Handle ID/password-based login for POS users (cashiers)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function pinLogin(Request $request)
    {
        $request->validate([
            'id' => 'required|string',
            'password' => 'required|string',
            'company_id' => 'required|exists:companies,id',
        ]);

        // Find user by ID only (PINs can be duplicated across companies)
        $user = User::where('id', $request->id)->first();

        if (!$user || $request->password !== $user->pin) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid ID or PIN.'
            ], 401);
        }

        // Verify the user belongs to the specified company
        if ($user->company_id != $request->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'User does not belong to this company.'
            ], 403);
        }

        // Check if company license is valid
        $company = $user->company;
        if ($company && $company->license_expiry < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Company license has expired.'
            ], 403);
        }

        // Create token with appropriate abilities based on role
        $tokenAbilities = ['*']; // Full access for now, can be restricted later
        $deviceName = $request->device_name ?? 'POS Device';

        $token = $user->createToken($deviceName, $tokenAbilities);

        return response()->json([
            'success' => true,
            'token' => $token->plainTextToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'selected_brand_id' => $user->selected_brand_id,
                'selected_brand_name' => $user->selectedBrand?->name,
                'abilities' => $tokenAbilities,
            ]
        ]);
    }

    /**
     * Get current user information
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function user(Request $request)
    {
        $user = $request->user();
        
        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'company_id' => $user->company_id,
                'branch_id' => $user->branch_id,
                'selected_brand_id' => $user->selected_brand_id,
                'selected_brand_name' => $user->selectedBrand?->name,
                'company' => $user->company,
                'branch' => $user->branch,
                'abilities' => $user->currentAccessToken()->abilities,
            ]
        ]);
    }

    /**
     * Check if token is valid
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function check(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Token is valid',
            'token_abilities' => $request->user()->currentAccessToken()->abilities
        ]);
    }

    public function requestPasswordResetCode(Request $request)
    {
        if (!Schema::hasTable('password_reset_codes')) {
            return response()->json([
                'success' => false,
                'message' => 'Password reset is not ready yet. Please run the latest database migrations.',
            ], 503);
        }

        $validated = $request->validate([
            'identifier' => 'required|string|max:255',
            'delivery_method' => 'required|in:email,whatsapp',
            'company_id' => 'nullable|exists:companies,id',
        ]);

        $user = $this->findUserForPasswordReset($validated['identifier'], $validated['company_id'] ?? null);

        if (!$user) {
            return $this->genericResetCodeResponse($validated['delivery_method']);
        }

        if ($validated['delivery_method'] === 'email' && empty($user->email)) {
            return response()->json([
                'success' => false,
                'message' => 'This account does not have an email address configured.',
            ], 422);
        }

        if ($validated['delivery_method'] === 'whatsapp' && empty($user->phone)) {
            return response()->json([
                'success' => false,
                'message' => 'This account does not have a WhatsApp phone number configured.',
            ], 422);
        }

        $plainCode = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);
        $destination = $validated['delivery_method'] === 'email' ? $user->email : $user->phone;

        DB::table('password_reset_codes')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        DB::table('password_reset_codes')->insert([
            'user_id' => $user->id,
            'delivery_method' => $validated['delivery_method'],
            'destination' => $destination,
            'code_hash' => Hash::make($plainCode),
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($validated['delivery_method'] === 'email') {
            $this->sendResetCodeByEmail($user->email, $user->name, $plainCode, $expiresAt);
        } else {
            $this->sendResetCodeByWhatsApp($user->phone, $plainCode, $expiresAt);
        }

        return response()->json([
            'success' => true,
            'message' => 'If the account exists and supports the selected delivery method, a reset code has been sent.',
            'delivery_method' => $validated['delivery_method'],
            'masked_destination' => $this->maskDestination($destination, $validated['delivery_method']),
            'expires_in_minutes' => 10,
        ]);
    }

    public function resetPasswordWithCode(Request $request)
    {
        if (!Schema::hasTable('password_reset_codes')) {
            return response()->json([
                'success' => false,
                'message' => 'Password reset is not ready yet. Please run the latest database migrations.',
            ], 503);
        }

        $validated = $request->validate([
            'identifier' => 'required|string|max:255',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:6|confirmed',
            'company_id' => 'nullable|exists:companies,id',
        ]);

        $user = $this->findUserForPasswordReset($validated['identifier'], $validated['company_id'] ?? null);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired reset code.',
            ], 422);
        }

        $resetEntry = DB::table('password_reset_codes')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if (!$resetEntry || !Hash::check($validated['code'], $resetEntry->code_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired reset code.',
            ], 422);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_codes')
            ->where('id', $resetEntry->id)
            ->update([
                'used_at' => now(),
                'updated_at' => now(),
            ]);

        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password reset successful. You can now sign in with your new password.',
        ]);
    }

    private function findUserForPasswordReset(string $identifier, ?int $companyId = null): ?User
    {
        $query = User::query();
        $hasPhoneColumn = Schema::hasColumn('users', 'phone');

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        return $query
            ->where(function ($innerQuery) use ($identifier, $hasPhoneColumn) {
                $innerQuery->where('email', $identifier);

                if ($hasPhoneColumn) {
                    $innerQuery->orWhere('phone', $identifier);
                }
            })
            ->first();
    }

    private function genericResetCodeResponse(string $deliveryMethod)
    {
        return response()->json([
            'success' => true,
            'message' => 'If the account exists and supports the selected delivery method, a reset code has been sent.',
            'delivery_method' => $deliveryMethod,
            'expires_in_minutes' => 10,
        ]);
    }

    private function sendResetCodeByEmail(string $email, string $name, string $code, Carbon $expiresAt): void
    {
        $subject = 'ERP POS password reset code';
        $body = "Hello {$name},\n\nYour ERP POS password reset code is {$code}.\nThis code expires at {$expiresAt->format('Y-m-d H:i')}.\n\nIf you did not request this, please ignore this message.";

        Mail::raw($body, function ($message) use ($email, $subject) {
            $message->to($email)->subject($subject);
        });
    }

    private function sendResetCodeByWhatsApp(string $phone, string $code, Carbon $expiresAt): void
    {
        if (!config('services.whatsapp.enabled')) {
            Log::info('WhatsApp delivery skipped because integration is disabled.', [
                'phone' => $phone,
                'code' => $code,
            ]);
            return;
        }

        $apiUrl = config('services.whatsapp.api_url');
        $token = config('services.whatsapp.token');

        if (!$apiUrl || !$token) {
            Log::warning('WhatsApp delivery is enabled but missing API configuration.');
            return;
        }

        Http::withToken($token)
            ->acceptJson()
            ->post($apiUrl, [
                'to' => $phone,
                'from' => config('services.whatsapp.from'),
                'channel' => 'whatsapp',
                'message' => "Your ERP POS password reset code is {$code}. It expires at {$expiresAt->format('Y-m-d H:i')}.",
            ])
            ->throw();
    }

    private function maskDestination(string $destination, string $deliveryMethod): string
    {
        if ($deliveryMethod === 'email') {
            [$localPart, $domain] = array_pad(explode('@', $destination, 2), 2, '');
            $maskedLocal = strlen($localPart) <= 2
                ? str_repeat('*', max(strlen($localPart), 1))
                : substr($localPart, 0, 2) . str_repeat('*', max(strlen($localPart) - 2, 1));

            return $domain ? "{$maskedLocal}@{$domain}" : $maskedLocal;
        }

        if (strlen($destination) <= 4) {
            return str_repeat('*', strlen($destination));
        }

        return str_repeat('*', max(strlen($destination) - 4, 1)) . substr($destination, -4);
    }
}
