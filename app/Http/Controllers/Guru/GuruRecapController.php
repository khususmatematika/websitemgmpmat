<?php
namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AsasScore;
use App\Models\PreviousSemesterGrade;
use App\Models\RecapExtra;
use App\Models\RecapWeight;
use App\Models\SchoolClass;
use App\Services\GradeCalculator;
use App\Support\CompetencyDescription;
use App\Support\SemesterHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GuruRecapController extends Controller
{
    protected function nav(): array
    {
        return [
            'navItems' => \App\Support\GuruNav::items(),
            'guard' => 'guru',
            'panelTitle' => 'Panel Guru',
        ];
    }

    protected function authorizeClass(SchoolClass $kelas): void
    {
        $teacherId = Auth::guard('guru')->id();
        $ok = SchoolClass::taughtBy($teacherId, true)->whereKey($kelas->id)->exists();
        abort_unless($ok, 403, 'Anda tidak mengajar kelas ini.');
    }

    protected function period(Request $request): ?AcademicYear
    {
        if ($request->filled('periode')) {
            $p = AcademicYear::find($request->periode);
            if ($p) return $p;
        }
        return AcademicYear::active();
    }

    /** Nilai semester lalu untuk daftar siswa: [student_id => [semester_number => score]] */
    protected function previousGrades(SchoolClass $kelas, array $studentIds, array $semesters)
    {
        if (empty($semesters)) {
            return collect();
        }

        return PreviousSemesterGrade::whereIn('student_id', $studentIds)
            ->where('track', SemesterHelper::track($kelas))
            ->whereIn('semester_number', $semesters)
            ->get()
            ->groupBy('student_id')
            ->map(fn($g) => $g->pluck('score', 'semester_number'));
    }

    public function index()
    {
        $teacherId = Auth::guard('guru')->id();
        $classes = SchoolClass::taughtBy($teacherId, true)
            ->withCount('students')->orderBy('name')->get();

        return view('guru.rekap.index', ['classes' => $classes] + $this->nav());
    }

    public function show(Request $request, SchoolClass $kelas)
    {
        $this->authorizeClass($kelas);

        $period = $this->period($request);
        abort_unless($period, 422, 'Belum ada tahun ajaran aktif. Hubungi Admin.');

        $recap = GradeCalculator::classRecap($kelas, null, $period->id);

        $current = SemesterHelper::number($kelas->jenjang, $period->semester);
        $semesters = SemesterHelper::previousSemesters($kelas, $current);
        $prev = $this->previousGrades($kelas, collect($recap['rows'])->pluck('student_id')->all(), $semesters);

        return view('guru.rekap.show', [
            'kelas' => $kelas,
            'recap' => $recap,
            'period' => $period,
            'periods' => AcademicYear::orderByDesc('start_date')->orderByDesc('id')->get(),
            'isReadOnly' => $period->id !== AcademicYear::activeId(),
            'current' => $current,
            'semesters' => $semesters,
            'prev' => $prev,
            'isAdvanced' => SemesterHelper::isAdvanced($kelas),
        ] + $this->nav());
    }

    public function save(Request $request, SchoolClass $kelas)
    {
        $this->authorizeClass($kelas);

        $active = AcademicYear::active();
        abort_unless($active, 422, 'Belum ada tahun ajaran aktif. Hubungi Admin.');

        $request->validate([
            'topic_weights' => 'nullable|array',
            'topic_weights.*' => 'nullable|numeric|min:0|max:1000',
            'asas_weight' => 'nullable|numeric|min:0|max:1000',
            'asas' => 'nullable|array',
            'asas.*' => 'nullable|numeric|min:0|max:100',
            'extra' => 'nullable|array',
            'extra.*' => 'nullable|numeric|min:0|max:100',
            'prev' => 'nullable|array',
            'prev.*.*' => 'nullable|numeric|min:0|max:100',
        ]);

        foreach ($request->input('topic_weights', []) as $topicId => $w) {
            RecapWeight::updateOrCreate(
                ['academic_year_id' => $active->id, 'class_id' => $kelas->id, 'material_topic_id' => $topicId],
                ['weight' => $w === null || $w === '' ? 1 : $w]
            );
        }

        RecapWeight::updateOrCreate(
            ['academic_year_id' => $active->id, 'class_id' => $kelas->id, 'material_topic_id' => null],
            ['weight' => $request->input('asas_weight') ?: 0]
        );

        foreach ($request->input('asas', []) as $studentId => $score) {
            if ($score === null || $score === '') {
                AsasScore::where('academic_year_id', $active->id)
                    ->where('class_id', $kelas->id)->where('student_id', $studentId)->delete();
                continue;
            }
            AsasScore::updateOrCreate(
                ['academic_year_id' => $active->id, 'class_id' => $kelas->id, 'student_id' => $studentId],
                ['score' => (int) round((float) $score)]
            );
        }

        foreach ($request->input('extra', []) as $studentId => $points) {
            $points = ($points === null || $points === '') ? 0 : (int) round((float) $points);

            if ($points <= 0) {
                RecapExtra::where('academic_year_id', $active->id)
                    ->where('class_id', $kelas->id)->where('student_id', $studentId)->delete();
                continue;
            }
            RecapExtra::updateOrCreate(
                ['academic_year_id' => $active->id, 'class_id' => $kelas->id, 'student_id' => $studentId],
                ['points' => $points]
            );
        }

        // Nilai semester lalu (kolom riwayat di rekap)
        $track = SemesterHelper::track($kelas);
        $allowed = SemesterHelper::previousSemesters($kelas, SemesterHelper::number($kelas->jenjang, $active->semester));
        $classStudents = $kelas->students()->pluck('students.id')->map(fn($v) => (int) $v)->all();

        foreach ($request->input('prev', []) as $studentId => $bySemester) {
            if (!in_array((int) $studentId, $classStudents, true)) {
                continue;
            }

            foreach ($bySemester as $semNo => $score) {
                $semNo = (int) $semNo;
                if (!in_array($semNo, $allowed, true)) {
                    continue;
                }

                if ($score === null || $score === '') {
                    PreviousSemesterGrade::where('student_id', $studentId)
                        ->where('track', $track)->where('semester_number', $semNo)->delete();
                    continue;
                }

                PreviousSemesterGrade::updateOrCreate(
                    ['student_id' => $studentId, 'track' => $track, 'semester_number' => $semNo],
                    ['score' => (int) round((float) $score)]
                );
            }
        }

        return redirect()->route('guru.rekap.show', $kelas)->with('status', 'Bobot, nilai ASAS, tambahan, dan nilai semester lalu berhasil disimpan.');
    }

    public function export(Request $request, SchoolClass $kelas)
    {
        $this->authorizeClass($kelas);

        $period = $this->period($request);
        abort_unless($period, 422, 'Belum ada tahun ajaran aktif.');

        $recap = GradeCalculator::classRecap($kelas, null, $period->id);

        $current = SemesterHelper::number($kelas->jenjang, $period->semester);
        $semesters = SemesterHelper::previousSemesters($kelas, $current);
        $prev = $this->previousGrades($kelas, collect($recap['rows'])->pluck('student_id')->all(), $semesters);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap');

        $col = 1;
        $sheet->setCellValue([$col++, 1], 'Nama Siswa');
        foreach ($semesters as $sem) {
            $sheet->setCellValue([$col++, 1], 'Semester ' . $sem);
        }
        foreach ($recap['topics'] as $t) {
            $sheet->setCellValue([$col++, 1], $t->title . ' (bobot ' . $recap['topicWeights'][$t->id] . ')');
        }
        $sheet->setCellValue([$col++, 1], 'Rata-rata Materi');
        $sheet->setCellValue([$col++, 1], 'ASAS (bobot ' . $recap['asasWeight'] . ')');
        $sheet->setCellValue([$col++, 1], 'Tambahan Pasca ASAS');
        $sheet->setCellValue([$col++, 1], 'Nilai Akhir' . ($current ? ' (Semester ' . $current . ')' : ''));
        $sheet->setCellValue([$col++, 1], 'Selisih dari Semester Lalu');
        $descCol = $col;
        $sheet->setCellValue([$descCol, 1], 'Deskripsi Capaian');

        $r = 2;
        foreach ($recap['rows'] as $row) {
            $col = 1;
            $sheet->setCellValue([$col++, $r], $row['name']);

            $lastPrev = null;
            foreach ($semesters as $sem) {
                $v = $prev[$row['student_id']][$sem] ?? null;
                if ($v !== null) $lastPrev = (int) $v;
                $sheet->setCellValue([$col++, $r], $v ?? '-');
            }

            foreach ($recap['topics'] as $t) {
                $sheet->setCellValue([$col++, $r], $row['finals'][$t->id] ?? '-');
            }
            $sheet->setCellValue([$col++, $r], $row['materi_avg'] ?? '-');
            $sheet->setCellValue([$col++, $r], $row['asas'] ?? '-');
            $sheet->setCellValue([$col++, $r], $row['extra'] > 0 ? $row['extra'] : 0);
            $sheet->setCellValue([$col++, $r], $row['final'] ?? '-');
            $sheet->setCellValue([$col++, $r], ($row['final'] !== null && $lastPrev !== null) ? $row['final'] - $lastPrev : '-');

            $sheet->setCellValue([$descCol, $r], CompetencyDescription::build($row['finals'], $recap['topics']));
            $sheet->getStyle([$descCol, $r])->getAlignment()->setWrapText(true)->setVertical('top');

            $r++;
        }

        // Kolom deskripsi dilebarkan agar kalimatnya terbaca
        $sheet->getColumnDimensionByColumn($descCol)->setWidth(70);
        $sheet->getColumnDimensionByColumn(1)->setWidth(32);
        $sheet->getStyle([$descCol, 1])->getAlignment()->setWrapText(true);

        $filename = 'Rekap-Nilai-' . str_replace([' ', '/'], '-', $kelas->name . '-' . $period->name . '-' . $period->semester) . '.xlsx';
        $tempPath = storage_path('app/temp-' . $filename);
        (new Xlsx($spreadsheet))->save($tempPath);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }
}