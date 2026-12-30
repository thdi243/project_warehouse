<?php

namespace App\Jobs;

use App\Mail\MrpApprovalMail;
use App\Mail\MrpStatusMail;
use App\Models\Wsp\mrp\WspMrpApprovalModel;
use App\Models\Wsp\mrp\WspMrpRequestModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMrpApprovalEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $mrpRequestId;
    protected ?int $approvalId;
    protected string $email;
    protected ?string $recipientName;
    protected string $mode; // 'approval', 'status'
    protected array $extra;

    public function __construct(
        int $mrpRequestId,
        ?int $approvalId,
        string $email,
        ?string $recipientName = null,
        string $mode = 'approval',
        array $extra = []
    ) {
        $this->mrpRequestId = $mrpRequestId;
        $this->approvalId = $approvalId;
        $this->email = $email;
        $this->recipientName = $recipientName;
        $this->mode = $mode;
        $this->extra = $extra;
    }

    public function handle(): void
    {
        try {
            $mrpRequest = WspMrpRequestModel::with(['user', 'items'])->find($this->mrpRequestId);
            if (!$mrpRequest) {
                return;
            }

            if ($this->mode === 'approval') {
                $approval = $this->approvalId ? WspMrpApprovalModel::with('approver')->find($this->approvalId) : null;
                $url = $this->extra['url'] ?? url('/mrp/approval');
                $customTitle = $this->extra['custom_title'] ?? null;

                Mail::to($this->email)->send(
                    new MrpApprovalMail($mrpRequest, $approval, $this->recipientName, $url, $customTitle)
                );
            } else {
                // Notifikasi status pengajuan (approved/rejected/finished) ke pemohon via email dinonaktifkan
                // Sesuai arahan, notifikasi status ke pemohon akan dialihkan via WhatsApp (Fonnte) ke nomor HP pemohon
                Log::info("Pengiriman email status MRP ke {$this->email} dilewati (dialihkan ke WhatsApp pemohon).");
            }
        } catch (\Throwable $e) {
            Log::error("SendMrpApprovalEmail failed for request {$this->mrpRequestId} to {$this->email}: " . $e->getMessage());
        }
    }
}
