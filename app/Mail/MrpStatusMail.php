<?php

namespace App\Mail;

use App\Models\Wsp\mrp\WspMrpRequestModel;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MrpStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public $mrpRequest;
    public $recipientName;
    public $statusType; // 'approved', 'rejected', 'finished'
    public $reason;
    public $actorName;
    public $url;

    public function __construct(
        WspMrpRequestModel $mrpRequest,
        $recipientName = null,
        $statusType = 'approved',
        $reason = null,
        $actorName = null,
        $url = null
    ) {
        $this->mrpRequest = $mrpRequest;
        $this->recipientName = $recipientName ?: ($mrpRequest->user ? ($mrpRequest->user->nama_lengkap ?: $mrpRequest->user->username) : 'Pemohon');
        $this->statusType = $statusType;
        $this->reason = $reason;
        $this->actorName = $actorName ?: 'Approver';
        $this->url = $url ?: url('/mrp/history');
    }

    public function build()
    {
        $statusLabel = match($this->statusType) {
            'rejected' => 'Ditolak',
            'finished' => 'Selesai di SAP',
            default => 'Disetujui'
        };

        $subject = "[{$statusLabel}] Pengajuan MRP Sparepart - {$this->mrpRequest->no_doc}";
        return $this->subject($subject)->view('emails.mrp_status');
    }
}
