<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MrpNeedReviewMail extends Mailable
{
    use Queueable, SerializesModels;

    public $items;
    public string $recipientName;
    public string $departemenLabel;
    public string $periodeLabel;
    public ?string $catatan;
    public string $senderName;
    public string $actionUrl;

    public function __construct(
        $items,
        string $recipientName,
        string $departemenLabel,
        string $periodeLabel,
        ?string $catatan = null,
        string $senderName = 'Admin WSP',
        ?string $actionUrl = null
    ) {
        $this->items = $items;
        $this->recipientName = $recipientName;
        $this->departemenLabel = $departemenLabel;
        $this->periodeLabel = $periodeLabel;
        $this->catatan = $catatan;
        $this->senderName = $senderName;
        $this->actionUrl = $actionUrl ?: url('/mrp/request');
    }

    public function build()
    {
        $subject = "[Need Review MRP] Evaluasi Sparepart Tanpa Reservasi 3 Bulan ({$this->departemenLabel})";
        return $this->subject($subject)->view('emails.mrp_need_review');
    }
}
