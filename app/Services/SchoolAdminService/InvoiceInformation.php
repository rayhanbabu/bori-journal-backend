<?php

namespace App\Services\SchoolAdminService;

use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class InvoiceInformation
{
    public function handle(Request $request)
    {
        $user_auth = user();
        $roleType = $user_auth->user_role->role_type;

        $validator = validator($request->all(), [
            'tran_id' => 'nullable|string',
            'teacher_id' => 'nullable|integer',
            'client_id' => 'nullable|integer',
            'search' => 'nullable|string',
            'payment_status' => 'nullable|string',
            'perPage' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'sortField' => 'nullable|string',
            'sortDirection' => 'nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $teacherId = null;

        if ($roleType === 'Agent') {
            $teacherId = $user_auth->agent?->member_id;

            if (!$teacherId) {
                return response()->json([
                    'message' => 'Agent member_id not found for teacher_id mapping',
                ], 400);
            }
        } elseif (in_array($roleType, ['Supperadmin', 'Manager'])) {
            // All data access; optional teacher_id filter only
            if ($request->filled('teacher_id')) {
                $matched = Agent::where('member_id', $request->teacher_id)->first();
                if ($matched) {
                    $teacherId = $matched->member_id;
                }
            }
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: You are not authorized to perform this action.',
            ], 403);
        }

        $query = array_filter([
            'teacher_id' => $teacherId,
            'client_id' => $request->input('client_id'),
            'tran_id' => $request->input('tran_id'),
            'search' => $request->input('search'),
            'payment_status' => $request->input('payment_status'),
            'perPage' => $request->input('perPage', 10),
            'page' => $request->input('page', 1),
            'sortField' => $request->input('sortField', 'id'),
            'sortDirection' => $request->input('sortDirection', 'desc'),
        ], function ($value) {
            return $value !== null && $value !== '';
        });




        $baseUrl = rtrim(config('services.ancova_cms.url', 'https://cms.ancova.com.bd/api/1'), '/');
        $apiKey = config('services.ancova_cms.api_key');

        try {
            $http = Http::acceptJson()->timeout(30);

            if ($apiKey) {
                $http = $http->withHeaders([
                    'X-API-KEY' => $apiKey,
                ]);
            }

            $response = $http->get($baseUrl.'/invoice-list', $query);

            return response()->json($response->json() ?? [
                'message' => 'Invalid response from CMS',
            ], $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch invoice list from CMS',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
