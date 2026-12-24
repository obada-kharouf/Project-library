<?php

namespace App\Http\Controllers;

use App\Actions\Auth\CheckResetCodeAction;
use App\Actions\Auth\ForgotPasswordAction;
use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterAction;
use App\Actions\Auth\ResendOtpAction;
use App\Actions\Auth\ResetPasswordAction;
use App\Actions\Auth\VerifyOtpAction;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Requests\Auth\VerifyResetCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterAction $action): JsonResponse
    {
        $user = $action($request->validated());

        return response()->json($this->otpPayload(__('auth.otp_sent'), $user->otp_code), 201);
    }

    public function verify(VerifyOtpRequest $request, VerifyOtpAction $action): JsonResponse
    {
        return $this->session($action($request->validated('phone'), $request->validated('code')));
    }

    public function resend(ResendOtpRequest $request, ResendOtpAction $action): JsonResponse
    {
        return response()->json($this->otpPayload(__('auth.otp_sent'), $action($request->validated('phone'))));
    }

    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        return $this->session($action($request->validated('phone'), $request->validated('password')));
    }

    public function forgotPassword(ForgotPasswordRequest $request, ForgotPasswordAction $action): JsonResponse
    {
        $action($request->validated('email'));

        return response()->json(['message' => __('auth.password_forgot_sent')]);
    }

    public function verifyResetCode(VerifyResetCodeRequest $request, CheckResetCodeAction $action): JsonResponse
    {
        $action($request->validated('email'), $request->validated('code'));

        return response()->json(['message' => __('auth.password_code_valid')]);
    }

    public function resetPassword(ResetPasswordRequest $request, ResetPasswordAction $action): JsonResponse
    {
        $action($request->validated('email'), $request->validated('code'), $request->validated('password'));

        return response()->json(['message' => __('auth.password_reset_done')]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function session(User $user): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    private function otpPayload(string $message, ?string $code): array
    {
        return ['message' => $message] + (app()->environment('local') && $code ? ['debug_otp' => $code] : []);
    }
}
