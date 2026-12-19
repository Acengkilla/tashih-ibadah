<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class TajwidEvaluatorService
{
    /**
     * Mengevaluasi rekaman bacaan Al-Qur'an pengguna menggunakan:
     * 1. Gemini Multimodal Audio Free Tier (jika GEMINI_API_KEY terisi)
     * 2. Groq Whisper + Llama Free Tier (jika GROQ_API_KEY terisi)
     * 3. Mesin Kaidah Tajwid Lokal + Transkripsi Browser Web Speech API (Rp 0 tanpa API key)
     */
    public function evaluate(
        ?UploadedFile $audio,
        string $expectedArabic,
        string $surahName,
        int $ayatNomor,
        ?string $browserTranscript = null
    ): array {
        $geminiKey = trim((string) config('tashih.gemini.api_key', ''));
        $groqKey = trim((string) config('tashih.groq.api_key', ''));

        // Opsi 1: Gemini Multimodal Audio (langsung mendengar suara makhraj, mad, ghunnah, qalqalah)
        if ($geminiKey !== '' && $audio !== null && $audio->isValid()) {
            $geminiResult = $this->evaluateWithGemini($geminiKey, $audio, $expectedArabic, $surahName, $ayatNomor);
            if ($geminiResult !== null) {
                return $geminiResult;
            }
        }

        // Opsi 2: Groq Whisper Large v3 Turbo + Llama 3.3
        if ($groqKey !== '' && $audio !== null && $audio->isValid()) {
            $groqResult = $this->evaluateWithGroq($groqKey, $audio, $expectedArabic, $surahName, $ayatNomor);
            if ($groqResult !== null) {
                return $groqResult;
            }
        }

        // Opsi 3: Mode Lokal Gratis Tanpa API Key (Web Speech API Browser + Mesin Kaidah Tajwid Lokal)
        return $this->evaluateLocally($expectedArabic, $surahName, $ayatNomor, $browserTranscript);
    }

    private function evaluateWithGemini(
        string $apiKey,
        UploadedFile $audio,
        string $expectedArabic,
        string $surahName,
        int $ayatNomor
    ): ?array {
        try {
            $model = (string) config('tashih.gemini.model', 'gemini-2.5-flash');
            $mime = $this->resolveAudioMime($audio);
            $base64Audio = base64_encode((string) file_get_contents($audio->getRealPath()));

            $prompt = <<<PROMPT
Anda adalah Guru Tahsin & Tajwid Al-Qur'an bersanad yang ramah dan teliti.
Pengguna sedang melatih bacaan QS. {$surahName} ayat {$ayatNomor}.
Teks ayat Utsmani yang seharusnya dibaca:
{$expectedArabic}

Dengarkan rekaman audio pengguna dengan saksama, lalu nilai ketepatan makharijul huruf, harakat, panjang-pendek (mad), dengung (ghunnah/ikhfa/idgham/iqlab), dan pantulan (qalqalah).
Kembalikan HANYA objek JSON valid dengan skema persis berikut (dalam Bahasa Indonesia):
{
  "skor": 85,
  "transkripsi": "teks Arab yang terdengar diucapkan pengguna",
  "ringkasan": "evaluasi singkat 1-2 kalimat yang santun dan membangun",
  "hukum_tajwid": [
    {
      "hukum": "Nama Hukum Tajwid",
      "potongan": "potongan lafaz Arab terkait",
      "status": "tepat | perhatian",
      "penjelasan": "evaluasi spesifik pada bacaan pengguna dan cara menyempurnakannya"
    }
  ],
  "saran_perbaikan": [
    "poin saran praktis 1",
    "poin saran praktis 2"
  ]
}
PROMPT;

            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $response = Http::timeout(25)->acceptJson()->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mime,
                                    'data' => $base64Audio,
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if (! $response->successful()) {
                return null;
            }

            $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
            $parsed = $this->decodeJsonPayload($rawText);
            if (! is_array($parsed)) {
                return null;
            }

            return $this->normalizeEvaluationOutput($parsed, 'gemini', 'Gemini Audio AI (Free Tier)', $expectedArabic);
        } catch (\Throwable) {
            return null;
        }
    }

    private function evaluateWithGroq(
        string $apiKey,
        UploadedFile $audio,
        string $expectedArabic,
        string $surahName,
        int $ayatNomor
    ): ?array {
        try {
            $whisperModel = (string) config('tashih.groq.whisper_model', 'whisper-large-v3-turbo');
            $llmModel = (string) config('tashih.groq.llm_model', 'llama-3.3-70b-versatile');

            $ext = $audio->getClientOriginalExtension() ?: 'webm';
            $transcribeResp = Http::timeout(20)
                ->withToken($apiKey)
                ->attach('file', (string) file_get_contents($audio->getRealPath()), "recitation.{$ext}")
                ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                    'model' => $whisperModel,
                    'language' => 'ar',
                    'response_format' => 'json',
                ]);

            if (! $transcribeResp->successful()) {
                return null;
            }

            $transcript = trim((string) $transcribeResp->json('text', ''));
            $cmp = TajwidRuleEngine::compareRecitation($expectedArabic, $transcript);

            $llmPrompt = <<<PROMPT
Pengguna membaca QS. {$surahName} ayat {$ayatNomor}.
Teks asli: {$expectedArabic}
Hasil transkripsi suara pengguna: {$transcript}
Kecocokan kata terukur: {$cmp['similarity']}%

Sebagai guru tahsin Al-Qur'an, berikan evaluasi dalam format JSON valid berikut (Bahasa Indonesia):
{
  "skor": {$cmp['similarity']},
  "transkripsi": "{$transcript}",
  "ringkasan": "evaluasi singkat 1-2 kalimat",
  "hukum_tajwid": [
    {
      "hukum": "Nama Hukum Tajwid di ayat ini",
      "potongan": "potongan lafaz Arab",
      "status": "tepat | perhatian",
      "penjelasan": "penjelasan singkat cara membacanya"
    }
  ],
  "saran_perbaikan": ["saran 1", "saran 2"]
}
PROMPT;

            $chatResp = Http::timeout(20)
                ->withToken($apiKey)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $llmModel,
                    'temperature' => 0.2,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'Anda guru tahsin Al-Qur\'an yang hanya menjawab dengan JSON valid.'],
                        ['role' => 'user', 'content' => $llmPrompt],
                    ],
                ]);

            if ($chatResp->successful()) {
                $rawJson = (string) $chatResp->json('choices.0.message.content', '');
                $parsed = $this->decodeJsonPayload($rawJson);
                if (is_array($parsed)) {
                    $parsed['transkripsi'] = $parsed['transkripsi'] ?? $transcript;

                    return $this->normalizeEvaluationOutput($parsed, 'groq', 'Groq Whisper v3 + Llama AI (Free Tier)', $expectedArabic);
                }
            }

            return $this->evaluateLocally($expectedArabic, $surahName, $ayatNomor, $transcript, 'groq_whisper');
        } catch (\Throwable) {
            return null;
        }
    }

    private function evaluateLocally(
        string $expectedArabic,
        string $surahName,
        int $ayatNomor,
        ?string $transcript,
        string $modeKey = 'lokal'
    ): array {
        $spoken = trim((string) $transcript);
        $detectedRules = TajwidRuleEngine::detectRulesInAyah($expectedArabic);

        if ($spoken === '') {
            return [
                'skor' => 72,
                'mode' => $modeKey,
                'label_mode' => 'Analisis Kaidah Tajwid Lokal (Tanpa API Key)',
                'transkripsi' => '(Suara terekam — isi GEMINI_API_KEY gratis di .env atau gunakan Chrome untuk transkripsi otomatis)',
                'ringkasan' => "Rekaman QS. {$surahName}:{$ayatNomor} diterima. Berikut panduan hukum tajwid yang wajib diperhatikan pada ayat ini; tambahkan GEMINI_API_KEY gratis di .env agar AI dapat mengoreksi audio makhraj & mad secara mendalam.",
                'hukum_tajwid' => $detectedRules,
                'saran_perbaikan' => [
                    'Bandingkan rekaman suara Anda dengan audio murottal qari menggunakan tombol Putar Rekaman & Putar Murottal.',
                    'Perhatikan setiap lafaz berwarna tajwid di atas, khususnya durasi dengung (2 harakat) dan panjang mad.',
                    'Opsional: tambahkan GEMINI_API_KEY gratis dari Google AI Studio di file .env untuk evaluasi audio multimodal otomatis.',
                ],
            ];
        }

        $cmp = TajwidRuleEngine::compareRecitation($expectedArabic, $spoken);
        $score = $cmp['similarity'];

        // Sesuaikan status hukum tajwid dengan skor kelancaran kata
        foreach ($detectedRules as &$rule) {
            if ($score >= 88) {
                $rule['status'] = 'tepat';
            }
        }
        unset($rule);

        $saran = [];
        if ($score >= 88) {
            $ringkasan = "MasyaAllah, bacaan lafaz QS. {$surahName}:{$ayatNomor} sudah sangat sesuai ({$cmp['matched_words']}/{$cmp['total_words']} kata terdeteksi tepat). Pastikan panjang harakat mad dan dengung tetap konsisten.";
            $saran[] = 'Pertahankan ketenangan tempo bacaan (tartil) dan kesempurnaan harakat akhir saat waqaf.';
        } elseif ($score >= 65) {
            $ringkasan = "Bacaan QS. {$surahName}:{$ayatNomor} sudah cukup baik ({$cmp['matched_words']}/{$cmp['total_words']} kata cocok), namun ada lafaz yang perlu diperjelas makhrajnya.";
        } else {
            $ringkasan = "Sebagian lafaz QS. {$surahName}:{$ayatNomor} belum terdengar jelas ({$cmp['matched_words']}/{$cmp['total_words']} kata cocok). Coba baca perlahan dengan posisi mikrofon lebih dekat.";
        }

        if (! empty($cmp['missing_words'])) {
            $saran[] = 'Ulangi dan perjelas pengucapan lafaz berikut: '.implode(' ، ', $cmp['missing_words']);
        }
        $saran[] = 'Periksa poin hukum tajwid pada kartu di bawah dan cocokkan kembali dengan audio murottal.';

        return [
            'skor' => max(35, $score),
            'mode' => $modeKey,
            'label_mode' => $modeKey === 'groq_whisper'
                ? 'Groq Whisper AI + Mesin Tajwid Lokal'
                : 'Web Speech Arab + Mesin Kaidah Tajwid Lokal (Rp 0)',
            'transkripsi' => $spoken,
            'ringkasan' => $ringkasan,
            'hukum_tajwid' => $detectedRules,
            'saran_perbaikan' => $saran,
        ];
    }

    private function normalizeEvaluationOutput(array $parsed, string $mode, string $labelMode, string $expectedArabic): array
    {
        $skor = max(0, min(100, (int) ($parsed['skor'] ?? 80)));
        $rules = [];

        foreach ((array) ($parsed['hukum_tajwid'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $status = strtolower((string) ($item['status'] ?? 'perhatian'));
            $rules[] = [
                'hukum' => (string) ($item['hukum'] ?? 'Kaidah Tajwid'),
                'potongan' => (string) ($item['potongan'] ?? ''),
                'status' => str_contains($status, 'tepat') || str_contains($status, 'benar') ? 'tepat' : 'perhatian',
                'penjelasan' => (string) ($item['penjelasan'] ?? ''),
            ];
        }

        if ($rules === []) {
            $rules = TajwidRuleEngine::detectRulesInAyah($expectedArabic);
        }

        $saran = array_values(array_filter(array_map('strval', (array) ($parsed['saran_perbaikan'] ?? []))));
        if ($saran === []) {
            $saran = ['Pertahankan tempo bacaan tartil dan perhatikan konsistensi panjang harakat.'];
        }

        return [
            'skor' => $skor,
            'mode' => $mode,
            'label_mode' => $labelMode,
            'transkripsi' => (string) ($parsed['transkripsi'] ?? ''),
            'ringkasan' => (string) ($parsed['ringkasan'] ?? 'Evaluasi bacaan selesai.'),
            'hukum_tajwid' => $rules,
            'saran_perbaikan' => $saran,
        ];
    }

    private function resolveAudioMime(UploadedFile $audio): string
    {
        $mime = strtolower((string) ($audio->getClientMimeType() ?: $audio->getMimeType() ?: 'audio/webm'));
        if (str_contains($mime, 'mp4') || str_contains($mime, 'm4a')) {
            return 'audio/mp4';
        }
        if (str_contains($mime, 'ogg')) {
            return 'audio/ogg';
        }
        if (str_contains($mime, 'wav')) {
            return 'audio/wav';
        }
        if (str_contains($mime, 'mpeg') || str_contains($mime, 'mp3')) {
            return 'audio/mp3';
        }

        return 'audio/webm';
    }

    private function decodeJsonPayload(string $raw): ?array
    {
        $trimmed = trim($raw);
        $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $trimmed) ?? $trimmed;
        $decoded = json_decode($trimmed, true);

        return is_array($decoded) ? $decoded : null;
    }
}
