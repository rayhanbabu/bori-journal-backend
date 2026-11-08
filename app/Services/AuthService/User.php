<?php

namespace App\Services\AuthService;

use Illuminate\Http\Request;

class User
{
    public function handle(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => user(),
            'fuction' => rayhan()
        ], 200);
    }
}
