<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolAdminResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profile_picture' => $this->user->profile_picture,
            'agent_info' => $this->whenLoaded('schoolassigns', function () {
                return $this->schoolassigns->map(function ($assign) {
                    return [
                        'id' => $assign->id,
                        'agent_id' => $assign->agent_id,
                        'agent_user_id' => $assign->user_id,
                        'agent_name' => $assign->user?->name,
                        'agent_username' => $assign->user?->username,
                        'assign_status' => $assign->assign_status,
                    ];
                })->values();
            }),
            'email' => $this->user->email,
            'phone' => $this->user->phone,
            'username' => $this->user->username,
            'status' => $this->user->status,
            'user_id' => $this->user_id,
            'english_name' => $this->english_name,
            'bangla_name' => $this->bangla_name,
            'short_address' => $this->short_address,
            'full_address' => $this->full_address,
            'eiin' => $this->eiin,
            'convert_mark_access' => $this->convert_mark_access,
            'combined_result_access' => $this->combined_result_access,
            'payroll_access' => $this->payroll_access,
            'attendance_time' => $this->attendance_time,
            'bangla_address' => $this->bangla_address,
            'current_volume_id' => $this->current_volume_id,
            'current_volume_name' => $this->currentVolume?->volume_name,
            'current_issue_id' => $this->current_issue_id,
            'current_issue_name' => $this->currentIssue?->issue_name,
            'issn' => $this->issn,
            'doi' => $this->doi,
            'deadline' => $this->deadline?->format('Y-m-d'),
            'application_status' => $this->application_status,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
