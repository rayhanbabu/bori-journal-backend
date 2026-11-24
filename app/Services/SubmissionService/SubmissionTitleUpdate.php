<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubmissionTitleUpdate
{
    private const MAX_ABSTRACT_WORDS = 300;
    private const MAX_KEYWORDS = 6;

    public function handle(Request $request, $school_username, $id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $validator = validator($request->all(), [
            'title' => 'required|string|max:255',
            'abstract' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $words = self::countWords((string) $value);
                    if ($words > self::MAX_ABSTRACT_WORDS) {
                        $fail('The abstract may not be longer than ' . self::MAX_ABSTRACT_WORDS . " words ({$words} words given).");
                    }
                },
            ],
            'keywords' => [
                'required',
                'string',
                'max:1000',
                function ($attribute, $value, $fail) {
                    $keywords = self::splitKeywords((string) $value);
                    if (count($keywords) === 0) {
                        $fail('Please enter at least one keyword. Separate keywords with a semicolon (e.g. science; technology; innovation).');
                    } elseif (count($keywords) > self::MAX_KEYWORDS) {
                        $fail('You may enter at most ' . self::MAX_KEYWORDS . ' keywords (' . count($keywords) . ' given).');
                    }
                    foreach ($keywords as $keyword) {
                        if (mb_strlen($keyword) > 100) {
                            $fail('Each keyword may not be longer than 100 characters.');
                            break;
                        }
                    }
                },
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $school_username, $author, $id) {
                // Only the author's own submission in this school
                $model = Submission::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->find($id);

                if (!$model) {
                    return ['code' => 404, 'message' => 'Submission not found'];
                }

                if ($model->submission_status !== 'Draft') {
                    return ['code' => 403, 'message' => 'Only a draft submission can be changed'];
                }

                $model->title = trim($request->title);
                $model->abstract = trim($request->abstract);
                // Stored cleaned up: "science; technology; innovation"
                $model->keywords = implode('; ', self::splitKeywords($request->keywords));
                $model->save();

                return [
                    'code' => 200,
                    'message' => 'Submission updated successfully',
                    'data' => [
                        'id' => $model->id,
                        'title' => $model->title,
                        'abstract' => $model->abstract,
                        'keywords' => $model->keywords,
                        'abstract_word_count' => self::countWords($model->abstract),
                        'keyword_count' => count(self::splitKeywords($model->keywords)),
                        'submission_status' => $model->submission_status,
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
                'message' => 'Failed to update submission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Words separated by any whitespace (works for Bangla and English).
     */
    public static function countWords(string $text): int
    {
        $text = trim($text);

        return $text === '' ? 0 : count(preg_split('/\s+/u', $text));
    }

    /**
     * "science; technology;; innovation " -> ['science', 'technology', 'innovation']
     */
    public static function splitKeywords(string $value): array
    {
        $parts = array_map(fn ($k) => trim(preg_replace('/\s+/u', ' ', $k)), explode(';', $value));

        // Drop empty and duplicate (case-insensitive) keywords
        $unique = [];
        foreach ($parts as $part) {
            if ($part !== '' && !isset($unique[mb_strtolower($part)])) {
                $unique[mb_strtolower($part)] = $part;
            }
        }

        return array_values($unique);
    }
}
