<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;

class AttendanceMonthlyExport implements FromArray, ShouldAutoSize, WithHeadings, WithStrictNullComparison, WithTitle
{
    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private array $rows,
        private string $title = 'Rekap Absensi Bulanan',
    ) {}

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['Pegawai', 'Tepat Waktu', 'Terlambat', 'Total Hadir', 'Izin', 'Sakit', 'Cuti', 'Total Hari'];
    }

    public function title(): string
    {
        return substr($this->title, 0, 31);
    }
}
