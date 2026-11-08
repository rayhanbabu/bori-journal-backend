<?php

namespace App\Services\AuthService;

use App\Models\User_role;
use Illuminate\Http\Request;

class ManagerList
{
    public function handle(Request $request)
    {
        $query = User_role::query();
        $query->where('role_type', 'Manager');
        $data = $query->get();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ], 200);
    }
}
