<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StatisticsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => [
            'users_total' => User::count(),
            'users_active' => User::where('is_active', true)->count(),
            'users_inactive' => User::where('is_active', false)->count(),
            'users_verified' => User::whereNotNull('email_verified_at')->count(),
            'administrators_total' => User::where('role', 'admin')->count(),
            'documents_total' => Document::count(),
            'storage_bytes' => (int) Document::sum('size_bytes'),
        ]]);
    }
}
