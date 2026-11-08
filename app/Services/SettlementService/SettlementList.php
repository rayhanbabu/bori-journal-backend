<?php

namespace App\Services\SettlementService;

use App\Models\User;
use App\Http\Resources\ManagerResource;
use Illuminate\Http\Request;
use App\Models\Settlement;

class SettlementList
{
    public function handle(Request $request)
    {
        $query = Settlement::query();
        $query->with('school:id,english_name,school_username,user_id,full_address');

         if ($request->filled('school_username')) {
            $query->where('school_username', $request->school_username);
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('track_id', 'like', "%$search%")
                   ->where('amount', 'like', "%$search%")
                   ->where('date', 'like', "%$search%")
                    ->orWhereHas('school', function ($q) use ($search) {
                        $q->where('english_name', 'like', "%$search%")
                            ->orWhere('school_username', 'like', "%$search%")
                            ->orWhere('full_address', 'like', "%$search%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        // Apply pagination
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
        ]);
    }
}
