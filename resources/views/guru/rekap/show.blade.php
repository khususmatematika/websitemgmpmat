@extends('layouts.dashboard')
@section('title', 'Rekap Nilai ' . $kelas->name)

@section('dashboard-content')
<style>
    .no-spinner::-webkit-outer-spin-button,
    .no-spinner::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .no-spinner[type=number] { -moz-appearance: textfield; }
</style>

<a href="{{ route('guru.rekap.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-on-surface-variant hover:text-math-teal">
    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
    Kembali Pilih Kelas
</a>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
    <div>
        <h1 class="font-headline text-2xl font-bold text-navy-deep">
            Rekap Nilai {{ $kelas->name }}
            @if ($isAdvanced)
                <span class="ml-1 align-middle text-xs bg-primary/10 text-primary px-2 py-0.5 rounded-full">Kelas Lanjut</span>
            @endif
        </h1>
        <p class="text-on-surface-variant text-sm">
            {{ $period->label }}@if ($current) &middot; semester {{ $current }}@endif.
            Nilai Akhir = (jumlah nilai materi x bobot + ASAS x bobot ASAS) / total bobot, lalu ditambah poin tambahan pasca ASAS (maksimal 100).
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('guru.rekap.show', $kelas) }}">
            <select name="periode" onchange="this.form.submit()" class="rounded-md border-outline-variant text-sm">
                @foreach ($periods as $p)
                    <option value="{{ $p->id }}" {{ $period->id === $p->id ? 'selected' : '' }}>
                        {{ $p->label }}{{ $p->is_active ? ' (Aktif)' : ' - Arsip' }}
                    </option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('guru.rekap.export', [$kelas, 'periode' => $period->id]) }}"
           class="flex items-center gap-2 bg-navy-deep text-white px-4 py-2 rounded-md font-bold text-sm hover:bg-math-teal transition-colors whitespace-nowrap">
            <span class="material-symbols-outlined text-[18px]">download</span>
            Download Excel
        </a>
    </div>
</div>

@if ($isReadOnly)
<div class="p-3 bg-status-warning/10 border border-status-warning/30 text-on-surface rounded-md text-sm flex items-center gap-2">
    <span class="material-symbols-outlined text-status-warning text-[20px]">inventory_2</span>
    Ini data arsip {{ $period->label }}. Hanya bisa dilihat dan diunduh.
</div>
@endif

@if (session('status'))
<div class="p-3 bg-status-success/10 text-status-success rounded-md text-sm">{{ session('status') }}</div>
@endif
@if ($errors->any())
<div class="p-3 bg-error-container text-status-error rounded-md text-sm">{{ $errors->first() }}</div>
@endif

@if ($recap['topics']->isEmpty())
<p class="text-on-surface-variant text-center py-12">Belum ada materi yang memiliki komponen penilaian di kelas ini pada periode ini.</p>
@else
<form method="POST" action="{{ route('guru.rekap.save', $kelas) }}" class="bg-white rounded-xl shadow-sm border border-outline-variant/30 p-6">
    @csrf
    <div class="overflow-x-auto">
        <table class="w-full text-sm" style="min-width: {{ 640 + $recap['topics']->count() * 130 + count($semesters) * 90 }}px">
            <thead class="bg-surface-container-low text-on-surface-variant">
                <tr>
                    <th class="p-3 text-left">Nama Siswa</th>

                    @foreach ($semesters as $sem)
                    <th class="p-3 text-center bg-primary/5 align-top">
                        <span class="block text-xs font-bold">Sem {{ $sem }}</span>
                        <span class="text-[10px] font-normal">{{ ['X', 'XI', 'XII'][intdiv($sem - 1, 2)] }} {{ $sem % 2 === 1 ? 'Ganjil' : 'Genap' }}</span>
                    </th>
                    @endforeach

                    @foreach ($recap['topics'] as $t)
                    <th class="p-3 text-center align-top">
                        <span class="block text-xs font-bold leading-tight mb-1">{{ $t->title }}</span>
                        <span class="text-[10px] font-normal">Bobot</span>
                        <input type="number" min="0" step="1" name="topic_weights[{{ $t->id }}]"
                               value="{{ rtrim(rtrim(number_format($recap['topicWeights'][$t->id], 2, '.', ''), '0'), '.') }}"
                               data-topic="{{ $t->id }}" {{ $isReadOnly ? 'disabled' : '' }}
                               class="topic-weight no-spinner w-14 text-center rounded-md border-outline-variant text-xs disabled:bg-surface-container">
                    </th>
                    @endforeach
                    <th class="p-3 text-center">Rata-rata<br>Materi</th>
                    <th class="p-3 text-center bg-status-warning/10 align-top">
                        <span class="block text-xs font-bold mb-1">ASAS</span>
                        <span class="text-[10px] font-normal">Bobot</span>
                        <input type="number" min="0" step="1" name="asas_weight" id="asas-weight"
                               value="{{ rtrim(rtrim(number_format($recap['asasWeight'], 2, '.', ''), '0'), '.') ?: 0 }}"
                               {{ $isReadOnly ? 'disabled' : '' }}
                               class="no-spinner w-14 text-center rounded-md border-outline-variant text-xs disabled:bg-surface-container">
                    </th>
                    <th class="p-3 text-center bg-status-success/10 align-top">
                        <span class="block text-xs font-bold leading-tight">Tambahan<br>Pasca ASAS</span>
                        <span class="text-[10px] font-normal">poin</span>
                    </th>
                    <th class="p-3 text-center">Nilai Akhir<br><span class="text-[10px] font-normal">{{ $current ? 'Sem ' . $current : '' }}</span></th>
                    <th class="p-3 text-center bg-primary/5">Tren</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recap['rows'] as $i => $row)
                <tr class="border-t border-outline-variant" data-row="{{ $i }}">
                    <td class="p-3 font-medium text-navy-deep whitespace-nowrap">{{ $row['name'] }}</td>

                    @foreach ($semesters as $sem)
                    <td class="p-2 text-center bg-primary/5">
                        <input type="number" min="0" max="100" step="1"
                               name="prev[{{ $row['student_id'] }}][{{ $sem }}]"
                               value="{{ $prev[$row['student_id']][$sem] ?? '' }}"
                               data-sem="{{ $sem }}" data-row="{{ $i }}" {{ $isReadOnly ? 'disabled' : '' }}
                               class="prev-input no-spinner w-16 text-center rounded-md border-outline-variant text-sm disabled:bg-surface-container">
                    </td>
                    @endforeach

                    @foreach ($recap['topics'] as $t)
                    <td class="p-2 text-center">
                        <span class="topic-final font-bold text-navy-deep" data-topic="{{ $t->id }}"
                              data-value="{{ $row['finals'][$t->id] ?? 0 }}">{{ $row['finals'][$t->id] ?? '-' }}</span>
                    </td>
                    @endforeach
                    <td class="p-2 text-center font-bold materi-avg">{{ $row['materi_avg'] ?? '-' }}</td>
                    <td class="p-2 text-center bg-status-warning/5">
                        <input type="number" min="0" max="100" step="1" name="asas[{{ $row['student_id'] }}]"
                               value="{{ $row['asas'] }}" {{ $isReadOnly ? 'disabled' : '' }}
                               class="asas-input no-spinner w-16 text-center rounded-md border-outline-variant text-sm disabled:bg-surface-container">
                    </td>
                    <td class="p-2 text-center bg-status-success/5">
                        <input type="number" min="0" max="100" step="1" name="extra[{{ $row['student_id'] }}]"
                               value="{{ $row['extra'] > 0 ? $row['extra'] : '' }}" placeholder="0" {{ $isReadOnly ? 'disabled' : '' }}
                               class="extra-input no-spinner w-16 text-center rounded-md border-status-success/40 text-sm text-status-success font-bold bg-status-success/5 disabled:bg-surface-container">
                    </td>
                    <td class="p-2 text-center font-bold text-blue-600 final-cell">{{ $row['final'] ?? '-' }}</td>
                    <td class="p-2 bg-primary/5">
                        <div class="trend-cell flex items-center justify-center gap-2 whitespace-nowrap"></div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @unless ($isReadOnly)
    <p class="text-xs text-on-surface-variant mt-3">
        Nilai materi dihitung otomatis dari menu Input Nilai. Yang bisa diisi di sini: nilai semester lalu, bobot, nilai ASAS, dan poin tambahan.
        Tren membandingkan Nilai Akhir semester ini dengan nilai semester sebelumnya yang terisi.
        @if ($isAdvanced) Nilai semester lalu di sini khusus jalur Mat Lanjut. @endif
    </p>
    <button type="submit" class="mt-4 bg-math-teal text-white px-8 py-3 rounded-md font-bold">Simpan Rekap</button>
    @endunless
</form>

<script>
const SEM_COUNT = {{ count($semesters) }};

function sparkline(values) {
    // values: array (panjang = jumlah semester + 1), null bila kosong
    const pts = values.map((v, i) => v === null ? null : [i, v]).filter(Boolean);
    if (pts.length < 2) return '';

    const W = 76, H = 26, pad = 3;
    const ys = pts.map(p => p[1]);
    let lo = Math.min(...ys), hi = Math.max(...ys);
    if (hi - lo < 10) { const mid = (hi + lo) / 2; lo = mid - 5; hi = mid + 5; }
    const n = values.length - 1 || 1;

    const px = i => pad + (i / n) * (W - pad * 2);
    const py = v => H - pad - ((v - lo) / (hi - lo)) * (H - pad * 2);

    const poly = pts.map(p => px(p[0]).toFixed(1) + ',' + py(p[1]).toFixed(1)).join(' ');
    const last = pts[pts.length - 1];
    const first = pts[0];
    const color = last[1] > first[1] ? '#2D6A4F' : (last[1] < first[1] ? '#D00000' : '#74777f');

    return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}">
        <polyline fill="none" stroke="${color}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="${poly}"/>
        <circle cx="${px(last[0]).toFixed(1)}" cy="${py(last[1]).toFixed(1)}" r="2.8" fill="${color}"/>
    </svg>`;
}

function recalcRecap() {
    const tw = {};
    document.querySelectorAll('.topic-weight').forEach(i => tw[i.dataset.topic] = parseFloat(i.value || 0));
    const aw = parseFloat(document.getElementById('asas-weight').value || 0);
    const topicWeightSum = Object.values(tw).reduce((a, b) => a + b, 0);

    document.querySelectorAll('tbody tr[data-row]').forEach(tr => {
        let sum = 0;
        tr.querySelectorAll('.topic-final').forEach(s => {
            sum += parseFloat(s.dataset.value || 0) * (tw[s.dataset.topic] || 0);
        });
        const asas = parseFloat(tr.querySelector('.asas-input').value || 0);
        const extra = parseFloat(tr.querySelector('.extra-input').value || 0);

        tr.querySelector('.materi-avg').textContent = topicWeightSum > 0 ? Math.round(sum / topicWeightSum) : '-';

        const total = topicWeightSum + aw;
        const final = total > 0
            ? Math.min(100, Math.round((sum + asas * aw) / total) + Math.round(extra))
            : null;
        tr.querySelector('.final-cell').textContent = final === null ? '-' : final;

        // Tren: riwayat semester lalu + nilai akhir semester ini
        const history = [];
        let lastPrev = null;
        tr.querySelectorAll('.prev-input').forEach(inp => {
            const v = inp.value === '' ? null : parseFloat(inp.value);
            history.push(v);
            if (v !== null) lastPrev = v;
        });
        history.push(final);

        const cell = tr.querySelector('.trend-cell');
        if (final === null || lastPrev === null) {
            cell.innerHTML = '<span class="text-on-surface-variant text-xs">-</span>';
            return;
        }

        const d = final - lastPrev;
        const badge = d > 0
            ? `<span class="text-status-success font-bold text-xs flex items-center"><span class="material-symbols-outlined text-[16px]">arrow_upward</span>+${d}</span>`
            : d < 0
                ? `<span class="text-status-error font-bold text-xs flex items-center"><span class="material-symbols-outlined text-[16px]">arrow_downward</span>${d}</span>`
                : `<span class="text-on-surface-variant font-bold text-xs flex items-center"><span class="material-symbols-outlined text-[16px]">drag_handle</span>0</span>`;

        cell.innerHTML = badge + sparkline(history);
    });
}

document.querySelectorAll('.topic-weight, #asas-weight, .asas-input, .extra-input, .prev-input')
    .forEach(i => i.addEventListener('input', recalcRecap));

// Tempel satu kolom dari Excel ke kolom semester lalu
document.querySelectorAll('.prev-input').forEach(input => {
    input.addEventListener('paste', function (e) {
        const text = (e.clipboardData || window.clipboardData).getData('text');
        if (!text.includes('\n') && !text.includes('\t')) return;

        e.preventDefault();
        const rows = text.split(/\r?\n/).map(r => r.trim()).filter(r => r.length > 0);
        const sem = this.dataset.sem;
        const start = parseInt(this.dataset.row);

        rows.forEach((val, i) => {
            const target = document.querySelector(`.prev-input[data-sem="${sem}"][data-row="${start + i}"]`);
            if (target) target.value = val.split('\t')[0];
        });
        recalcRecap();
    });
});

recalcRecap();
</script>
@endif
@endsection