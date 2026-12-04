<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::all());
    }

    public function detail(string $id): JsonResponse
    {
        $user = User::find($id);

        if ($user === null) {
            return response()->json(['error' => 'User not found'], 404);
        }

        return response()->json($user);
    }
}
