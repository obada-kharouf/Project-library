<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['phone' => Phone::normalize($request->phone)]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', Phone::RULE, 'unique:users'],
            'password' => 'required|string|min:8|max:72',
        ]);
        $user = User::create($data)->refresh();

        return response()->json(['user' => $user, 'token' => $user->createToken('mobile')->plainTextToken], 201);
    }

    public function login(Request $request)
    {
        $request->merge(['phone' => Phone::normalize($request->phone)]);
        $data = $request->validate(['phone' => ['required', 'string', Phone::RULE], 'password' => 'required|string|max:72']);
        $user = User::where('phone', $data['phone'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['phone' => __('Invalid credentials.')]);
        }

        return ['user' => $user, 'token' => $user->createToken('mobile')->plainTextToken];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function update(Request $request)
    {
        if ($request->has('phone')) {
            $request->merge(['phone' => Phone::normalize($request->phone)]);
        }
        $user = $request->user();
        $user->update($request->validate(['name' => 'sometimes|required|string|max:255',
            'phone' => ['sometimes', 'required', 'string', Phone::RULE, Rule::unique('users')->ignore($user)]]));

        return $user;
    }
}
