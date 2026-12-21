<?php

namespace App\Domain\Ai\Kb;

/** Okapi BM25 trên token đã tách sẵn (k1 = 1.5, b = 0.75). Tài liệu là chuỗi token cách nhau bằng khoảng trắng. */
class Bm25
{
    public function __construct(private readonly float $k1 = 1.5, private readonly float $b = 0.75) {}

    /**
     * @param  array<int|string, string>  $docs  id => search_text
     * @param  list<string>  $query
     * @return array<int|string, float> id => điểm (> 0), giảm dần
     */
    public function score(array $docs, array $query): array
    {
        if ($docs === [] || $query === []) {
            return [];
        }
        $tf = [];
        $len = [];
        $df = [];
        foreach ($docs as $id => $text) {
            $tokens = $text === '' ? [] : explode(' ', $text);
            $len[$id] = count($tokens);
            $tf[$id] = array_count_values($tokens);
            foreach (array_keys($tf[$id]) as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }
        $n = count($docs);
        $avg = max(1, array_sum($len) / $n);
        $q = array_count_values($query);

        $scores = [];
        foreach ($tf as $id => $counts) {
            $s = 0.0;
            foreach ($q as $term => $qf) {
                $f = $counts[$term] ?? 0;
                if ($f === 0) {
                    continue;
                }
                $idf = log(1 + ($n - $df[$term] + 0.5) / ($df[$term] + 0.5));
                $s += $qf * $idf * ($f * ($this->k1 + 1)) / ($f + $this->k1 * (1 - $this->b + $this->b * $len[$id] / $avg));
            }
            if ($s > 0) {
                $scores[$id] = $s;
            }
        }
        arsort($scores);

        return $scores;
    }
}
