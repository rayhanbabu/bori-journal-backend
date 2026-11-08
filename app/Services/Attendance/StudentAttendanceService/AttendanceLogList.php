<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\Attendancelog;
use Illuminate\Http\Request;

class AttendanceLogList
{
    public function handle(Request $request, $school_username)
    {
        $query = Attendancelog::query()
            ->with([
                'device:id,serial_number,device_name,location',
                'user:id,name,username',
            ])
            ->where('school_username', $school_username);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('record_id', 'like', "%{$search}%")
                    ->orWhere('user_id', 'like', "%{$search}%")
                    ->orWhereHas('device', function ($deviceQuery) use ($search) {
                        $deviceQuery->where('serial_number', 'like', "%{$search}%")
                            ->orWhere('device_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    });
            });
        }

        $filters = [
            'device_id',
            'user_id',
            'record_id',
            'verify_state',
            'event_type',
            'user_type',
        ];

        foreach ($filters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('punch_time', $request->date);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('punch_time', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('punch_time', '<=', $request->to_date);
        }

        if ($request->filled('viewById')) {
            $query->where('id', $request->viewById);
        }

        $sortField = $request->get('sortField', 'punch_time');
        $sortDirection = strtolower($request->get('sortDirection', 'desc')) === 'asc'
            ? 'asc'
            : 'desc';

        $allowedSortFields = [
            'id',
            'device_id',
            'user_id',
            'record_id',
            'punch_time',
            'verify_state',
            'event_type',
            'created_at',
        ];

        if (!in_array($sortField, $allowedSortFields, true)) {
            $sortField = 'punch_time';
        }

        $query->orderBy($sortField, $sortDirection);

        $perPage = max(1, min((int) $request->input('perPage', 20), 100));
        $page = max(1, (int) $request->input('page', 1));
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
