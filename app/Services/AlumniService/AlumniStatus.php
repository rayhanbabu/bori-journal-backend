<?php
namespace App\Services\AlumniService;
use Illuminate\Support\Facades\Exception;

use App\Models\Alumni;

class AlumniStatus
{
    public function handle($request)
    {
        $validator = validator($request->all(), [
            'id' => 'required|exists:alumnis,id',
            'status' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $alumni = Alumni::findOrFail($request->id);
            $alumni->user->status = $request->status;
            $alumni->user->save();

            return response()->json([
                'message' => 'Alumni status updated successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update alumni status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
