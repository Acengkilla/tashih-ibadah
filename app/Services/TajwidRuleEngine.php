<?php

namespace App\Services;

class TajwidRuleEngine
{
    /**
     * Daftar warna & metadata hukum tajwid untuk legenda & highlight.
     */
    public static function legend(): array
    {
        return [
            'ghunnah' => [
                'kode' => 'ghunnah',
                'label' => 'Ghunnah',
                'warna' => '#D97706',
                'bg' => '#FEF3C7',
                'deskripsi' => 'Dengung pada Nun/Mim bertasydid (نّ / مّ) ditahan ± 2 harakat di pangkal hidung (khaisyum).',
            ],
            'ikhfa' => [
                'kode' => 'ikhfa',
                'label' => 'Ikhfa',
                'warna' => '#059669',
                'bg' => '#D1FAE5',
                'deskripsi' => 'Bacaan samar disertai dengung 2 harakat saat Nun Sukun/Tanwin bertemu 15 huruf Ikhfa, atau Mim Sukun bertemu Ba.',
            ],
            'idgham' => [
                'kode' => 'idgham',
                'label' => 'Idgham',
                'warna' => '#7C3AED',
                'bg' => '#EDE9FE',
                'deskripsi' => 'Meleburkan Nun Sukun/Tanwin ke huruf berikutnya (ي ن م و dengan dengung; ل ر tanpa dengung).',
            ],
            'iqlab' => [
                'kode' => 'iqlab',
                'label' => 'Iqlab',
                'warna' => '#0284C7',
                'bg' => '#E0F2FE',
                'deskripsi' => 'Mengubah bunyi Nun Sukun/Tanwin menjadi Mim samar disertai dengung saat bertemu huruf Ba (ب).',
            ],
            'qalqalah' => [
                'kode' => 'qalqalah',
                'label' => 'Qalqalah',
                'warna' => '#DC2626',
                'bg' => '#FEE2E2',
                'deskripsi' => 'Pantulan suara pada huruf ق ط ب ج د saat bersukun atau diwaqafkan di akhir ayat.',
            ],
            'mad' => [
                'kode' => 'mad',
                'label' => 'Mad Panjang',
                'warna' => '#B45309',
                'bg' => '#FFEDD5',
                'deskripsi' => 'Pemanjangan bacaan (Mad Wajib/Jaiz Muttashil/Munfashil 4–5 harakat, Mad Lazim 6 harakat).',
            ],
        ];
    }

    /**
     * Mengubah notasi tajwid AlQuran.cloud (mis. [g[نّ]], [q[قْ]], [n[ـٰ]]) menjadi HTML span berwarna.
     * Jika teks tidak mengandung tag AlQuran.cloud, gunakan highlighter berbasis regex huruf Arab.
     */
    public static function toHighlightedHtml(string $tajwidOrArabicText): string
    {
        if (! str_contains($tajwidOrArabicText, '[')) {
            return self::highlightFromPlainArabic($tajwidOrArabicText);
        }

        $map = [
            'g' => ['ghunnah', 'Ghunnah (Dengung 2 harakat)'],
            'f' => ['ikhfa', 'Ikhfa Haqiqi (Samar + dengung)'],
            'c' => ['ikhfa', 'Ikhfa Syafawi (Mim sukun bertemu Ba)'],
            'a' => ['idgham', 'Idgham Bighunnah (Melebur + dengung)'],
            'u' => ['idgham', 'Idgham Bilaghunnah (Melebur tanpa dengung)'],
            'd' => ['idgham', 'Idgham Mutajanisain'],
            'b' => ['idgham', 'Idgham Mutaqaribain'],
            'w' => ['idgham', 'Idgham Mimi'],
            'i' => ['iqlab', 'Iqlab (Nun sukun/tanwin → Mim)'],
            'q' => ['qalqalah', 'Qalqalah (Pantulan ق ط ب ج د)'],
            'm' => ['mad', 'Mad Lazim (6 harakat)'],
            'o' => ['mad', 'Mad Wajib / Jaiz (4–5 harakat)'],
            'p' => ['mad', 'Mad Aridh Lissukun (2/4/6 harakat)'],
            'n' => ['mad', 'Mad Thabi\'i (2 harakat)'],
        ];

        $escaped = htmlspecialchars($tajwidOrArabicText, ENT_QUOTES, 'UTF-8');

        // Iterasi dari tag terdalam agar nested bracket terproses bersih
        for ($depth = 0; $depth < 4; $depth++) {
            $replaced = preg_replace_callback(
                '/\[([a-z])(?::\d+)?\[([^\[\]]*)\]\]/u',
                function (array $m) use ($map) {
                    $code = $m[1];
                    $inner = $m[2];
                    if (isset($map[$code])) {
                        [$cls, $title] = $map[$code];
                        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

                        return '<span class="tj tj-'.$cls.'" title="'.$safeTitle.'">'.$inner.'</span>';
                    }

                    // Huruf hamzah washal / silent (h, s, l) dibiarkan tampil alami tanpa blok warna ramai
                    return $inner;
                },
                $escaped
            );

            if ($replaced === null || $replaced === $escaped) {
                break;
            }
            $escaped = $replaced;
        }

        // Bersihkan sisa bracket jika ada format tak terduga
        $escaped = preg_replace('/\[[a-z](?::\d+)?\[/u', '', $escaped) ?? $escaped;
        $escaped = str_replace(['[', ']'], '', $escaped);

        return $escaped;
    }

    /**
     * Highlighter tajwid berbasis pola huruf & harakat Utsmani ketika teks tajwid eksternal tidak tersedia.
     */
    public static function highlightFromPlainArabic(string $arabic): string
    {
        $html = htmlspecialchars($arabic, ENT_QUOTES, 'UTF-8');

        // 1. Mad panjang dengan tanda maddah (ٓ / آ)
        $html = preg_replace(
            '/([\x{0621}-\x{064A}][\x{064B}-\x{0652}\x{0670}]*\x{0653}|\x{0622})/u',
            '<span class="tj tj-mad" title="Mad Panjang (4–6 harakat)">$1</span>',
            $html
        ) ?? $html;

        // 2. Ghunnah Musyaddadah: Nun atau Mim bertasydid (نّ / مّ)
        $html = preg_replace(
            '/([نم]\x{0651}[\x{064B}-\x{0650}\x{0670}]?)/u',
            '<span class="tj tj-ghunnah" title="Ghunnah Musyaddadah (Dengung 2 harakat)">$1</span>',
            $html
        ) ?? $html;

        // 3. Qalqalah Sugra: ق ط ب ج د berharakat sukun (ْ atau ۡ)
        $html = preg_replace(
            '/([قطبجد][\x{0652}\x{06E1}])/u',
            '<span class="tj tj-qalqalah" title="Qalqalah (Pantulan huruf)">$1</span>',
            $html
        ) ?? $html;

        // 4. Iqlab: م kecil (ۢ / ۭ) pada mushaf Utsmani
        $html = preg_replace(
            '/(ن[\x{06E2}\x{06ED}]|[\x{064B}-\x{064D}][\x{06E2}\x{06ED}])/u',
            '<span class="tj tj-iqlab" title="Iqlab (Berubah menjadi Mim dengung)">$1</span>',
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * Memindai sebuah ayat Arab untuk menghasilkan daftar hukum tajwid nyata yang terkandung di dalamnya.
     */
    public static function detectRulesInAyah(string $arabic): array
    {
        $rules = [];

        // Ghunnah (نّ / مّ)
        if (preg_match('/([نم]\x{0651}[\x{064B}-\x{0650}\x{0670}]?)/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Ghunnah Musyaddadah',
                'potongan' => $m[1],
                'status' => 'perhatian',
                'penjelasan' => 'Terdapat huruf Nun/Mim bertasydid. Tahan dengung di pangkal hidung selama ± 2 ketukan (harakat).',
            ];
        }

        // Qalqalah Sugra (قطبجد + sukun)
        if (preg_match('/([قطبجد][\x{0652}\x{06E1}])/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Qalqalah Sugra',
                'potongan' => $m[1],
                'status' => 'perhatian',
                'penjelasan' => 'Pantulkan bunyi huruf Qalqalah dengan ringan dan jelas tanpa menambah harakat baru.',
            ];
        }

        // Qalqalah Kubra di akhir ayat (huruf terakhir adalah قطبجد saat waqaf)
        $trimmed = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\s]+$/u', '', trim($arabic)) ?? '';
        if ($trimmed !== '' && preg_match('/([قطبجد])$/u', $trimmed, $m)) {
            $rules[] = [
                'hukum' => 'Qalqalah Kubra (Waqaf Akhir Ayat)',
                'potongan' => $m[1],
                'status' => 'perhatian',
                'penjelasan' => 'Saat berhenti di akhir ayat pada huruf '.$m[1].', pantulkan suara lebih tegas dan jelas.',
            ];
        }

        // Mad tanda maddah (ٓ / آ)
        if (preg_match('/([\x{0621}-\x{064A}][\x{064B}-\x{0652}\x{0670}]*\x{0653}|\x{0622})/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Mad Far\'i (Wajib / Jaiz / Lazim)',
                'potongan' => $m[1],
                'status' => 'perhatian',
                'penjelasan' => 'Terdapat tanda layar (maddah). Panjangkan bacaan secara konsisten 4–5 harakat (atau 6 harakat bila bertemu tasydid/sukun).',
            ];
        }

        // Iqlab (نْ / tanwin bertemu ب, atau tanda mim kecil Utsmani ۢ)
        if (preg_match('/([\x{06E2}\x{06ED}]|(?:ن[\x{0652}\x{06E1}]?|[\x{064B}-\x{064D}])\s*ب)/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Iqlab',
                'potongan' => trim($m[0]),
                'status' => 'perhatian',
                'penjelasan' => 'Leburkan bunyi Nun Sukun/Tanwin menjadi bunyi Mim samar di bibir disertai dengung 2 harakat sebelum masuk ke huruf Ba.',
            ];
        }

        // Idgham Bighunnah (نْ / tanwin bertemu ي ن م و)
        if (preg_match('/((?:ن[\x{0652}\x{06E1}]?|[\x{064B}-\x{064D}])\s*[ينمو])/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Idgham Bighunnah',
                'potongan' => trim($m[0]),
                'status' => 'perhatian',
                'penjelasan' => 'Masukkan bunyi Nun Sukun/Tanwin ke huruf berikutnya disertai dengung halus selama 2 harakat.',
            ];
        }

        // Idgham Bilaghunnah (نْ / tanwin bertemu ل ر)
        if (preg_match('/((?:ن[\x{0652}\x{06E1}]?|[\x{064B}-\x{064D}])\s*[لر])/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Idgham Bilaghunnah',
                'potongan' => trim($m[0]),
                'status' => 'perhatian',
                'penjelasan' => 'Leburkan bunyi langsung ke huruf Lam/Ra secara jelas tanpa menahan dengung.',
            ];
        }

        // Ikhfa Haqiqi (نْ / tanwin bertemu 15 huruf ikhfa)
        if (preg_match('/((?:ن[\x{0652}\x{06E1}]?|[\x{064B}-\x{064D}])\s*[تثجدذزسشصضطظفقك])/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Ikhfa Haqiqi',
                'potongan' => trim($m[0]),
                'status' => 'perhatian',
                'penjelasan' => 'Samarkan bunyi Nun Sukun/Tanwin bersiap menuju makhraj huruf berikutnya sambil berdengung 2 harakat.',
            ];
        }

        // Alif Lam Syamsiyah (ال + tasydid)
        if (preg_match('/([ٱا]ل[\x{0621}-\x{064A}]\x{0651})/u', $arabic, $m)) {
            $rules[] = [
                'hukum' => 'Alif Lam Syamsiyah',
                'potongan' => $m[1],
                'status' => 'tepat',
                'penjelasan' => 'Huruf Lam tidak dibaca dan langsung melebur (idgham) ke huruf bertasydid setelahnya.',
            ];
        }

        // Mad Aridh Lissukun di akhir ayat (وا / يا / ا sebelum huruf terakhir)
        if (preg_match('/([وي][\x{0652}\x{06E1}]?|[ا\x{0670}])[\x{0621}-\x{064A}][\x{064B}-\x{065F}\s]*$/u', trim($arabic), $m)) {
            $rules[] = [
                'hukum' => 'Mad \'Aridh Lissukun',
                'potongan' => trim($m[0]),
                'status' => 'tepat',
                'penjelasan' => 'Saat berhenti (waqaf) di akhir ayat, panjangkan 2, 4, atau 6 harakat secara konsisten dan sukunkan huruf terakhir.',
            ];
        }

        if ($rules === []) {
            $rules[] = [
                'hukum' => 'Mad Thabi\'i & Makharijul Huruf',
                'potongan' => mb_substr(trim($arabic), 0, 24),
                'status' => 'tepat',
                'penjelasan' => 'Jaga ketepatan makhraj setiap huruf dan ayunan panjang pendek Mad Thabi\'i tepat 2 harakat.',
            ];
        }

        return array_slice($rules, 0, 6);
    }

    /**
     * Normalisasi teks Arab Utsmani & standar untuk perbandingan kata hasil Speech-to-Text.
     */
    public static function normalizeArabic(string $text): string
    {
        // Hilangkan seluruh harakat, tanda waqaf, tatweel, dan simbol mushaf
        $clean = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}\x{0640}]/u', '', $text) ?? $text;

        // Samakan variasi Alif / Hamzah / Ya / Ta Marbuta antara mushaf Utsmani & transkripsi ASR modern
        $clean = str_replace(
            ['ٱ', 'أ', 'إ', 'آ', 'ٲ', 'ٳ', 'ى', 'ة', 'ؤ', 'ئ'],
            ['ا', 'ا', 'ا', 'ا', 'ا', 'ا', 'ي', 'ه', 'و', 'ي'],
            $clean
        );

        // Hanya sisakan huruf Arab & spasi
        $clean = preg_replace('/[^\x{0621}-\x{064A}\s]/u', ' ', $clean) ?? $clean;
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? '';

        return $clean;
    }

    /**
     * Membandingkan kata demi kata antara ayat asli dan hasil transkripsi suara.
     */
    public static function compareRecitation(string $expectedArabic, string $spokenArabic): array
    {
        $normExpected = self::normalizeArabic($expectedArabic);
        $normSpoken = self::normalizeArabic($spokenArabic);

        if ($normExpected === '' || $normSpoken === '') {
            return [
                'similarity' => 0,
                'matched_words' => 0,
                'total_words' => count(array_filter(explode(' ', $normExpected))),
                'missing_words' => [],
            ];
        }

        $expectedWords = array_values(array_filter(explode(' ', $normExpected)));
        $spokenWords = array_values(array_filter(explode(' ', $normSpoken)));
        $originalWords = array_values(array_filter(preg_split('/\s+/u', trim($expectedArabic)) ?: []));

        $matched = 0;
        $missing = [];
        $usedIndices = [];

        foreach ($expectedWords as $idx => $word) {
            $found = false;
            foreach ($spokenWords as $sIdx => $sWord) {
                if (isset($usedIndices[$sIdx])) {
                    continue;
                }
                // Cocok persis atau selisih 1 huruf (mis. karena alif kecil Utsmani seperti الرَّحْمَٰن vs الرحمن)
                $dist = levenshtein($word, $sWord);
                if ($word === $sWord || ($dist <= 2 && mb_strlen($word) >= 3)) {
                    $found = true;
                    $usedIndices[$sIdx] = true;
                    break;
                }
            }

            if ($found) {
                $matched++;
            } else {
                $missing[] = $originalWords[$idx] ?? $word;
            }
        }

        $total = max(1, count($expectedWords));
        $wordScore = ($matched / $total) * 100;

        similar_text($normExpected, $normSpoken, $charPercent);
        $finalScore = (int) round(min(100, max($wordScore, ($wordScore * 0.65) + ($charPercent * 0.35))));

        return [
            'similarity' => $finalScore,
            'matched_words' => $matched,
            'total_words' => count($expectedWords),
            'missing_words' => array_slice($missing, 0, 5),
        ];
    }
}
