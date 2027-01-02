<?php

namespace App\Services\SubmissionService;

use App\Models\Archive;
use App\Models\Archiveauthor;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor's final decision on a submission ({id} = submission id).
 *
 *  - Rejected / Primary_Rejected: only submission_status is updated.
 *  - Accepted: same update, and the submission with its authors is copied to
 *    the archive (Unpublished, so the editor can add the file, pages and date).
 *
 * Allowed only while the submission is Submitted or Review. Status and archive
 * are saved together: if the copy fails, the status is not changed.
 */
class EditorSubmissionStatus
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'submission_status' => 'required|in:Accepted,Rejected,Primary_Rejected',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $status = $request->submission_status;

        try {
            $result = DB::transaction(function () use ($school_username, $id, $status) {
                // Lock: two decisions at once cannot both pass the check
                $submission = Submission::where('school_username', $school_username)
                    ->lockForUpdate()
                    ->find($id);

                if (!$submission) {
                    return ['code' => 404, 'message' => 'Submission not found'];
                }

                if (!in_array($submission->submission_status, ['Submitted', 'Review'], true)) {
                    return ['code' => 422, 'message' => "Only a Submitted or Review submission can be decided (current status: {$submission->submission_status})"];
                }

                $submission->submission_status = $status;
                $submission->save();

                $archive = $status === 'Accepted' ? $this->copyToArchive($submission) : null;

                return [
                    'code' => 200,
                    'message' => $archive
                        ? 'Submission accepted and added to the archive successfully'
                        : 'Submission status updated successfully',
                    'data' => [
                        'id' => $submission->id,
                        'submission_status' => $submission->submission_status,
                        'archive' => $archive,
                    ],
                ];
            });

            $body = ['message' => $result['message']];
            if (isset($result['data'])) {
                $body['data'] = $result['data'];
            } else {
                $body['status'] = 'error';
            }

            return response()->json($body, $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update submission status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function copyToArchive(Submission $submission): Archive
    {
        // A submission is archived only once: an archive added by hand is kept as it is
        $archive = Archive::where('submission_id', $submission->id)->first();

        if (!$archive) {
            $archive = new Archive();
            $archive->school_username = $submission->school_username;
            $archive->submission_id = $submission->id;
            $archive->volume_id = $submission->volume_id;
            $archive->issue_id = $submission->issue_id;
            $archive->title = $submission->title;
            $archive->abstract = $submission->abstract;
            $archive->keywords = $submission->keywords;
            $archive->publish_status = 'Unpublished';
            $archive->created_by = user()->id;
            $archive->save();
        }

        // Authors in the order they were added, unless the archive already has its own list
        if (!$archive->archiveauthors()->exists()) {
            foreach ($submission->authors()->orderBy('id')->get() as $index => $author) {
                $model = new Archiveauthor();
                $model->school_username = $submission->school_username;
                $model->archive_id = $archive->id;
                $model->serial = $index + 1;
                $model->name = $author->name;
                $model->email = $author->email;
                $model->institution = $author->institution;
                $model->author_id = $author->author_id;
                $model->contribution_id = $author->contribution_id;
                $model->save();
            }
        }

        return $archive->load(['archiveauthors' => fn ($q) => $q->orderBy('serial')]);
    }
}
