<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

/**
 * Shared validation, fill and file upload for archive add / update.
 */
class ArchiveRules
{
    // Max upload size in kilobytes (20 MB)
    private const MAX_KB = 20480;

    public static function rules($school_username, ?int $ignoreId = null): array
    {
        return [
            // Submission of this school, archived only once
            'submission_id' => [
                'nullable', 'integer',
                Rule::exists('submissions', 'id')->where('school_username', $school_username),
                Rule::unique('archives', 'submission_id')->ignore($ignoreId),
            ],
            'volume_id' => [
                'nullable', 'integer',
                Rule::exists('volumes', 'id')->where('school_username', $school_username),
            ],
            'issue_id' => [
                'nullable', 'integer',
                Rule::exists('issues', 'id')->where('school_username', $school_username),
            ],
            'title' => 'required|string|max:255',
            'abstract' => 'nullable|string',
            'keywords' => 'nullable|string',
            'submission_file' => 'nullable|file|mimes:pdf,doc,docx|max:' . self::MAX_KB,
            'page_number' => 'nullable|string|max:50',
            'publish_date' => 'nullable|date',
            'publish_status' => 'nullable|in:Unpublished,Published',
        ];
    }

    /**
     * Fill the fields exactly as sent. submission_id is only a link: nothing is
     * copied from the submission.
     */
    public static function fill(Archive $model, Request $request): void
    {
        $model->submission_id = $request->submission_id;
        $model->volume_id = $request->volume_id;
        $model->issue_id = $request->issue_id;
        $model->title = $request->title;
        $model->abstract = $request->abstract;
        $model->keywords = $request->keywords;
        $model->page_number = $request->page_number;
        $model->publish_date = $request->publish_date;
        $model->publish_status = $request->publish_status ?? ($model->publish_status ?? 'Unpublished');
    }

    /**
     * Save the uploaded file and replace the old one.
     */
    public static function uploadFile(Archive $model, Request $request, $school_username): void
    {
        if (!$request->hasFile('submission_file')) {
            return;
        }

        $dir = public_path(Archive::FILE_DIR . '/' . $school_username);

        if ($model->submission_file && File::exists($dir . '/' . $model->submission_file)) {
            File::delete($dir . '/' . $model->submission_file);
        }

        $file = $request->file('submission_file');
        $fileName = 'archive_' . time() . rand(1000, 9999) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $fileName);

        $model->submission_file = $fileName;
    }
}
