<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountStatusRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use App\Services\AdminAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return AdminUserResource::collection(User::withCount('documents')->orderByDesc('id')->paginate(20));
    }

    public function show(User $user): AdminUserResource
    {
        Gate::authorize('view', $user);

        return new AdminUserResource($user->loadCount('documents'));
    }

    public function update(UpdateAccountStatusRequest $request, User $user, AdminAccountService $accounts): AdminUserResource
    {
        return new AdminUserResource($accounts->setActive($request->user(), $user, $request->boolean('is_active')));
    }

    public function destroy(Request $request, User $user, AdminAccountService $accounts): Response
    {
        Gate::authorize('delete', $user);
        $accounts->delete($request->user(), $user);

        return response()->noContent();
    }
}
