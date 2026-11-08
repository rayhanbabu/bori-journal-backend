<?php
namespace App\Jobs;

use App\Models\Sms;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $phone;
    public $message;
    public $meta;

    public $tries = 3;
    public $backoff = 10;

    public function __construct($phone, $message, $meta = [])
    {
        $this->phone = $phone;
        $this->message = $message;
        $this->meta = $meta;
        $this->afterCommit();
    }

    public function handle()
    {

        $sms = Sms::create([
            'school_username' => $this->meta['school_username'],
            'student_id'      => $this->meta['student_id'] ?? null,
            'employee_id'     => $this->meta['employee_id'] ?? null,
            'smsgroup_id'     => $this->meta['smsgroup_id'] ?? null,
            'phone_number'    => $this->phone,
            'message'         => $this->message,
            'date'            => now()->format('Y-m-d'),
            'year'            => now()->format('Y'),
            'month'           => now()->format('m'),
            'day'             => now()->format('d'),
            'count'           => $this->meta['count'] ?? 1,
            'length'          => $this->meta['length'] ?? strlen($this->message),
            'sms_category'    => $this->meta['sms_category'] ?? 'Unknown',
            'status'          => 0,
            'created_by'      => $this->meta['created_by'] ?? null,
        ]);

         // 2. SMS send
         $response = sms_send($this->phone, $this->message);

        // Optional: decode response if API returns JSON
        // $status = $response ? 'success' : 'failed';

        // 4. Update record
        $sms->update([
            'status'    =>1,
        ]);

    }

    public function failed(\Throwable $exception)
    {
        // log failed SMS
        \Log::error('SMS failed: ' . $exception->getMessage());
    }
}