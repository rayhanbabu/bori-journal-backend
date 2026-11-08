<?php

namespace App\Services\AgentService\SchoolassignService;

use App\Models\Schoolassign;
use Illuminate\Http\Request;

class SchoolassignList
{
    public function handle(Request $request)
    {
        $query = Schoolassign::query()
            ->with([
                'user:id,name,email,phone,username,profile_picture,status',
                'agent:id,user_id',
                'agent.user:id,name,username',
                'school:id,school_username,english_name,short_address',
            ]);

        if ($request->filled('school_username')) {
            $query->where('school_username', $request->school_username);
        }

        if ($request->filled('agent_id')) {
            $query->where('agent_id', $request->agent_id);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('assign_status')) {
            $query->where('assign_status', $request->assign_status);
        }

        if ($request->filled('viewById')) {
            $query->where('id', $request->viewById);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('school_username', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage;

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
        ]);
    }
}
