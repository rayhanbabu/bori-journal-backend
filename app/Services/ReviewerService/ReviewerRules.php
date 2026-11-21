<?php

namespace App\Services\ReviewerService;

use Illuminate\Validation\Rule;

class ReviewerRules
{
    /**
     * Fields an author may fill in on their reviewer application.
     */
    public const FIELDS = [
        'articletype_id',
        'bikash_number',
        'nagad_number',
        'rocket_number',
        'bank_name',
        'account_name',
        'account_no',
        'branch_name',
        'routing_number',
    ];

    public static function rules(string $school_username): array
    {
        return [
            // Must be an active article type of this school
            'articletype_id' => [
                'required',
                'integer',
                Rule::exists('articletypes', 'id')
                    ->where('school_username', $school_username)
                    ->where('status', 1),
            ],
            'bikash_number' => 'nullable|string|max:20',
            'nagad_number' => 'nullable|string|max:20',
            'rocket_number' => 'nullable|string|max:20',
            'bank_name' => 'nullable|string|max:255',
            'account_name' => 'nullable|string|max:255',
            'account_no' => 'nullable|string|max:50',
            'branch_name' => 'nullable|string|max:255',
            'routing_number' => 'nullable|string|max:50',
        ];
    }
}
