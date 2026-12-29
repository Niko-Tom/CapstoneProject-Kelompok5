<?php

namespace App\Mail;

use App\Models\PesanKonsultasi;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KonsultasiProduksiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public PesanKonsultasi $konsultasi
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[{$this->konsultasi->kode_konsultasi}] Permintaan Konsultasi Produksi — {$this->konsultasi->nama_instansi}",
            replyTo: [$this->konsultasi->email],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.konsultasi-produksi',
        );
    }
}
