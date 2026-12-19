<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi AI Gratis / Free-Tier untuk Tashih Tajwid
    |--------------------------------------------------------------------------
    |
    | 1. GEMINI_API_KEY (Disarankan - Gratis di https://aistudio.google.com)
    |    Mampu mendengar audio bacaan langsung & mengoreksi tajwid (mad, ghunnah,
    |    qalqalah, makhraj) secara multimodal.
    |
    | 2. GROQ_API_KEY (Opsional / Cadangan - Gratis di https://console.groq.com)
    |    Transkripsi suara Bahasa Arab super cepat dengan Whisper Large v3 Turbo
    |    + analisis tajwid via Llama 3.3.
    |
    | 3. Tanpa API Key (Otomatis aktif jika keduanya kosong):
    |    Menggunakan Web Speech API browser (ar-SA) + Mesin Kaidah Tajwid Lokal.
    |
    */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'whisper_model' => env('GROQ_WHISPER_MODEL', 'whisper-large-v3-turbo'),
        'llm_model' => env('GROQ_LLM_MODEL', 'llama-3.3-70b-versatile'),
    ],

    'quran_api' => [
        'equran_base' => env('EQURAN_API_BASE', 'https://equran.id/api/v2'),
        'alquran_cloud_base' => env('ALQURAN_CLOUD_BASE', 'https://api.alquran.cloud/v1'),
    ],
];
