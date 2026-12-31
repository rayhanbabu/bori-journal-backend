<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubmissionFileDownload
{
    /**
     * Author login, access in two ways:
     * 1. the logged-in author owns the submission: any file
     * 2. the logged-in author is an assigned reviewer of the submission:
     *    only the anonymous files (blind review)
     */
    public function forAuthor(Request $request, $school_username, $id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $file = Submissionfile::where('school_username', $school_username)
            ->where(function ($q) use ($author) {
                $q->whereHas('submission', function ($q) use ($author) {
                    $q->where('author_id', $author->id);
                })->orWhere(function ($q) use ($author) {
                    $q->whereIn('file_category', ReviewerSubmissionList::BLIND_FILE_CATEGORIES)
                        ->whereHas('submission.reviewers', function ($q) use ($author) {
                            $q->where('reviewer_author_id', $author->id);
                        });
                });
            })
            ->find($id);

        return $this->send($file);
    }

    /**
     * Admin side (Supperadmin): any file of this school.
     */
    public function forAdmin(Request $request, $school_username, $id)
    {
        $file = Submissionfile::where('school_username', $school_username)->find($id);

        return $this->send($file);
    }

    private function send(?Submissionfile $file)
    {
        // Same answer for "not yours" and "doesn't exist", so IDs can't be probed
        if (!$file || !$file->file_name || !Storage::disk('local')->exists($file->file_name)) {
            return response()->json([
                'status' => 'error',
                'message' => 'File not found',
            ], 404);
        }

        return Storage::disk('local')->download($file->file_name, $this->downloadName($file));
    }

    /**
     * Use the file title as the download name, keeping the real extension.
     */
    private function downloadName(Submissionfile $file): string
    {
        $extension = pathinfo($file->file_name, PATHINFO_EXTENSION);
        $name = $file->file_title ?: ('file-' . $file->id);

        // Remove characters that are unsafe in a file name
        $name = trim(preg_replace('/[\\\\\/:*?"<>|\r\n]+/', '_', $name));

        if ($extension && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== strtolower($extension)) {
            $name .= '.' . $extension;
        }

        return $name;
    }
}
