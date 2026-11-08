<?php
namespace App\Services\SettlementService;

use App\Models\Settlement;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class SettlementUpdate
{
    public function handle($request, $id)
    {

        DB::beginTransaction();
        try {
            $settlement = Settlement::findOrFail($id);
            $validator = validator($request->all(), [
                'note' => 'nullable|string',
                'notice' => 'nullable|string',
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                'status' => 'required|in:0,1',
            ]);
            
           if ($validator->fails()) {
                return response()->json([
                  'message' => 'Validation failed',
                  'errors' => $validator->errors(),
                ], 422);
            }

            $settlement->note = $request->note;
            $settlement->notice = $request->notice;
            $settlement->status = $request->status;
            $settlement->date= now();
            $settlement->year = date('Y');
            $settlement->month = date('m');
            $settlement->day = date('d');
            $settlement->updated_by = user()->id;

            if ($request->hasFile('image')) {
                $this->handleImageUpload($request, $settlement);
            }

            $settlement->save();

            DB::commit();

            return response()->json([
                'message' => 'Settlement updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    private function handleImageUpload($request, $settlement)
    {
        $path = public_path('uploads/admin') . '/' . $settlement->image;
        if ($settlement->image && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('image');
        $fileName = 'image' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $settlement->image = $fileName;
    }

}
