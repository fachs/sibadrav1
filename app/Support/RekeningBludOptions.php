<?php

namespace App\Support;

use App\Models\RekeningBlud;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RekeningBludOptions
{
    public static function optionsForUnit(?int $unitBludId): array
    {
        $asal = [];
        $tujuan = [];

        if ($unitBludId && Schema::hasTable('rekening_bluds')) {
            $records = RekeningBlud::where('unit_blud_id', $unitBludId)->orderBy('id')->get();
            foreach ($records as $rek) {
                $opt = [
                    'value' => 'id:' . $rek->id,
                    'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                    'jenis' => $rek->jenis,
                ];
                if ($rek->jenis === RekeningBlud::JENIS_PENGELUARAN) {
                    $tujuan[] = $opt;
                } else {
                    $asal[] = $opt;
                }
            }

            if (empty($asal)) {
                foreach ($records as $rek) {
                    $asal[] = [
                        'value' => 'id:' . $rek->id,
                        'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                        'jenis' => $rek->jenis,
                    ];
                }
            }

            if (empty($tujuan)) {
                foreach ($records as $rek) {
                    $tujuan[] = [
                        'value' => 'id:' . $rek->id,
                        'label' => $rek->jenis . ' — ' . $rek->nama_bank . ' (' . $rek->nomor_rekening . ')',
                        'jenis' => $rek->jenis,
                    ];
                }
            }
        }

        if (empty($asal)) {
            $asal = [
                ['value' => 'jenis:' . RekeningBlud::JENIS_BLUD, 'label' => RekeningBlud::JENIS_BLUD, 'jenis' => RekeningBlud::JENIS_BLUD],
                ['value' => 'jenis:' . RekeningBlud::JENIS_PENERIMAAN, 'label' => RekeningBlud::JENIS_PENERIMAAN, 'jenis' => RekeningBlud::JENIS_PENERIMAAN],
            ];
        }

        if (empty($tujuan)) {
            $tujuan = [
                ['value' => 'jenis:' . RekeningBlud::JENIS_PENGELUARAN, 'label' => RekeningBlud::JENIS_PENGELUARAN, 'jenis' => RekeningBlud::JENIS_PENGELUARAN],
            ];
        }

        return [$asal, $tujuan];
    }

    public static function resolve(string $rawValue, int $unitBludId, string $field): array
    {
        if (str_starts_with($rawValue, 'id:') && Schema::hasTable('rekening_bluds')) {
            $id = (int) substr($rawValue, 3);
            $rek = RekeningBlud::where('unit_blud_id', $unitBludId)->find($id);
            if (!$rek) {
                throw ValidationException::withMessages([$field => 'Rekening tidak ditemukan untuk unit BLUD ini.']);
            }

            return [$rek->id, $rek->jenis . ' — ' . $rek->nama_bank, $rek->nomor_rekening];
        }

        if (str_starts_with($rawValue, 'jenis:')) {
            $jenis = trim(substr($rawValue, 6));
            if (!in_array($jenis, RekeningBlud::JENIS_LIST, true)) {
                throw ValidationException::withMessages([$field => 'Pilihan rekening tidak valid.']);
            }

            return [null, $jenis, '-'];
        }

        throw ValidationException::withMessages([$field => 'Pilih rekening yang valid.']);
    }

    public static function normalizeMoney($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        $str = preg_replace('/\s+/', '', $str);

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $str)) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } elseif (str_contains($str, ',') && !str_contains($str, '.')) {
            $str = str_replace(',', '.', $str);
        }

        return $str;
    }

    public static function romanMonth(string $date): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $month = Carbon::parse($date)->month;

        return $romans[$month] ?? 'I';
    }
}
