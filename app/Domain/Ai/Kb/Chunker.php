<?php

namespace App\Domain\Ai\Kb;

/**
 * Cắt tài liệu Markdown theo mục "## ", mục dài thì cắt tiếp theo đoạn văn cho vừa ngưỡng ký tự.
 * Dòng "# tiêu đề" ở đầu không thành đoạn riêng.
 */
class Chunker
{
    /** @return list<array{heading: string, content: string}> */
    public static function split(string $markdown, int $maxChars = 900): array
    {
        $sections = [];
        $heading = '';
        $buf = [];
        foreach (preg_split('/\R/u', trim($markdown)) as $line) {
            if (preg_match('/^#\s+/u', $line)) {
                continue;
            }
            if (preg_match('/^##\s+(.+)$/u', $line, $m)) {
                if (trim(implode("\n", $buf)) !== '') {
                    $sections[] = [$heading, trim(implode("\n", $buf))];
                }
                $heading = trim($m[1]);
                $buf = [];

                continue;
            }
            $buf[] = $line;
        }
        if (trim(implode("\n", $buf)) !== '') {
            $sections[] = [$heading, trim(implode("\n", $buf))];
        }

        $chunks = [];
        foreach ($sections as [$h, $text]) {
            if (mb_strlen($text) <= $maxChars) {
                $chunks[] = ['heading' => $h, 'content' => $text];

                continue;
            }
            $cur = '';
            foreach (preg_split('/\n{2,}|\n(?=- )/u', $text) as $para) {
                if ($cur !== '' && mb_strlen($cur) + mb_strlen($para) + 1 > $maxChars) {
                    $chunks[] = ['heading' => $h, 'content' => trim($cur)];
                    $cur = '';
                }
                $cur .= ($cur === '' ? '' : "\n").$para;
            }
            if (trim($cur) !== '') {
                $chunks[] = ['heading' => $h, 'content' => trim($cur)];
            }
        }

        return $chunks;
    }
}
