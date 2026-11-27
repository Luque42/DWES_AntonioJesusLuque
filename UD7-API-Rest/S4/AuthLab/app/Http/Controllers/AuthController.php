<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateUserRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function store(CreateUserRequest $request)
    {
        $user = User::create($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function checkCredentials(LoginRequest $request)
    {
        if (!Auth::guard('web')->once($request->validated())) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        return new UserResource(Auth::guard('web')->user());
    }

    public function loginUser(LoginRequest $request)
    {
        if (!Auth::guard('web')->once($request->validated())) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = Auth::guard('web')->user();

        $abilities = ['profile:read'];
        // Server-side lab condition: only authorized lab emails receive reports:read
        if (in_array($user->email, config('lab.report_readers', []), true)) {
            $abilities[] = 'reports:read';
        }

        $token = $user->createToken('authlab', $abilities, now()->addHour());

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->noContent();
    }
}
