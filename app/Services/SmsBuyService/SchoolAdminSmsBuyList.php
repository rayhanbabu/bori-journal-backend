<?php

namespace App\Services\SmsBuyService;

use App\Models\Smsbuy;
use Illuminate\Http\Request;

class SchoolAdminSmsBuyList
{
    public function handle(Request $request, $school_username)
    {
        $user = user();

        $query = Smsbuy::query()
            ->where('school_username', $school_username)
            ->with('created_by_user:id,name,username');

        $filters = [
            'viewById' => 'id',
            'payment_type' => 'payment_type',
            'payment_status' => 'payment_status',
            'tran_id' => 'tran_id',
            'date' => 'date',
            'year' => 'year',
            'month' => 'month',
            'day' => 'day',
        ];

        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('date', [
                date('Y-m-d', strtotime($request->date_from)),
                date('Y-m-d', strtotime($request->date_to)),
            ]);
        }

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) {
                $requestKey = $dbColumn;
            }
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('tran_id', 'like', "%$search%")
                    ->orWhere('remark', 'like', "%$search%")
                    ->orWhere('payment_method', 'like', "%$search%")
                    ->orWhere('bank_tran_id', 'like', "%$search%")
                    ->orWhere('sms_count', 'like', "%$search%")
                    ->orWhere('amount', 'like', "%$search%");
            });
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);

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
