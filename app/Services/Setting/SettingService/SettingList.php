<?php

namespace App\Services\Setting\SettingService;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingList
{
    public function handle(Request $request, $school_username)
    {
        $query = Setting::query()
            ->with([
                'school:id,school_username,english_name,short_address',
            ])
            ->where('school_username', $school_username);

        if ($request->filled('viewById')) {
            $query->where('id', $request->viewById);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('section_merit_label', 'like', "%{$search}%")
                    ->orWhere('class_merit_label', 'like', "%{$search}%")
                    ->orWhere('designation1', 'like', "%{$search}%")
                    ->orWhere('designation2', 'like', "%{$search}%");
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
