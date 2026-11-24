<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use App\Models\Submissionfile;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubmissionFileAdd
{
    public const CATEGORIES = [
        'Cover',
        'Manuscript',
        'AnyManuscript',
        'Manuscript1',
        'AnyManuscript1',
        'Manuscript2',
        'AnyManuscript2',
        'Supplementary',
    ];

    // Uploading one of these also generates its anonymous copy (author info removed, line numbers on)
    public const ANONYMOUS_FOR = [
        'Manuscript' => 'AnyManuscript',
        'Manuscript1' => 'AnyManuscript1',
        'Manuscript2' => 'AnyManuscript2',
    ];

    // Revised manuscripts: allowed only after a review of this step is forwarded
    // to the author (submissionreviewers.editor_status1 = ForwardToAuthor)
    public const REVISION_STEP = [
        'Manuscript1' => 1,
        'Manuscript2' => 2,
    ];

    // Categories that may hold several files; every other category keeps one
    // file per submission (first upload adds, a re-upload replaces it)
    public const MULTIPLE = ['Supplementary'];

    // Max upload size in kilobytes (20 MB)
    private const MAX_KB = 20480;

    public function __construct(private ManuscriptAnonymizer $anonymizer)
    {
    }

    public function handle(Request $request, $school_username, $submission_id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        // Allowed file types depend on the category.
        // Manuscripts must be .docx so the anonymous copy can be generated.
        $mimes = match (true) {
            isset(self::ANONYMOUS_FOR[$request->file_category]) => 'docx',
            $request->file_category === 'Cover' => 'jpg,jpeg,png,pdf',
            $request->file_category === 'Supplementary' => 'pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,zip',
            default => 'pdf,doc,docx',
        };

        $validator = validator($request->all(), [
            'file_category' => 'required|in:' . implode(',', self::CATEGORIES),
            'file_name' => 'required|file|mimes:' . $mimes . '|max:' . self::MAX_KB,
            'file_title' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Only the author's own submission in this school
        $submission = Submission::where('school_username', $school_username)
            ->where('author_id', $author->id)
            ->find($submission_id);

        if (!$submission) {
            return response()->json([
                'status' => 'error',
                'message' => 'Submission not found',
            ], 404);
        }

        $revisionStep = self::REVISION_STEP[$request->file_category] ?? null;

        if ($revisionStep) {
            // Revised manuscript: only after a review of its step is forwarded to the author
            $isForwarded = Submissionreviewer::where('submission_id', $submission->id)
                ->where('review_step', $revisionStep)
                ->where('editor_status1', 'ForwardToAuthor')
                ->exists();

            if (!$isForwarded) {
                return response()->json([
                    'status' => 'error',
                    'message' => "{$request->file_category} can only be uploaded after a step {$revisionStep} review is forwarded to you",
                ], 403);
            }
        } elseif ($submission->submission_status !== 'Draft') {
            return response()->json([
                'status' => 'error',
                'message' => 'Files can only be added to a draft submission',
            ], 403);
        }

        $file = $request->file('file_name');
        $directory = 'submissionfiles/' . $school_username;
        $disk = Storage::disk('local');

        // Private storage (storage/app), not publicly reachable by URL
        $storedPath = $file->store($directory, 'local');

        if (!$storedPath) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save the file',
            ], 500);
        }

        $title = $request->filled('file_title')
            ? $request->file_title
            : Str::limit($file->getClientOriginalName(), 250, '');

        // Generate the anonymous copy for Manuscript / Manuscript1 / Manuscript2
        $anonymousCategory = self::ANONYMOUS_FOR[$request->file_category] ?? null;
        $anonymousPath = null;

        if ($anonymousCategory) {
            $anonymousPath = $directory . '/' . Str::random(40) . '.docx';

            try {
                $this->anonymizer->anonymize($disk->path($storedPath), $disk->path($anonymousPath));
            } catch (\DomainException $e) {
                // Problem with the document itself: tell the author, keep nothing
                $disk->delete($storedPath);

                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => ['file_name' => [$e->getMessage()]],
                ], 422);
            } catch (\Throwable $e) {
                $disk->delete($storedPath);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to generate the anonymous manuscript',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        // Files replaced by this upload; deleted from disk only after commit
        $oldPaths = [];

        DB::beginTransaction();
        try {
            // Lock the submission: two uploads of the same category at once
            // cannot both "add" and end up with duplicate rows
            Submission::whereKey($submission->id)->lockForUpdate()->first();

            [$model, $action] = $this->saveRow(
                $school_username, $submission->id, $request->file_category,
                $storedPath, $title, $author->id, $oldPaths
            );

            $anonymous = null;
            if ($anonymousCategory) {
                [$anonymous] = $this->saveRow(
                    $school_username, $submission->id, $anonymousCategory,
                    $anonymousPath,
                    Str::limit(pathinfo($title, PATHINFO_FILENAME), 230, '') . ' (Without Author).docx',
                    $author->id, $oldPaths
                );
            }

            DB::commit();

            // Old files are no longer referenced
            if ($oldPaths) {
                $disk->delete($oldPaths);
            }

            $verb = $action === 'updated' ? 'updated' : 'uploaded';

            return response()->json([
                'message' => $anonymous
                    ? "File {$verb} and anonymous manuscript generated successfully"
                    : "File {$verb} successfully",
                'data' => [
                    'action' => $action,
                    'file' => $this->summary($model),
                    'anonymous_file' => $anonymous ? $this->summary($anonymous) : null,
                ],
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            // Don't leave orphan files behind; old files stay as they were
            $disk->delete(array_filter([$storedPath, $anonymousPath]));

            return response()->json([
                'message' => 'Failed to upload file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Single-file category: update the existing row if there is one, else add.
     * Multiple-file category: always add.
     *
     * @return array{0: Submissionfile, 1: string}  [row, 'added'|'updated']
     */
    private function saveRow($school_username, $submission_id, $category, $path, $title, $authorId, array &$oldPaths): array
    {
        $model = null;

        if (!in_array($category, self::MULTIPLE, true)) {
            $model = Submissionfile::where('submission_id', $submission_id)
                ->where('file_category', $category)
                ->orderBy('id')
                ->first();
        }

        if ($model) {
            if ($model->file_name && $model->file_name !== $path) {
                $oldPaths[] = $model->file_name;
            }

            $model->file_name = $path;
            $model->file_title = $title;
            $model->updated_by = $authorId;
            $model->save();

            return [$model, 'updated'];
        }

        $model = new Submissionfile();
        $model->school_username = $school_username;
        $model->submission_id = $submission_id;
        $model->file_category = $category;
        $model->file_name = $path;
        $model->file_title = $title;
        $model->created_by = $authorId;
        $model->save();

        return [$model, 'added'];
    }

    private function summary(Submissionfile $model): array
    {
        return [
            'id' => $model->id,
            'submission_id' => $model->submission_id,
            'file_category' => $model->file_category,
            'file_title' => $model->file_title,
        ];
    }
}
