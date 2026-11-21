<?php

namespace App\Services\AuthorService;

use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuthorRegister
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator(array_merge($request->all(), ['school_username' => $school_username]), [
                'school_username' => 'required|exists:users,username',
                'title' => 'nullable|string|max:255',
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:authors,email,NULL,id,school_username,' . $school_username,
                'phone' => 'nullable|string|max:20|unique:authors,phone,NULL,id,school_username,' . $school_username,
                'password' => 'required|string|min:6',
                'country' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model = new Author();
            $model->school_username = $school_username;
            $model->title = $request->title;
            $model->name = $request->name;
            $model->email = $request->email;
            $model->phone = $request->phone;
            $model->password = bcrypt($request->password);
            $model->country = $request->country;
            $model->save();

            DB::commit();

            return response()->json([
                  'message' => 'Author registered successfully',
              ], 200);

         } catch (\Exception $e) {
              DB::rollback();

              return response()->json([
                  'message' => 'Failed to register',
                  'error' => $e->getMessage(),
              ], 500);
        }
    }

}
