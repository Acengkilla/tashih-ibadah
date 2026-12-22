<?php

namespace App\Services;

use App\Models\CachedSurah;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class QuranService
{
    /**
     * Mengambil daftar 114 surat dari eQuran.id API (dicache 30 hari hanya jika API sukses) dengan fallback offline.
     */
    public function listSurahs(): array
    {
        $cacheKey = 'tashih_quran_surah_list_v1';
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) >= 114) {
            return $cached;
        }

        try {
            $base = rtrim((string) config('tashih.quran_api.equran_base', 'https://equran.id/api/v2'), '/');
            $response = Http::connectTimeout(4)->timeout(8)->acceptJson()->get($base.'/surat');

            if ($response->successful() && is_array($response->json('data')) && count($response->json('data')) > 0) {
                $mapped = array_map(fn (array $s) => [
                    'nomor' => (int) ($s['nomor'] ?? 1),
                    'nama' => (string) ($s['nama'] ?? ''),
                    'namaLatin' => (string) ($s['namaLatin'] ?? ''),
                    'jumlahAyat' => (int) ($s['jumlahAyat'] ?? 0),
                    'tempatTurun' => (string) ($s['tempatTurun'] ?? 'Mekah'),
                    'arti' => (string) ($s['arti'] ?? ''),
                    'audioFull' => $s['audioFull']['05'] ?? ($s['audioFull']['01'] ?? null),
                ], $response->json('data'));

                Cache::put($cacheKey, $mapped, now()->addDays(30));

                return $mapped;
            }
        } catch (\Throwable) {
            // Jangan cache daftar fallback 7 surat selama 30 hari agar otomatis pulih saat online kembali
        }

        return $this->fallbackSurahList();
    }

    /**
     * Mengambil detail satu surat lengkap ayat, terjemahan, audio murottal, dan markup tajwid berwarna.
     */
    public function getSurah(int $nomor): array
    {
        $nomor = max(1, min(114, $nomor));

        $cached = CachedSurah::where('nomor', $nomor)->first();
        if ($cached && is_array($cached->ayat_json) && count($cached->ayat_json) > 0) {
            return $this->formatSurahModel($cached);
        }

        try {
            $equranBase = rtrim((string) config('tashih.quran_api.equran_base', 'https://equran.id/api/v2'), '/');
            $cloudBase = rtrim((string) config('tashih.quran_api.alquran_cloud_base', 'https://api.alquran.cloud/v1'), '/');

            $responses = Http::pool(fn (Pool $pool) => [
                $pool->as('equran')->connectTimeout(4)->timeout(10)->acceptJson()->get("{$equranBase}/surat/{$nomor}"),
                $pool->as('tajweed')->connectTimeout(4)->timeout(10)->acceptJson()->get("{$cloudBase}/surah/{$nomor}/quran-tajweed"),
            ]);

            $eqResp = $responses['equran'] ?? null;
            $tjResp = $responses['tajweed'] ?? null;

            if ($eqResp instanceof Response && $eqResp->successful() && is_array($eqResp->json('data'))) {
                $data = $eqResp->json('data');
                $tajweedAyahs = [];

                if ($tjResp instanceof Response && $tjResp->successful()) {
                    foreach ((array) $tjResp->json('data.ayahs', []) as $tjAyah) {
                        $numInSurah = (int) ($tjAyah['numberInSurah'] ?? 0);
                        $text = (string) ($tjAyah['text'] ?? '');
                        // Hilangkan Basmalah pembuka di ayat 1 (kecuali Al-Fatihah & At-Taubah) pada edisi AlQuran.cloud
                        if ($nomor !== 1 && $nomor !== 9 && $numInSurah === 1) {
                            $text = preg_replace('/^بِسْمِ\s+\[[^\]]+\[ٱ\]\]للَّهِ\s+\[[^\]]+\[ٱ\]\]\[[^\]]+\[ل\]\]رَّحْمَ\[[^\]]+\[ـٰ\]\]نِ\s+\[[^\]]+\[ٱ\]\]\[[^\]]+\[ل\]\]رَّحِ\[[^\]]+\[ي\]\]مِ\s*/u', '', $text) ?? $text;
                        }
                        if ($numInSurah > 0 && $text !== '') {
                            $tajweedAyahs[$numInSurah] = $text;
                        }
                    }
                }

                $ayatList = [];
                foreach ((array) ($data['ayat'] ?? []) as $ayat) {
                    $noAyat = (int) ($ayat['nomorAyat'] ?? 1);
                    $teksArab = (string) ($ayat['teksArab'] ?? '');
                    $rawTajwid = $tajweedAyahs[$noAyat] ?? $teksArab;

                    $ayatList[] = [
                        'nomorAyat' => $noAyat,
                        'teksArab' => $teksArab,
                        'teksTajwidHtml' => TajwidRuleEngine::toHighlightedHtml($rawTajwid),
                        'teksLatin' => (string) ($ayat['teksLatin'] ?? ''),
                        'teksIndonesia' => (string) ($ayat['teksIndonesia'] ?? ''),
                        'audio' => $ayat['audio']['05'] ?? ($ayat['audio']['01'] ?? null),
                    ];
                }

                $saved = CachedSurah::updateOrCreate(
                    ['nomor' => $nomor],
                    [
                        'nama_arab' => (string) ($data['nama'] ?? ''),
                        'nama_latin' => (string) ($data['namaLatin'] ?? ''),
                        'arti' => (string) ($data['arti'] ?? ''),
                        'jumlah_ayat' => (int) ($data['jumlahAyat'] ?? count($ayatList)),
                        'tempat_turun' => (string) ($data['tempatTurun'] ?? 'Mekah'),
                        'audio_full' => $data['audioFull']['05'] ?? ($data['audioFull']['01'] ?? null),
                        'ayat_json' => $ayatList,
                    ]
                );

                return $this->formatSurahModel($saved);
            }
        } catch (\Throwable) {
            // Lanjut ke fallback offline di bawah
        }

        return $this->fallbackSurahDetail($nomor);
    }

    /**
     * Mengambil satu ayat spesifik untuk latihan tajwid.
     */
    public function getAyah(int $surahNomor, int $ayatNomor): array
    {
        $surah = $this->getSurah($surahNomor);
        $ayahs = $surah['ayat'] ?? [];

        foreach ($ayahs as $ayat) {
            if ((int) $ayat['nomorAyat'] === $ayatNomor) {
                return [
                    'surah' => $surah,
                    'ayat' => $ayat,
                ];
            }
        }

        return [
            'surah' => $surah,
            'ayat' => $ayahs[0] ?? [
                'nomorAyat' => 1,
                'teksArab' => '',
                'teksTajwidHtml' => '',
                'teksLatin' => '',
                'teksIndonesia' => 'Surat ini belum tersedia di cache offline.',
                'audio' => null,
            ],
        ];
    }

    private function formatSurahModel(CachedSurah $model): array
    {
        return [
            'nomor' => $model->nomor,
            'nama' => $model->nama_arab,
            'namaLatin' => $model->nama_latin,
            'arti' => $model->arti,
            'jumlahAyat' => $model->jumlah_ayat,
            'tempatTurun' => $model->tempat_turun,
            'audioFull' => $model->audio_full,
            'ayat' => $model->ayat_json ?? [],
            'tersedia_offline' => true,
            'sumber' => 'database_cache',
        ];
    }

    /**
     * Fallback offline lengkap untuk surat-surat latihan utama (Al-Fatihah & surat pendek Juz 30).
     */
    private function fallbackSurahList(): array
    {
        return array_map(fn (array $s) => [
            'nomor' => $s['nomor'],
            'nama' => $s['nama'],
            'namaLatin' => $s['namaLatin'],
            'jumlahAyat' => $s['jumlahAyat'],
            'tempatTurun' => $s['tempatTurun'],
            'arti' => $s['arti'],
            'audioFull' => null,
        ], array_values($this->builtInSurahs()));
    }

    private function fallbackSurahDetail(int $nomor): array
    {
        $all = $this->builtInSurahs();

        if (! isset($all[$nomor])) {
            return [
                'nomor' => $nomor,
                'nama' => '',
                'namaLatin' => "Surat ke-{$nomor}",
                'arti' => 'Belum Tersimpan Offline',
                'jumlahAyat' => 0,
                'tempatTurun' => '-',
                'audioFull' => null,
                'ayat' => [],
                'tersedia_offline' => false,
                'sumber' => 'offline_unavailable',
            ];
        }

        $chosen = $all[$nomor];
        $chosen['ayat'] = array_map(function (array $a) {
            $a['teksTajwidHtml'] = TajwidRuleEngine::toHighlightedHtml($a['teksArab']);
            $a['audio'] = $a['audio'] ?? null;

            return $a;
        }, $chosen['ayat']);

        $chosen['audioFull'] = null;
        $chosen['tersedia_offline'] = true;
        $chosen['sumber'] = 'offline_fallback';

        return $chosen;
    }

    private function builtInSurahs(): array
    {
        return [
            1 => [
                'nomor' => 1,
                'nama' => 'الفاتحة',
                'namaLatin' => 'Al-Fatihah',
                'arti' => 'Pembukaan',
                'jumlahAyat' => 7,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', 'teksLatin' => 'Bismillāhir-raḥmānir-raḥīm(i).', 'teksIndonesia' => 'Dengan nama Allah Yang Maha Pengasih, Maha Penyayang.'],
                    ['nomorAyat' => 2, 'teksArab' => 'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ', 'teksLatin' => 'Al-ḥamdu lillāhi rabbil-‘ālamīn(a).', 'teksIndonesia' => 'Segala puji bagi Allah, Tuhan semesta alam.'],
                    ['nomorAyat' => 3, 'teksArab' => 'الرَّحْمَٰنِ الرَّحِيمِ', 'teksLatin' => 'Ar-raḥmānir-raḥīm(i).', 'teksIndonesia' => 'Yang Maha Pengasih, Maha Penyayang.'],
                    ['nomorAyat' => 4, 'teksArab' => 'مَالِكِ يَوْمِ الدِّينِ', 'teksLatin' => 'Māliki yaumid-dīn(i).', 'teksIndonesia' => 'Pemilik hari Pembalasan.'],
                    ['nomorAyat' => 5, 'teksArab' => 'إِيَّاكَ نَعْبُدُ وَإِيَّاكَ نَسْتَعِينُ', 'teksLatin' => 'Iyyāka na‘budu wa iyyāka nasta‘īn(u).', 'teksIndonesia' => 'Hanya kepada Engkaulah kami menyembah dan hanya kepada Engkaulah kami mohon pertolongan.'],
                    ['nomorAyat' => 6, 'teksArab' => 'اهْدِنَا الصِّرَاطَ الْمُسْتَقِيمَ', 'teksLatin' => 'Ihdinaṣ-ṣirāṭal-mustaqīm(a).', 'teksIndonesia' => 'Bimbinglah kami ke jalan yang lurus.'],
                    ['nomorAyat' => 7, 'teksArab' => 'صِرَاطَ الَّذِينَ أَنْعَمْتَ عَلَيْهِمْ غَيْرِ الْمَغْضُوبِ عَلَيْهِمْ وَلَا الضَّالِّينَ', 'teksLatin' => 'Ṣirāṭallażīna an‘amta ‘alaihim gairil-magḍūbi ‘alaihim wa laḍ-ḍāllīn(a).', 'teksIndonesia' => '(Yaitu) jalan orang-orang yang telah Engkau beri nikmat kepadanya; bukan (jalan) mereka yang dimurkai, dan bukan (pula jalan) mereka yang sesat.'],
                ],
            ],
            108 => [
                'nomor' => 108,
                'nama' => 'الكوثر',
                'namaLatin' => 'Al-Kautsar',
                'arti' => 'Nikmat Yang Banyak',
                'jumlahAyat' => 3,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'إِنَّا أَعْطَيْنَاكَ الْكَوْثَرَ', 'teksLatin' => 'Innā a‘ṭainākal-kauṡar(a).', 'teksIndonesia' => 'Sesungguhnya Kami telah memberimu (Nabi Muhammad) nikmat yang banyak.'],
                    ['nomorAyat' => 2, 'teksArab' => 'فَصَلِّ لِرَبِّكَ وَانْحَرْ', 'teksLatin' => 'Faṣalli lirabbika wanḥar.', 'teksIndonesia' => 'Maka, laksanakanlah salat karena Tuhanmu dan berkurbanlah!'],
                    ['nomorAyat' => 3, 'teksArab' => 'إِنَّ شَانِئَكَ هُوَ الْأَبْتَرُ', 'teksLatin' => 'Inna syāni’aka huwal-abtar(u).', 'teksIndonesia' => 'Sesungguhnya orang yang membencimu, dialah yang terputus (dari rahmat Allah).'],
                ],
            ],
            109 => [
                'nomor' => 109,
                'nama' => 'الكافرون',
                'namaLatin' => 'Al-Kafirun',
                'arti' => 'Orang-Orang Kafir',
                'jumlahAyat' => 6,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'قُلْ يَا أَيُّهَا الْكَافِرُونَ', 'teksLatin' => 'Qul yā ayyuhal-kāfirūn(a).', 'teksIndonesia' => 'Katakanlah (Nabi Muhammad), “Wahai orang-orang kafir,'],
                    ['nomorAyat' => 2, 'teksArab' => 'لَا أَعْبُدُ مَا تَعْبُدُونَ', 'teksLatin' => 'Lā a‘budu mā ta‘budūn(a).', 'teksIndonesia' => 'aku tidak akan menyembah apa yang kamu sembah.'],
                    ['nomorAyat' => 3, 'teksArab' => 'وَلَا أَنْتُمْ عَابِدُونَ مَا أَعْبُدُ', 'teksLatin' => 'Wa lā antum ‘ābidūna mā a‘bud(u).', 'teksIndonesia' => 'Kamu juga bukan penyembah apa yang aku sembah.'],
                    ['nomorAyat' => 4, 'teksArab' => 'وَلَا أَنَا عَابِدٌ مَا عَبَدْتُمْ', 'teksLatin' => 'Wa lā ana ‘ābidum mā ‘abattum.', 'teksIndonesia' => 'Aku juga tidak pernah menjadi penyembah apa yang kamu sembah.'],
                    ['nomorAyat' => 5, 'teksArab' => 'وَلَا أَنْتُمْ عَابِدُونَ مَا أَعْبُدُ', 'teksLatin' => 'Wa lā antum ‘ābidūna mā a‘bud(u).', 'teksIndonesia' => 'Kamu tidak pernah (pula) menjadi penyembah apa yang aku sembah.'],
                    ['nomorAyat' => 6, 'teksArab' => 'لَكُمْ دِينُكُمْ وَلِيَ دِينِ', 'teksLatin' => 'Lakum dīnukum wa liya dīn(i).', 'teksIndonesia' => 'Untukmu agamamu dan untukku agamaku.”'],
                ],
            ],
            110 => [
                'nomor' => 110,
                'nama' => 'النصر',
                'namaLatin' => 'An-Nashr',
                'arti' => 'Pertolongan',
                'jumlahAyat' => 3,
                'tempatTurun' => 'Madinah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'إِذَا جَاءَ نَصْرُ اللَّهِ وَالْفَتْحُ', 'teksLatin' => 'Iżā jā’a naṣrullāhi wal-fatḥ(u).', 'teksIndonesia' => 'Apabila telah datang pertolongan Allah dan kemenangan,'],
                    ['nomorAyat' => 2, 'teksArab' => 'وَرَأَيْتَ النَّاسَ يَدْخُلُونَ فِي دِينِ اللَّهِ أَفْوَاجًا', 'teksLatin' => 'Wa ra’aitan-nāsa yadkhulūna fī dīnillāhi afwājā(n).', 'teksIndonesia' => 'dan engkau melihat manusia berbondong-bondong masuk agama Allah,'],
                    ['nomorAyat' => 3, 'teksArab' => 'فَسَبِّحْ بِحَمْدِ رَبِّكَ وَاسْتَغْفِرْهُ ۚ إِنَّهُ كَانَ تَوَّابًا', 'teksLatin' => 'Fasabbiḥ biḥamdi rabbika wastagfirh(u), innahū kāna tawwābā(n).', 'teksIndonesia' => 'bertasbihlah dengan memuji Tuhanmu dan mohonlah ampun kepada-Nya. Sesungguhnya Dia Maha Penerima tobat.'],
                ],
            ],
            112 => [
                'nomor' => 112,
                'nama' => 'الإخلاص',
                'namaLatin' => 'Al-Ikhlas',
                'arti' => 'Ikhlas',
                'jumlahAyat' => 4,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'قُلْ هُوَ اللَّهُ أَحَدٌ', 'teksLatin' => 'Qul huwallāhu aḥad(un).', 'teksIndonesia' => 'Katakanlah (Nabi Muhammad), “Dialah Allah Yang Maha Esa.'],
                    ['nomorAyat' => 2, 'teksArab' => 'اللَّهُ الصَّمَدُ', 'teksLatin' => 'Allāhuṣ-ṣamad(u).', 'teksIndonesia' => 'Allah tempat meminta segala sesuatu.'],
                    ['nomorAyat' => 3, 'teksArab' => 'لَمْ يَلِدْ وَلَمْ يُولَدْ', 'teksLatin' => 'Lam yalid wa lam yūlad.', 'teksIndonesia' => 'Dia tidak beranak dan tidak pula diperanakkan,'],
                    ['nomorAyat' => 4, 'teksArab' => 'وَلَمْ يَكُنْ لَهُ كُفُوًا أَحَدٌ', 'teksLatin' => 'Wa lam yakul lahū kufuwan aḥad(un).', 'teksIndonesia' => 'serta tidak ada sesuatu pun yang setara dengan-Nya.”'],
                ],
            ],
            113 => [
                'nomor' => 113,
                'nama' => 'الفلق',
                'namaLatin' => 'Al-Falaq',
                'arti' => 'Subuh',
                'jumlahAyat' => 5,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'قُلْ أَعُوذُ بِرَبِّ الْفَلَقِ', 'teksLatin' => 'Qul a‘ūżu birabbil-falaq(i).', 'teksIndonesia' => 'Katakanlah (Nabi Muhammad), “Aku berlindung kepada Tuhan yang (menjaga) fajar (subuh)'],
                    ['nomorAyat' => 2, 'teksArab' => 'مِنْ شَرِّ مَا خَلَقَ', 'teksLatin' => 'Min syarri mā khalaq(a).', 'teksIndonesia' => 'dari kejahatan (makhluk yang) Dia ciptakan,'],
                    ['nomorAyat' => 3, 'teksArab' => 'وَمِنْ شَرِّ غَاسِقٍ إِذَا وَقَبَ', 'teksLatin' => 'Wa min syarri gāsiqin iżā waqab(a).', 'teksIndonesia' => 'dari kejahatan malam apabila telah gelap gulita,'],
                    ['nomorAyat' => 4, 'teksArab' => 'وَمِنْ شَرِّ النَّفَّاثَاتِ فِي الْعُقَدِ', 'teksLatin' => 'Wa min syarrin-naffāṡāti fil-‘uqad(i).', 'teksIndonesia' => 'dari kejahatan perempuan-perempuan (penyihir) yang meniup pada buhul-buhul (talinya),'],
                    ['nomorAyat' => 5, 'teksArab' => 'وَمِنْ شَرِّ حَاسِدٍ إِذَا حَسَدَ', 'teksLatin' => 'Wa min syarri ḥāsidin iżā ḥasad(a).', 'teksIndonesia' => 'dan dari kejahatan orang yang dengki apabila dia dengki.”'],
                ],
            ],
            114 => [
                'nomor' => 114,
                'nama' => 'الناس',
                'namaLatin' => 'An-Nas',
                'arti' => 'Manusia',
                'jumlahAyat' => 6,
                'tempatTurun' => 'Mekah',
                'ayat' => [
                    ['nomorAyat' => 1, 'teksArab' => 'قُلْ أَعُوذُ بِرَبِّ النَّاسِ', 'teksLatin' => 'Qul a‘ūżu birabbin-nās(i).', 'teksIndonesia' => 'Katakanlah (Nabi Muhammad), “Aku berlindung kepada Tuhan manusia,'],
                    ['nomorAyat' => 2, 'teksArab' => 'مَلِكِ النَّاسِ', 'teksLatin' => 'Malikin-nās(i).', 'teksIndonesia' => 'Raja manusia,'],
                    ['nomorAyat' => 3, 'teksArab' => 'إِلَٰهِ النَّاسِ', 'teksLatin' => 'Ilāhin-nās(i).', 'teksIndonesia' => 'sembahan manusia'],
                    ['nomorAyat' => 4, 'teksArab' => 'مِنْ شَرِّ الْوَسْوَاسِ الْخَنَّاسِ', 'teksLatin' => 'Min syarril-waswāsil-khannās(i).', 'teksIndonesia' => 'dari kejahatan (bisikan) setan yang bersembunyi,'],
                    ['nomorAyat' => 5, 'teksArab' => 'الَّذِي يُوَسْوِسُ فِي صُدُورِ النَّاسِ', 'teksLatin' => 'Allażī yuwaswisu fī ṣudūrin-nās(i).', 'teksIndonesia' => 'yang membisikkan (kejahatan) ke dalam dada manusia,'],
                    ['nomorAyat' => 6, 'teksArab' => 'مِنَ الْجِنَّةِ وَالنَّاسِ', 'teksLatin' => 'Minal-jinnati wan-nās(i).', 'teksIndonesia' => 'dari (golongan) jin dan manusia.”'],
                ],
            ],
        ];
    }
}
