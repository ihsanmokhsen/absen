<?php

namespace App\Support;

use App\Models\AttendanceSubmission;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AttendanceMeta
{
    public const BIDANG = [
        'SEKRETARIAT',
        'PENDAPATAN 1',
        'PENDAPATAN 2',
        'ASET 1',
        'ASET 2',
    ];

    public const STATUSES = [
        'HADIR' => 'Hadir',
        'IZIN_PAGI' => 'Izin',
        'SAKIT' => 'Sakit',
        'TUGAS' => 'Tugas',
        'TUBEL' => 'Tubel',
        'CUTI' => 'Cuti',
        'TERLAMBAT' => 'Tanpa Berita',
    ];

    public const ABSENCE_STATUSES = [
        'CUTI',
        'IZIN_PAGI',
        'SAKIT',
        'TUGAS',
        'TUBEL',
        'TERLAMBAT',
    ];

    /**
     * @return list<string>
     */
    public static function bidang(): array
    {
        return self::BIDANG;
    }

    /**
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return self::STATUSES;
    }

    /**
     * @return list<string>
     */
    public static function statusKeys(): array
    {
        return array_keys(self::STATUSES);
    }

    /**
     * @return list<string>
     */
    public static function absenceStatusKeys(): array
    {
        return self::ABSENCE_STATUSES;
    }

    /**
     * Aturan validasi tanggal input absensi: tidak boleh melebihi hari ini.
     */
    public static function notFutureRule(): string
    {
        return 'before_or_equal:'.self::defaultDate();
    }

    /**
     * Bidang yang wajib submit agar satu tanggal dianggap lengkap: hanya bidang yang
     * punya pegawai aktif. Bidang tanpa pegawai aktif tidak menghambat kelengkapan.
     *
     * @return list<string>
     */
    public static function requiredBidang(): array
    {
        $withEmployees = Employee::active()->distinct()->pluck('bidang')->all();

        return array_values(array_intersect(self::BIDANG, $withEmployees));
    }

    /**
     * Bidang wajib yang belum submit pada tanggal tertentu.
     *
     * @return list<string>
     */
    public static function missingBidang(string $date): array
    {
        $submitted = AttendanceSubmission::query()
            ->whereDate('attendance_date', $date)
            ->pluck('bidang')
            ->all();

        return array_values(array_diff(self::requiredBidang(), $submitted));
    }

    /**
     * Peringatan untuk tanggal yang sudah lewat tetapi belum lengkap: data seperti itu
     * akan dihapus otomatis oleh attendance:purge-incomplete pukul 00:05.
     *
     * @return list<string> bidang yang belum submit, kosong jika tidak perlu peringatan
     */
    public static function pastIncompleteBidang(string $date): array
    {
        if ($date >= self::defaultDate()) {
            return [];
        }

        return self::missingBidang($date);
    }

    public static function defaultDate(): string
    {
        return CarbonImmutable::now(config('app.timezone'))->toDateString();
    }

    public static function normalizeDate(?string $date): string
    {
        if (! $date) {
            return self::defaultDate();
        }

        return CarbonImmutable::parse($date, config('app.timezone'))->toDateString();
    }

    public static function resolveActiveDate(Request $request, ?string $date = null): string
    {
        if ($date) {
            $activeDate = self::normalizeDate($date);
            $request->session()->put('active_attendance_date', $activeDate);

            return $activeDate;
        }

        return self::normalizeDate($request->session()->get('active_attendance_date'));
    }

    /**
     * Tanggal untuk halaman yang hanya melihat data (rekap, status submit).
     * Tanggal dari URL dipakai di halaman itu saja dan tidak mengganti tanggal aktif
     * di Dashboard / Input Absensi, supaya absensi tidak tersimpan ke tanggal yang salah.
     */
    public static function viewDate(Request $request, ?string $date = null): string
    {
        return self::normalizeDate($date ?: $request->session()->get('active_attendance_date'));
    }

    public static function formatDate(?string $date): string
    {
        return CarbonImmutable::parse(self::normalizeDate($date), config('app.timezone'))
            ->locale('id')
            ->translatedFormat('l, d F Y');
    }
}
