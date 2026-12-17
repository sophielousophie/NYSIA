<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $user->update($request->safe()->only(['name']));

        return new UserResource($user);
    }

    public function password(ChangePasswordRequest $request, AccountService $accounts): Response
    {
        $accounts->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return response()->noContent();
    }
}
