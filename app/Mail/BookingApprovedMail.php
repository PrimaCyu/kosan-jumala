<?php

namespace App\Mail;

use App\Models\Tamu;
use App\Support\ContactHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingApprovedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $tamu;
    public $pdfOutput;
    public $waNumber;

    /**
     * Create a new message instance (Email Persetujuan Booking & Lampiran PDF Kwitansi).
     */
    public function __construct(Tamu $tamu, ?string $pdfOutput = null, ?string $waNumber = null)
    {
        $this->tamu = $tamu;
        $this->pdfOutput = $pdfOutput;
        $this->waNumber = $waNumber ?? ContactHelper::DEFAULT_WHATSAPP;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Terkonfirmasi] Pembayaran Disetujui - Reservasi Kos #' . str_pad($this->tamu->id, 5, '0', STR_PAD_LEFT),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.booking_approved',
            with: [
                'tamu' => $this->tamu,
                'waNumber' => $this->waNumber,
            ],
        );
    }

    /**
     * Get the attachments for the message (Melampirkan Kwitansi & Bukti Reservasi Resmi Lunas).
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $filename = 'Bukti-Reservasi-Lunas-Kos-' . str_pad($this->tamu->id, 5, '0', STR_PAD_LEFT) . '.pdf';

        return [
            Attachment::fromData(function () {
                if ($this->pdfOutput !== null && $this->pdfOutput !== '') {
                    return $this->pdfOutput;
                }

                $tamu = $this->tamu->loadMissing(['productKamarKosan.productKosan']);
                return Pdf::loadView('pdf.booking_invoice', ['tamu' => $tamu])->output();
            }, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
