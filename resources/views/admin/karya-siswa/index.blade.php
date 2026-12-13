@extends('layouts.dashboard')
@section('title', 'Moderasi Karya Siswa')

@section('dashboard-content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <h1 class="font-headline text-2xl font-bold text-navy-deep">Moderasi Karya Siswa</h1>
    <div class="flex gap-2">
        <a href="{{ route('admin.karya-siswa.index', ['status' => 'pending']) }}"
           class="px-4 py-2 rounded-md text-sm font-bold {{ $status == 'pending' ? 'bg-status-warning text-navy-deep' : 'bg-surface-container text-on-surface-variant' }}">
            Menunggu
        </a>
        <a href="{{ route('admin.karya-siswa.index', ['status' => 'approved']) }}"
           class="px-4 py-2 rounded-md text-sm font-bold {{ $status == 'approved' ? 'bg-status-success text-white' : 'bg-surface-container text-on-surface-variant' }}">
            Disetujui
        </a>
        <a href="{{ route('admin.karya-siswa.index', ['status' => 'rejected']) }}"
           class="px-4 py-2 rounded-md text-sm font-bold {{ $status == 'rejected' ? 'bg-status-error text-white' : 'bg-surface-container text-on-surface-variant' }}">
            Ditolak
        </a>
    </div>
</div>

@if (session('status'))
<div class="p-3 bg-status-success/10 text-status-success rounded-md text-sm">{{ session('status') }}</div>
@endif

{{-- Pencarian dan pengurutan --}}
<div class="bg-white rounded-xl border border-outline-variant/30 p-3 flex flex-col md:flex-row md:items-center gap-3">
    <div class="relative flex-1">
        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
        <input type="text" id="work-search" placeholder="Cari nama, kelas, atau deskripsi..."
               class="w-full pl-10 rounded-md border-outline-variant text-sm">
    </div>

    <div class="flex items-center gap-2 flex-wrap">
        <span class="text-xs font-bold text-on-surface-variant">Urutkan:</span>
        <button type="button" data-sort="time" class="sort-btn px-3 py-2 rounded-md text-xs font-bold border border-outline-variant text-on-surface-variant flex items-center gap-1">
            Waktu <span class="material-symbols-outlined text-[16px] sort-icon">arrow_downward</span>
        </button>
        <button type="button" data-sort="name" class="sort-btn px-3 py-2 rounded-md text-xs font-bold border border-outline-variant text-on-surface-variant flex items-center gap-1">
            Nama <span class="material-symbols-outlined text-[16px] sort-icon">arrow_downward</span>
        </button>
        <button type="button" data-sort="class" class="sort-btn px-3 py-2 rounded-md text-xs font-bold border border-outline-variant text-on-surface-variant flex items-center gap-1">
            Kelas <span class="material-symbols-outlined text-[16px] sort-icon">arrow_downward</span>
        </button>
    </div>
</div>

<p class="text-xs text-on-surface-variant -mt-3" id="work-count"></p>

<div id="work-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse ($works as $work)
    @php
        $attrs = $work->getAttributes();
        $className = $attrs['class_name'] ?? ($attrs['kelas'] ?? '');
    @endphp
    <div class="work-card bg-white rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden"
         data-time="{{ $work->created_at->timestamp }}"
         data-name="{{ \Illuminate\Support\Str::lower($work->student_name) }}"
         data-class="{{ \Illuminate\Support\Str::lower($className) }}"
         data-search="{{ \Illuminate\Support\Str::lower($work->student_name . ' ' . $className . ' ' . $work->description) }}">
        <a href="{{ route('admin.karya-siswa.preview', $work) }}" class="block aspect-video bg-surface-container relative group">
            @if ($work->file_type === 'image')
                <img src="{{ asset('storage/'.$work->file_path) }}" class="w-full h-full object-cover">
            @elseif ($work->file_type === 'video')
                <video src="{{ asset('storage/'.$work->file_path) }}" class="w-full h-full object-cover"></video>
                <span class="absolute inset-0 flex items-center justify-center bg-black/20">
                    <span class="material-symbols-outlined text-white text-5xl">play_circle</span>
                </span>
            @else
                <div class="w-full h-full flex items-center justify-center">
                    <span class="material-symbols-outlined text-error text-5xl">picture_as_pdf</span>
                </div>
            @endif
            <span class="absolute inset-0 bg-navy-deep/0 group-hover:bg-navy-deep/30 transition-colors flex items-center justify-center">
                <span class="opacity-0 group-hover:opacity-100 transition-opacity bg-white text-navy-deep text-xs font-bold px-3 py-1.5 rounded-full">Tinjau</span>
            </span>
        </a>
        <div class="p-4">
            <p class="font-bold text-navy-deep">
                {{ $work->student_name }}
                @if ($className)
                    <span class="ml-1 text-[10px] bg-primary/10 text-primary px-2 py-0.5 rounded-full font-bold">{{ $className }}</span>
                @endif
            </p>
            @if ($work->description)
                <p class="text-sm text-on-surface-variant mt-1">{{ Str::limit($work->description, 100) }}</p>
            @endif
            <p class="text-xs text-on-surface-variant mt-2">{{ $work->created_at->format('d M Y H:i') }} &middot; {{ $work->likes_count }} suka</p>

            <a href="{{ route('admin.karya-siswa.preview', $work) }}"
               class="mt-3 w-full flex items-center justify-center gap-1.5 border border-math-teal text-math-teal text-sm font-bold py-2 rounded-md hover:bg-math-teal/5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">visibility</span> Tinjau Karya
            </a>

            @if ($status === 'pending')
            <div class="flex gap-2 mt-2">
                <form action="{{ route('admin.karya-siswa.approve', $work) }}" method="POST" class="flex-1">
                    @csrf
                    <button class="w-full bg-status-success text-white text-sm font-bold py-2 rounded-md">Setujui</button>
                </form>
                <form action="{{ route('admin.karya-siswa.reject', $work) }}" method="POST" class="flex-1"
                      onsubmit="return confirm('Tolak karya ini?')">
                    @csrf
                    <button class="w-full bg-status-error text-white text-sm font-bold py-2 rounded-md">Tolak</button>
                </form>
            </div>
            @else
            <form action="{{ route('admin.karya-siswa.destroy', $work) }}" method="POST" class="mt-2"
                  onsubmit="return confirm('Hapus permanen karya ini?')">
                @csrf @method('DELETE')
                <button class="w-full bg-surface-container text-status-error text-sm font-bold py-2 rounded-md">Hapus Permanen</button>
            </form>
            @endif
        </div>
    </div>
    @empty
    <p class="text-on-surface-variant col-span-full text-center py-12">Tidak ada karya dengan status ini.</p>
    @endforelse
</div>

<p id="work-empty" class="hidden text-on-surface-variant text-center py-12">Tidak ada karya yang cocok dengan pencarian.</p>

<script>
(function () {
    const grid = document.getElementById('work-grid');
    const cards = Array.from(grid.querySelectorAll('.work-card'));
    if (cards.length === 0) return;

    const search = document.getElementById('work-search');
    const countEl = document.getElementById('work-count');
    const emptyEl = document.getElementById('work-empty');
    const buttons = document.querySelectorAll('.sort-btn');

    // Arah awal tiap urutan: waktu terbaru dulu, nama dan kelas A-Z
    const state = { key: 'time', dir: { time: 'desc', name: 'asc', class: 'asc' } };

    function compare(a, b) {
        const dir = state.dir[state.key] === 'asc' ? 1 : -1;

        if (state.key === 'time') {
            return (Number(a.dataset.time) - Number(b.dataset.time)) * dir;
        }

        const av = a.dataset[state.key] || '';
        const bv = b.dataset[state.key] || '';

        // Kelas kosong selalu di paling bawah
        if (state.key === 'class') {
            if (av === '' && bv !== '') return 1;
            if (bv === '' && av !== '') return -1;
        }

        const r = av.localeCompare(bv, 'id', { numeric: true, sensitivity: 'base' });
        // Bila sama, yang terbaru di atas
        return r !== 0 ? r * dir : Number(b.dataset.time) - Number(a.dataset.time);
    }

    function render() {
        const q = search.value.trim().toLowerCase();
        let shown = 0;

        cards.sort(compare).forEach(card => {
            const match = q === '' || card.dataset.search.includes(q);
            card.classList.toggle('hidden', !match);
            if (match) shown++;
            grid.appendChild(card);
        });

        countEl.textContent = shown + ' dari ' + cards.length + ' karya';
        emptyEl.classList.toggle('hidden', shown > 0);

        buttons.forEach(btn => {
            const active = btn.dataset.sort === state.key;
            btn.classList.toggle('bg-navy-deep', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-navy-deep', active);
            btn.classList.toggle('text-on-surface-variant', !active);
            btn.querySelector('.sort-icon').textContent =
                state.dir[btn.dataset.sort] === 'asc' ? 'arrow_upward' : 'arrow_downward';
        });
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.sort;
            if (state.key === key) {
                // Klik lagi pada urutan yang aktif membalik arahnya
                state.dir[key] = state.dir[key] === 'asc' ? 'desc' : 'asc';
            }
            state.key = key;
            render();
        });
    });

    search.addEventListener('input', render);
    render();
})();
</script>
@endsection