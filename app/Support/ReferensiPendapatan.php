<?php

namespace App\Support;

class ReferensiPendapatan
{
    public const KLASIFIKASI = [
        '4.1' => 'JASA LAYANAN',
        '4.2' => 'HIBAH',
        '4.3' => 'HASIL KERJASAMA',
        '4.4' => 'APBD',
        '4.5' => 'LAIN-LAIN PENDAPATAN BLUD YANG SAH',
    ];

    public const KLASIFIKASI_CODES = [
        'jasa_layanan' => [
            '4.1.02.01.001.00001',
            '4.1.02.01.004.00001',
            '4.1.02.01.006.00001',
            '4.1.02.02.001.00001',
            '4.1.04.16.002.00001',
            '4.1.02.01.01.0001',
            '4.1.02.01.04.0001',
            '4.1.02.01.06.0001',
            '4.1.02.02.01.0001',
            '4.1.04.16.02.0001',
        ],
        'hibah' => [
            '4.1.04.16.003.00001',
            '4.1.04.16.003.00002',
        ],
        'hasil_kerjasama' => [
            '4.1.04.16.004.00001',
        ],
        'apbd' => [
            '4.1.04.16.005.00001',
        ],
        'lain_lain' => [
            '4.1.04.16.006.00001',
            '4.1.04.16.006.00002',
            '4.1.04.16.006.00005',
        ],
    ];

    public static function classifyCode(string $kodeRek): ?string
    {
        $kode = trim($kodeRek);
        foreach (self::KLASIFIKASI_CODES as $category => $codes) {
            if (in_array($kode, $codes, true)) {
                return $category;
            }
        }

        if (str_starts_with($kode, '4.2.')) {
            return 'hibah';
        }
        if (str_starts_with($kode, '4.3.')) {
            return 'hasil_kerjasama';
        }
        if (str_starts_with($kode, '4.4.')) {
            return 'apbd';
        }
        if (str_starts_with($kode, '4.5.')) {
            return 'lain_lain';
        }
        if (str_starts_with($kode, '4.1.')) {
            return 'jasa_layanan';
        }

        return null;
    }

    public static function matchesClassification(string $kodeRek, string $klasKey, ?string $prefix = null): bool
    {
        $normalizedKey = match ($klasKey) {
            'kerjasama' => 'hasil_kerjasama',
            'lain_lain_pendapatan_blud_yang_sah' => 'lain_lain',
            default => $klasKey,
        };

        $classified = self::classifyCode($kodeRek);
        if ($classified !== null) {
            return $classified === $normalizedKey;
        }

        return $prefix !== null && $prefix !== '' && str_starts_with(trim($kodeRek), $prefix);
    }

    private array $rekening;

    public function __construct(?array $rekening = null)
    {
        $this->rekening = $rekening ?? array_merge(
            json_decode(file_get_contents(resource_path('data/referensi-pendapatan.json')), true, 512, JSON_THROW_ON_ERROR)['rekening'],
            json_decode(file_get_contents(resource_path('data/referensi-pendapatan-tambahan.json')), true, 512, JSON_THROW_ON_ERROR)
        );
    }

    public function all(): array
    {
        return $this->rekening;
    }

    /** @return array<int, array<string, mixed>> */
    public function pendapatanRekening(): array
    {
        return array_values(array_filter(
            $this->rekening,
            fn (array $item): bool => str_starts_with((string) ($item['kode_rek'] ?? ''), '4.1.')
        ));
    }

    public function codes(): array
    {
        return array_column($this->rekening, 'kode_rek');
    }

    public function rekening(string $kode): ?array
    {
        foreach ($this->rekening as $rekening) {
            if ($rekening['kode_rek'] === $kode) {
                return $rekening;
            }
        }

        return null;
    }

    public function pelayanan(string $kode, string $uraian): ?array
    {
        foreach ($this->rekening($kode)['pelayanan'] ?? [] as $pelayanan) {
            if ($pelayanan['uraian'] === $uraian) {
                return $pelayanan;
            }
        }

        return null;
    }
}
