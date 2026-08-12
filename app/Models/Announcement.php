<?php

namespace App\Models;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Pengumuman Humas — tampil di dashboard sesuai sasaran pembacanya.
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'category',
        'audience',
        'campus_id',
        'published_at',
        'expires_at',
        'is_pinned',
        'attachment_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Pengumuman yang sedang tayang: sudah lewat waktu terbit dan belum kedaluwarsa.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()));
    }

    /**
     * Batasi ke pengumuman yang ditujukan untuk satu peran (plus yang bersasaran "semua").
     */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->whereIn('audience', ['semua', $audience]);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /**
     * Tag pemformatan yang boleh lolos dari RichEditor ke layar pembaca.
     */
    private const TAG_AMAN = '<p><br><b><strong><i><em><u><s><ul><ol><li><a><h1><h2><h3><blockquote><code><pre>';

    /**
     * Isi pengumuman, siap ditampilkan.
     *
     * `body` diisi lewat RichEditor sehingga berupa HTML, dan sejak pengumuman
     * tampil di dashboard guru & wali, HTML itu dirender ke hampir seluruh
     * pengguna aplikasi. Proyek ini tidak memasang pustaka purifier, jadi
     * penyaringannya dikerjakan di sini: hanya tag pada daftar putih yang
     * lolos, dan SELURUH atribut dibuang kecuali `href` pada `<a>` yang
     * skemanya http/https/mailto. Dengan begitu tidak ada jalan masuk bagi
     * `on*`, `style`, `src`, maupun `javascript:` — walaupun isi kolomnya
     * disodorkan langsung ke basis data tanpa lewat penyunting.
     */
    public function bodyHtml(): HtmlString
    {
        $isi = trim((string) $this->body);

        if ($isi === '') {
            return new HtmlString('');
        }

        $doc = new DOMDocument;

        // Tanpa penanda encoding, DOMDocument membaca masukan sebagai
        // ISO-8859-1 dan huruf beraksen pada teks Indonesia jadi rusak.
        $terurai = @$doc->loadHTML(
            '<?xml encoding="UTF-8"?><body>'.strip_tags(static::buangBlokSkrip($isi), self::TAG_AMAN).'</body>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        if (! $terurai || ! $doc->documentElement) {
            // Gagal diurai: tampilkan apa adanya sebagai teks, jangan HTML mentah.
            return new HtmlString(nl2br(e(strip_tags($isi))));
        }

        foreach ((new DOMXPath($doc))->query('//*') as $el) {
            if (! $el instanceof DOMElement) {
                continue;
            }

            foreach (iterator_to_array($el->attributes) as $atribut) {
                $bolehTinggal = $el->nodeName === 'a'
                    && $atribut->name === 'href'
                    && preg_match('#^(https?://|mailto:)#i', trim($atribut->value)) === 1;

                if (! $bolehTinggal) {
                    $el->removeAttribute($atribut->name);
                }
            }

            // Tautan keluar dibuka di tab baru dan rujukannya diputus.
            if ($el->nodeName === 'a' && $el->hasAttribute('href')) {
                $el->setAttribute('target', '_blank');
                $el->setAttribute('rel', 'noopener noreferrer');
            }
        }

        $html = '';

        foreach ($doc->documentElement->childNodes as $anak) {
            $html .= $doc->saveHTML($anak);
        }

        return new HtmlString($html);
    }

    /**
     * Buang `<script>` dan `<style>` BESERTA isinya.
     *
     * strip_tags() hanya membuang tagnya, sehingga `<script>alert(1)</script>`
     * menyisakan teks "alert(1)" yang ikut terbaca pengguna. Bukan celah
     * keamanan — tapi sampah di layar.
     */
    protected static function buangBlokSkrip(string $html): string
    {
        return preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? $html;
    }

    /**
     * Cuplikan teks polos untuk pratinjau di daftar — supaya pembaca tahu isi
     * pengumuman secara kasar tanpa harus membuka detailnya dulu.
     */
    public function excerpt(int $panjang = 120): string
    {
        // Tiap tag jadi spasi, bukan dibuang begitu saja: tanpa ini akhir satu
        // paragraf dempet dengan awal paragraf berikutnya ("…10 JuniSantri
        // kembali masuk…").
        $teks = preg_replace('/<[^>]*>/', ' ', static::buangBlokSkrip((string) $this->body)) ?? '';
        $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = trim(preg_replace('/\s+/u', ' ', $teks) ?? '');

        // Rapikan spasi yang tertinggal sebelum tanda baca — bekas tag inline
        // yang berakhir tepat sebelumnya ("10–12 Juni ." → "10–12 Juni.").
        $teks = preg_replace('/\s+([.,;:!?])/u', '$1', $teks) ?? $teks;

        return Str::limit($teks, $panjang);
    }

    /**
     * Alamat unduh lampiran, bila ada. Diskonya mengikuti yang dipakai
     * FileUpload saat menyimpan, supaya keduanya tidak pernah berselisih.
     */
    public function attachmentUrl(): ?string
    {
        if (blank($this->attachment_path)) {
            return null;
        }

        return Storage::disk(config('filament.default_filesystem_disk', 'public'))
            ->url($this->attachment_path);
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return [
            'umum' => 'Umum',
            'kegiatan' => 'Kegiatan',
            'kajian' => 'Kajian',
            'akademik' => 'Akademik',
            'keuangan' => 'Keuangan',
        ];
    }

    /** @return array<string, string> */
    public static function audienceOptions(): array
    {
        return [
            'semua' => 'Semua',
            'guru' => 'Asatidz / Guru',
            'ortu' => 'Orang Tua / Wali',
        ];
    }
}
