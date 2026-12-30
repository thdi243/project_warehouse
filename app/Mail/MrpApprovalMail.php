<?php

namespace App\Mail;

use App\Models\Wsp\mrp\WspMrpRequestModel;
use App\Models\Wsp\mrp\WspMrpApprovalModel;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MrpApprovalMail extends Mailable
{
    use Queueable, SerializesModels;

    public $mrpRequest;
    public $approval;
    public $url;
    public $recipientName;
    public $customTitle;

    public function __construct(
        WspMrpRequestModel $mrpRequest,
        ?WspMrpApprovalModel $approval = null,
        $recipientName = null,
        $url = null,
        $customTitle = null
    ) {
        $this->mrpRequest = $mrpRequest;
        $this->approval = $approval;
        $this->url = $url ?: url('/mrp/approval');
        $this->recipientName = $recipientName ?: ($approval && $approval->approver ? ($approval->approver->nama_lengkap ?: $approval->approver->username) : 'Approver');
        $this->customTitle = $customTitle ?: 'Menunggu Persetujuan Anda';
    }

    public function build()
    {
        $subject = "Approval Pengajuan MRP Sparepart - {$this->mrpRequest->no_doc}";
        return $this->subject($subject)->view('emails.mrp_approval');
    }
}
