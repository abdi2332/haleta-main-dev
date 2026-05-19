<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Action\CreateUserAction;
use Helper\Response\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Translation\Message;

class UserController extends Controller {
    use CreateUserAction;

    public function authUser(Request $request): JsonResponse {
        if (!Auth::check()) {
            return Response::_401();
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $userData = $user->resource('authUserFields');

        return Response::_200([
            'data' => $userData,
            'message' => Message::get('profile_fetched_successfully'),
        ]);
    }
}
