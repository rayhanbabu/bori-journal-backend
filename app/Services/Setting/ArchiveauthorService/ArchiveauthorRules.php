<?php

namespace App\Services\Setting\ArchiveauthorService;

use App\Models\Archiveauthor;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Shared validation and fill for archive author add / update.
 */
class ArchiveauthorRules
{
    public static function rules(Request $request, $school_username, ?int $ignoreId = null): array
    {
        return [
            'submission_id' => [
                'required', 'integer',
                Rule::exists('submissions', 'id')->where('school_username', $school_username),
            ],
            'serial' => 'nullable|integer|min:1',
            'name' => 'required|string|max:255',
            // Same person only once per submission
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('archiveauthors', 'email')
                    ->where('submission_id', $request->submission_id)
                    ->ignore($ignoreId),
            ],
            'institution' => 'required|string|max:255',
            'author_id' => [
                'nullable', 'integer',
                Rule::exists('authors', 'id')->where('school_username', $school_username),
            ],
            'contribution_id' => [
                'nullable', 'integer',
                Rule::exists('contributions', 'id')->where('school_username', $school_username),
            ],
        ];
    }

    public static function fill(Archiveauthor $model, Request $request, $school_username): void
    {
        $email = mb_strtolower(trim($request->email));

        $model->submission_id = (int) $request->submission_id;
        $model->name = $request->name;
        $model->email = $email;
        $model->institution = $request->institution;
        $model->contribution_id = $request->contribution_id;

        // Next serial of this submission when not given
        $model->serial = $request->filled('serial')
            ? (int) $request->serial
            : ($model->serial ?? ((int) Archiveauthor::where('submission_id', $model->submission_id)->max('serial') + 1));

        // Given author, else a registered author of this school with the same email
        $model->author_id = $request->filled('author_id')
            ? (int) $request->author_id
            : Author::where('school_username', $school_username)->where('email', $email)->value('id');
    }
}
