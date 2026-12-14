<?php
namespace App\Support;

class CompetencyDescription
{
    /** Nilai di atas ini = sangat baik (86 ke atas). */
    public const EXCELLENT_ABOVE = 85;

    /** Nilai minimal untuk kategori baik; di bawahnya perlu peningkatan. */
    public const GOOD_MIN = 70;

    /**
     * @param array $finals  [topic_id => nilai akhir materi atau null]
     * @param mixed $topics  koleksi MaterialTopic (urutan kolom di rekap)
     */
    public static function build(array $finals, $topics): string
    {
        $scored = [];
        foreach ($topics as $t) {
            $v = $finals[$t->id] ?? null;
            if ($v !== null) {
                $scored[] = ['title' => $t->title, 'score' => (int) $v];
            }
        }

        if (empty($scored)) {
            return '-';
        }

        $scores = array_column($scored, 'score');
        $max = max($scores);
        $min = min($scores);
        $total = count($scored);

        $titlesOf = fn(int $s) => array_values(array_map(
            fn($x) => $x['title'],
            array_filter($scored, fn($x) => $x['score'] === $s)
        ));

        $sentences = [];

        // Materi tertinggi: hanya bila nilainya sudah baik (70 ke atas)
        if ($max >= self::GOOD_MIN) {
            $level = $max > self::EXCELLENT_ABOVE ? 'sangat baik' : 'baik';
            $sentences[] = "Mencapai Kompetensi dengan {$level} pada " . self::phrase($titlesOf($max), $total);
        }

        // Materi terendah: hanya bila di bawah 70
        if ($min < self::GOOD_MIN) {
            $sentences[] = 'Perlu peningkatan pada ' . self::phrase($titlesOf($min), $total);
        }

        return empty($sentences) ? '-' : implode('. ', $sentences) . '.';
    }

    /** "semua materi", "materi A", atau "materi A, B dan C". */
    protected static function phrase(array $titles, int $total): string
    {
        if ($total > 1 && count($titles) === $total) {
            return 'semua materi';
        }

        if (count($titles) === 1) {
            return 'materi ' . $titles[0];
        }

        $last = array_pop($titles);

        return 'materi ' . implode(', ', $titles) . ' dan ' . $last;
    }
}