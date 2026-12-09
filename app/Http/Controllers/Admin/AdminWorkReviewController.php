<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\StudentWork;
use Illuminate\Http\Request;

class AdminWorkReviewController extends Controller
{
    // Sesuaikan bila nilai status di database berbeda
    private const PENDING = 'pending';
    private const APPROVED = 'approved';
    private const REJECTED = 'rejected';

    protected function nav(): array
    {
        return [
            'navItems' => \App\Support\AdminNav::items(),
            'guard' => 'admin',
            'panelTitle' => 'Panel Admin',
        ];
    }

    public function show(StudentWork $work)
    {
        $reportCount = Report::where('reportable_type', StudentWork::class)
            ->where('reportable_id', $work->id)->count();

        $nextPending = StudentWork::where('status', self::PENDING)
            ->where('id', '!=', $work->id)
            ->orderBy('id')->first();

        return view('admin.karya-siswa.preview', [
            'work' => $work,
            'reportCount' => $reportCount,
            'nextPending' => $nextPending,
            'pendingValue' => self::PENDING,
            'approvedValue' => self::APPROVED,
        ] + $this->nav());
    }

    public function approve(StudentWork $work)
    {
        $work->update(['status' => self::APPROVED]);

        return $this->afterDecision("Karya {$work->student_name} disetujui dan kini tampil di galeri.");
    }

    public function reject(StudentWork $work)
    {
        $work->update(['status' => self::REJECTED]);

        return $this->afterDecision("Karya {$work->student_name} ditolak dan tidak tampil di galeri.");
    }

    /** Setelah memutuskan, lanjut ke karya menunggu berikutnya bila ada. */
    protected function afterDecision(string $message)
    {
        $next = StudentWork::where('status', self::PENDING)->orderBy('id')->first();

        if ($next) {
            return redirect()->route('admin.karya-siswa.preview', $next)
                ->with('status', $message . ' Berikut karya menunggu berikutnya.');
        }

        return redirect()->route('admin.karya-siswa.index')
            ->with('status', $message . ' Tidak ada karya yang menunggu lagi.');
    }
}