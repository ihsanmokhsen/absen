<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSubmission;
use App\Models\Employee;
use App\Support\AttendanceMeta;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ApelReportController extends Controller
{
    /**
     * Singkatan bidang sesuai lembar laporan apel pagi.
     */
    private const SHORT_BIDANG = [
        'SEKRETARIAT' => 'SEK',
        'PENDAPATAN 1' => 'PENDA I',
        'PENDAPATAN 2' => 'PENDA II',
        'ASET 1' => 'ASET I',
        'ASET 2' => 'ASET II',
    ];

    /**
     * Label status sesuai lembar laporan apel pagi, urut seperti di kertas.
     */
    private const SHORT_STATUS = [
        'CUTI' => 'CUTI',
        'IZIN_PAGI' => 'IJIN',
        'SAKIT' => 'SAKIT',
        'TUGAS' => 'TUGAS',
        'TUBEL' => 'TUBEL',
        'TERLAMBAT' => 'TL',
    ];

    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = AttendanceMeta::viewDate($request, $validated['date'] ?? null);
        $submissions = AttendanceSubmission::query()
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('bidang');
        $records = AttendanceRecord::query()
            ->with('employee')
            ->whereDate('attendance_date', $date)
            ->get();
        $recordedIds = $records->pluck('employee_id');
        $unrecordedActive = Employee::active()
            ->whereNotIn('id', $recordedIds)
            ->get()
            ->groupBy('bidang');
        $recordsByBidang = $records->groupBy(fn (AttendanceRecord $record) => $record->employee->bidang);
        $missingBidang = AttendanceMeta::missingBidang($date);

        $sections = collect(AttendanceMeta::bidang())->map(function (string $bidang) use ($submissions, $recordsByBidang, $unrecordedActive, $missingBidang) {
            /** @var Collection<int, AttendanceRecord> $bidangRecords */
            $bidangRecords = $recordsByBidang->get($bidang, collect());
            // Bidang tanpa pegawai aktif tidak wajib submit, jadi dianggap sudah lengkap.
            $submitted = $submissions->has($bidang) || ! in_array($bidang, $missingBidang, true);
            // Bidang yang belum submit: pegawai aktif yang belum tercatat tetap dihitung di Jumlah.
            $pending = $submitted ? 0 : $unrecordedActive->get($bidang, collect())->count();

            return $this->section(
                self::SHORT_BIDANG[$bidang] ?? $bidang,
                $bidangRecords,
                $bidangRecords->count() + $pending,
                $submitted,
            );
        });

        $total = $this->section(
            'JUMLAH',
            $records,
            $sections->sum('jumlah'),
            $missingBidang === [],
        );

        return view('recap.apel', [
            'date' => $date,
            'formattedDate' => AttendanceMeta::formatDate($date),
            'sections' => $sections,
            'total' => $total,
            'statusLabels' => self::SHORT_STATUS,
            'missingBidang' => $missingBidang,
        ]);
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array{label: string, jumlah: int, hadir: int, kurang: int, submitted: bool, counts: array<string, int>, names: array<string, list<string>>}
     */
    private function section(string $label, Collection $records, int $jumlah, bool $submitted): array
    {
        $counts = [];
        $names = [];

        foreach (array_keys(self::SHORT_STATUS) as $status) {
            $statusRecords = $records->where('status', $status);
            $counts[$status] = $statusRecords->count();
            $names[$status] = $statusRecords
                ->map(fn (AttendanceRecord $record) => $record->employee->nameParts()['name'])
                ->sort()
                ->values()
                ->all();
        }

        $hadir = $records->where('status', 'HADIR')->count();

        return [
            'label' => $label,
            'jumlah' => $jumlah,
            'hadir' => $hadir,
            'kurang' => max($jumlah - $hadir, 0),
            'submitted' => $submitted,
            'counts' => $counts,
            'names' => $names,
        ];
    }
}
