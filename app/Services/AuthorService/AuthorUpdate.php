<?php
namespace App\Services\AuthorService;

use App\Models\Author;
use App\Models\AuthorRefreshToken;
use Illuminate\Support\Facades\DB;

class AuthorUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $model = Author::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'title' => 'nullable|string|max:255',
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:authors,email,' . $id . ',id,school_username,' . $school_username,
                'phone' => 'nullable|string|max:20|unique:authors,phone,' . $id . ',id,school_username,' . $school_username,
                'password' => 'nullable|string|min:6',
                'country' => 'nullable|string|max:255',
                'reviewer_access' => 'nullable|in:Yes,No',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->title = $request->title;
          $model->name = $request->name;
          $model->email = $request->email;
          $model->phone = $request->phone;
          $model->country = $request->country;
          $model->reviewer_access = $request->reviewer_access ?? $model->reviewer_access;

          // Change password only when a new one is sent
          $passwordChanged = $request->filled('password');
          if ($passwordChanged) {
              $model->password = bcrypt($request->password);
              // Log the author out everywhere: old access tokens fail the version check
              $model->token_version = (int) $model->token_version + 1;
          }

          $model->save();

          if ($passwordChanged) {
              AuthorRefreshToken::where('author_id', $model->id)
                  ->whereNull('revoked_at')
                  ->update(['revoked_at' => now(), 'revoked_reason' => 'password_changed']);
          }

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update author',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
