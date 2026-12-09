@extends('layouts.dashboard')
@section('title', 'Tinjau Karya Siswa')

@section('dashboard-content')
<a href="{{ route('admin.karya-siswa.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-on-surface-variant hover:text-math-teal">
    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
    Kembali ke Daftar Karya
</a>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
        <h1 class="font-headline text-2xl font-bold text-navy-deep">Tinjau Karya</h1>
        <p class="text-on-surface-variant text-sm">Periksa isi karya dengan teliti sebelum menyetujui atau menolak.</p>
    </div>
    @php
        $statusLabel = match ($work->status) {
            $approvedValue => ['Disetujui', 'bg-status-success/10 text-status-success'],
            $pendingValue => ['Menunggu', 'bg-status-warning/20 text-on-surface'],
            default => ['Ditolak', 'bg-error-container text-status-error'],
        };
    @endphp
    <span class="self-start md:self-auto text-xs font-bold px-3 py-1.5 rounded-full {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
</div>

@if (session('status'))
<div class="p-3 bg-status-success/10 text-status-success rounded-md text-sm">{{ session('status') }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

    {{-- Karya --}}
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden">
        <div class="bg-surface-container flex items-center justify-center min-h-[320px]">
            @if ($work->file_type === 'image')
                <img src="{{ asset('storage/' . $work->file_path) }}" alt="Karya {{ $work->student_name }}"
                     class="max-h-[70vh] w-auto max-w-full object-contain">
            @elseif ($work->file_type === 'video')
                <video src="{{ asset('storage/' . $work->file_path) }}" controls class="w-full max-h-[70vh]"></video>
            @else
                <embed src="{{ asset('storage/' . $work->file_path) }}" type="application/pdf" class="w-full h-[70vh]">
            @endif
        </div>
        <div class="p-3 border-t border-outline-variant/40 text-right">
            <a href="{{ asset('storage/' . $work->file_path) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1 text-xs font-bold text-math-teal">
                <span class="material-symbols-outlined text-[16px]">open_in_new</span> Buka berkas di tab baru
            </a>
        </div>
    </div>

    {{-- Keterangan + keputusan --}}
    <div class="space-y-4">
        <div class="bg-white rounded-xl shadow-sm border border-outline-variant/30 p-5 space-y-3">
            <div>
                <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Pengunggah</p>
                <p class="font-bold text-navy-deep flex items-center gap-1.5">
                    {{ $work->student_name }}
                    @if ($work->actor_type === 'teacher')
                        <span class="bg-navy-deep text-white text-[9px] px-1.5 py-0.5 rounded-full">Guru</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Diunggah</p>
                <p class="text-sm text-on-surface">{{ $work->created_at->translatedFormat('d F Y, H:i') }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Jenis berkas</p>
                <p class="text-sm text-on-surface">{{ $work->file_type === 'image' ? 'Gambar' : ($work->file_type === 'video' ? 'Video' : 'PDF') }}</p>
            </div>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-on-surface-variant">Deskripsi</p>
                <p class="text-sm text-on-surface whitespace-pre-line">{{ $work->description ?: 'Tidak ada deskripsi.' }}</p>
            </div>
            @if ($reportCount > 0)
            <div class="p-3 bg-error-container/40 rounded-lg text-xs text-status-error font-bold flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">flag</span>
                {{ $reportCount }} laporan masuk untuk karya ini
            </div>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-outline-variant/30 p-5 space-y-3">
            <p class="text-sm font-bold text-navy-deep">Keputusan</p>

            @if ($work->status !== $approvedValue)
            <form method="POST" action="{{ route('admin.karya-siswa.approve-review', $work) }}">
                @csrf
                <button class="w-full flex items-center justify-center gap-2 bg-status-success text-white py-3 rounded-md font-bold hover:brightness-110">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span> Setujui dan Tampilkan
                </button>
            </form>
            @endif

            <form method="POST" action="{{ route('admin.karya-siswa.reject-review', $work) }}"
                  onsubmit="return confirm('Tolak karya ini? Karya tidak akan tampil di galeri.')">
                @csrf
                <button class="w-full flex items-center justify-center gap-2 bg-status-error text-white py-3 rounded-md font-bold hover:brightness-110">
                    <span class="material-symbols-outlined text-[18px]">cancel</span> Tolak
                </button>
            </form>

            @if ($nextPending)
            <a href="{{ route('admin.karya-siswa.preview', $nextPending) }}"
               class="w-full flex items-center justify-center gap-1 text-xs font-bold text-on-surface-variant hover:text-math-teal pt-1">
                Lewati, tinjau karya menunggu berikutnya
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </a>
            @endif
        </div>
    </div>
</div>
@endsection