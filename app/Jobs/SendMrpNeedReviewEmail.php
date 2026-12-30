<?php

namespace App\Jobs;

use App\Mail\MrpNeedReviewMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMrpNeedReviewEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    protected array $emails;
    protected array $itemsPayload;
    protected string $departemenLabel;
    protected string $periodeLabel;
    protected ?string $catatan;
    protected string $senderName;
    protected string $actionUrl;

    public function __construct(
        array $emails,
        array $itemsPayload,
        string $departemenLabel,
        string $periodeLabel,
        ?string $catatan,
        string $senderName,
        string $actionUrl
    ) {
        $this->emails = $emails;
        $this->itemsPayload = $itemsPayload;
        $this->departemenLabel = $departemenLabel;
        $this->periodeLabel = $periodeLabel;
        $this->catatan = $catatan;
        $this->senderName = $senderName;
        $this->actionUrl = $actionUrl;
    }

    public function handle(): void
    {
        try {
            foreach ($this->emails as $email) {
                $recipientUser = User::whereRaw('LOWER(email) = ?', [$email])->first();
                $recipientName = $recipientUser
                    ? ($recipientUser->nama_lengkap ?: $recipientUser->username)
                    : strstr($email, '@', true);

                Mail::to($email)->send(new MrpNeedReviewMail(
                    $this->itemsPayload,
                    $recipientName,
                    $this->departemenLabel,
                    $this->periodeLabel,
                    $this->catatan,
                    $this->senderName,
                    $this->actionUrl
                ));
            }

            Log::info('SendMrpNeedReviewEmail job selesai dikirim', [
                'recipients' => $this->emails,
                'sender' => $this->senderName,
                'departemen' => $this->departemenLabel,
                'total_items' => count($this->itemsPayload),
            ]);
        } catch (\Throwable $e) {
            Log::error('SendMrpNeedReviewEmail failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
