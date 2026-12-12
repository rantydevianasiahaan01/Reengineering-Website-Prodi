<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email undangan pengisian Tracer Study untuk alumni (UC-12 / TC-M07-05, TC-M07-06).
 */
class UndanganTracerMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $namaAlumni,
        public string $namaPeriode,
        public string $urlKuesioner,
        public ?string $pesanTambahan = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan Pengisian Tracer Study: ' . $this->namaPeriode,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->bangunHtml(),
        );
    }

    private function bangunHtml(): string
    {
        $nama = e($this->namaAlumni);
        $periode = e($this->namaPeriode);
        $url = e($this->urlKuesioner);
        $pesan = $this->pesanTambahan ? '<p>' . nl2br(e($this->pesanTambahan)) . '</p>' : '';

        return <<<HTML
<div style="font-family:sans-serif;line-height:1.6;color:#1f2937">
  <h2>Undangan Tracer Study Alumni</h2>
  <p>Halo <strong>{$nama}</strong>,</p>
  <p>Kami mengundang Anda untuk berpartisipasi dalam pengisian kuesioner <strong>{$periode}</strong>.</p>
  {$pesan}
  <p>Silakan buka tautan kuesioner berikut:</p>
  <p><a href="{$url}">{$url}</a></p>
  <p>Terima kasih atas kontribusi Anda untuk pengembangan Program Studi S1 Informatika IT Del.</p>
</div>
HTML;
    }
}
