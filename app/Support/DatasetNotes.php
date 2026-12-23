<?php

namespace App\Support;

class DatasetNotes
{
    private const INTERNAL = '/sumber\s*:|\bsumber\b|\bCV\b|\bskema\b|catatan (internal|verifikasi)|konfirmasi|spreadsheet|file LitMas|no(?:mor)?\.?\s*permohonan|tanggal terbit|pendanaan tertulis|tidak dilengkapi|judul serupa|Author Order|Tautan jurnal|PDF tersedia|Nama (?:lengkap )?penulis|Halaman penerbit|^Tahun|^Pemegang hak|^Nomor |^Daftar |^Pembaruan |^Pertama diumumkan|\bSINTA\b|Scopus|Google Scholar|^Jurnal Nasional|^Prosiding |Identitas penulis|Ejaan judul|Penulis (?:pendamping|pertama|utama)|corresponding author|ISBN|kategori BUKU|belum (?:tersedia|terurai)|terpotong|sesuai lampiran|sudah dilengkapi|Kolom penulis|^EC\d+|nama jurnal|alamat submission|dua pertemuan|Naskah\/prosiding|\d+ halaman/iu';

    public static function cleanRow(string $tab, array $row): array
    {
        foreach (match ($tab) {
            'Berita', 'Program' => ['F'],
            'Proyek' => ['J'],
            default => [],
        } as $column) {
            unset($row[$column]);
        }

        $column = match ($tab) {
            'Publikasi' => 'R',
            'HKI' => 'O',
            'Aktivitas' => 'Q',
            default => null,
        };
        if ($column) {
            $row[$column] = self::participants($row[$column] ?? null);
        }
        if ($tab === 'Aktivitas') {
            $notes = $row['K'] ?? null;
            // Names embedded in an import note remain available as participants.
            if (preg_match('/Ketua tim\s*:?\s*([^·\r\n]+)/iu', $notes ?? '', $match)) {
                $row['Q'] = self::merge($row['Q'] ?? null, 'Ketua tim: ' . trim($match[1]));
            }
            $row['K'] = self::description($notes);
        }

        return $row;
    }

    public static function description(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (! preg_match(self::INTERNAL, $value)) {
            return $value;
        }
        // Keep an activity topic when it follows the administrative funding note.
        if (preg_match('/Topik(?: yang sebelumnya ditulis di Subjenis)?\s*:\s*(.+)$/iu', $value, $match)) {
            return 'Topik: ' . trim($match[1]);
        }

        return null;
    }

    public static function participants(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        if (! preg_match(self::INTERNAL, $value)) {
            return $value;
        }
        $kept = [];
        if (preg_match('/Daftar (?:inventor|pencipta)[^:]*:\s*(.+?)(?:\.\s*(?:Perlu|Sumber)|$)/iu', $value, $match)) {
            $kept[] = rtrim(trim($match[1]), '.');
        }
        foreach (preg_split('/[;·\r\n]+/u', $value) as $part) {
            $part = trim($part);
            $part = preg_replace('/^\s*(?:Anggota tim sesuai sumber|Dosen lain|Anggota lain)\s*:\s*/iu', '', $part);
            $part = preg_replace('/\s*[\[(]?\s*(?:Sumber\s*:|Skema\s*:|Catatan internal\s*:).*$/iu', '', $part);
            $part = preg_replace('/\.\s*Kolom penulis.*$/iu', '', $part);
            if (trim($part) !== '' && ! preg_match(self::INTERNAL, $part)) {
                $kept[] = trim($part);
            }
        }

        return $kept ? implode('; ', array_unique($kept)) : null;
    }

    public static function merge(?string $existing, ?string $incoming): ?string
    {
        if (! $existing) {
            return $incoming;
        }
        if (! $incoming || str_contains($existing, $incoming)) {
            return $existing;
        }

        return $existing . '; ' . $incoming;
    }
}
