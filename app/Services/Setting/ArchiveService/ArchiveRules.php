<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

/**
 * Shared validation, file upload and submission-prefill for archive add / update.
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
            'archiveauthor_id' => [
                'nullable', 'integer',
                Rule::exists('authors', 'id')->where('school_username', $school_username),
            ],
            'volume_id' => [
                'nullable', 'integer',
                Rule::exists('volumes', 'id')->where('school_username', $school_username),
            ],
            'issue_id' => [
                'nullable', 'integer',
                Rule::exists('issues', 'id')->where('school_username', $school_username),
            ],
            // Required unless it can be taken from the submission
            'title' => 'required_without:submission_id|nullable|string|max:255',
            'abstract' => 'nullable|string',
            'keywords' => 'nullable|string',
            'submission_file' => 'nullable|file|mimes:pdf,doc,docx|max:' . self::MAX_KB,
            'page_number' => 'nullable|string|max:50',
            'publish_date' => 'nullable|date',
            'publish_status' => 'nullable|in:Unpublished,Published',
        ];
    }

    /**
     * Fill the fields from the request. When a submission is linked, empty
     * fields are taken from it (title, abstract, keywords, author, volume, issue).
     */
    public static function fill(Archive $model, Request $request): void
    {
        $submission = $request->filled('submission_id')
            ? Submission::find($request->submission_id)
            : null;

        $pick = fn ($field, $fallback = null) => $request->filled($field) ? $request->input($field) : $fallback;

        $model->submission_id = $submission?->id;
        $model->archiveauthor_id = $pick('archiveauthor_id', $submission?->author_id);
        $model->volume_id = $pick('volume_id', $submission?->volume_id);
        $model->issue_id = $pick('issue_id', $submission?->issue_id);
        $model->title = $pick('title', $submission?->title);
        $model->abstract = $pick('abstract', $submission?->abstract);
        $model->keywords = $pick('keywords', $submission?->keywords);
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
