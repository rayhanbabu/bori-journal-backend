<?php

namespace App\Services\Setting\QuestionService;

use App\Models\Question;
use Illuminate\Http\Request;

class QuestionList
{

public function handle(Request $request,$school_username)
    {
        $query = Question::query();
        $query->where('school_username', $school_username);

        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('question_name', 'like', "%$search%")
                    ->orWhere('serial', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('status', $request->status);
        }

        // Filter by step number
        if ($request->filled('step_number')) {
            $query->where('step_number', $request->step_number);
        }

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $sortField = $request->get('sortField', 'serial');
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
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
         ]);
    }
}
