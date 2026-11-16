<?php

return [
    'matching' => [
        // Komponen matriks dosen-MK. rumpun/history/publication/certification diambil dari DosenProfilingService.
        'weights' => [
            'rumpun' => 0.25,
            'history' => 0.30,
            'publication' => 0.20,
            'certification' => 0.15,
            'preference' => 0.10,
        ],
        'threshold' => 60,
    ],
    'workload' => [
        'high_threshold' => 16,
        'overload_threshold' => 20,
        'penalties' => [
            'low' => 0,
            'normal' => 0,
            'high' => 10,
            'overload' => 25,
        ],
    ],
    'location' => [
        'expires_minutes' => 180,
    ],

    'profiling' => [
        // Bobot komponen bukti per kategori hasil profiling (total 1.0).
        'weights' => [
            'rumpun' => ['teaching' => 0.30, 'keahlian' => 0.20, 'publication' => 0.20, 'certification' => 0.15, 'education' => 0.10, 'industry' => 0.05],
            'mata_kuliah' => ['teaching' => 0.40, 'publication' => 0.20, 'certification' => 0.20, 'keahlian' => 0.10, 'education' => 0.05, 'industry' => 0.05],
            'pembimbing' => ['publication' => 0.35, 'keahlian' => 0.25, 'supervision' => 0.20, 'education' => 0.10, 'certification' => 0.05, 'industry' => 0.05],
            'penguji' => ['teaching' => 0.25, 'publication' => 0.25, 'keahlian' => 0.20, 'examination' => 0.15, 'certification' => 0.10, 'education' => 0.05],
        ],

        // Cosine similarity >= nilai ini dianggap cocok penuh (teks pendek jarang mencapai 1.0).
        'similarity_full_match' => 0.45,
        // Di bawah nilai ini kemiripan dianggap noise.
        'similarity_floor' => 0.08,

        // Riwayat mengajar: hanya N semester sebelum semester acuan, bobot meluruh per semester.
        'teaching_lookback_semesters' => 6,
        'teaching_recency_decay' => 0.85,
        // Riwayat tanpa semester (mis. impor SIM) dianggap sejauh N semester ke belakang.
        'teaching_unknown_semester_distance' => 3,

        // Publikasi lebih dari N tahun bobotnya dikali faktor ini.
        'publication_recent_years' => 5,
        'publication_old_factor' => 0.5,

        'degree_weights' => ['S3' => 1.0, 'S2' => 0.8, 'S1' => 0.5],
        'keahlian_level_weights' => ['expert' => 1.0, 'advanced' => 0.85, 'intermediate' => 0.65, 'beginner' => 0.4],
        'keahlian_pending_factor' => 0.5,

        // Jumlah hasil teratas yang disimpan per kategori.
        'keep_top' => [
            'rumpun' => 10,
            'mata_kuliah' => 15,
            'pembimbing' => 10,
            'penguji' => 10,
        ],

        // Istilah Indonesia & Inggris dipetakan ke konsep yang sama agar publikasi berbahasa Inggris
        // tetap cocok dengan nama MK berbahasa Indonesia. Frasa terpanjang dicocokkan lebih dulu.
        'concepts' => [
            'artificial_intelligence' => ['artificial intelligence', 'kecerdasan buatan', 'kecerdasan artifisial', 'artificial inteligence', 'intelegensia buatan', 'ai'],
            'machine_learning' => ['machine learning', 'pembelajaran mesin', 'deep learning', 'pembelajaran mendalam', 'neural network', 'neural networks', 'jaringan saraf tiruan', 'random forest', 'svm', 'cnn', 'lstm'],
            'computer_vision' => ['computer vision', 'image processing', 'pengolahan citra', 'pengenalan citra', 'image classification', 'klasifikasi citra', 'citra digital', 'object detection', 'deteksi objek'],
            'nlp' => ['natural language processing', 'pemrosesan bahasa alami', 'text mining', 'analisis sentimen', 'sentiment analysis', 'information retrieval', 'temu kembali informasi'],
            'data_mining' => ['data mining', 'penambangan data', 'clustering', 'klasterisasi', 'classification', 'klasifikasi', 'association rule'],
            'data_science' => ['data science', 'sains data', 'big data', 'data analytics', 'analitik data', 'data warehouse', 'gudang data', 'business intelligence', 'intelegensia bisnis', 'statistik', 'statistics'],
            'database' => ['database', 'databases', 'basis data', 'sistem basis data', 'sql', 'nosql', 'data modeling', 'pemodelan data', 'data engineering'],
            'software_engineering' => ['software engineering', 'rekayasa perangkat lunak', 'software development', 'pengembangan perangkat lunak', 'software testing', 'pengujian perangkat lunak', 'software quality', 'software quality assurance', 'requirements engineering', 'rekayasa kebutuhan', 'sdlc', 'agile', 'scrum'],
            'web' => ['web', 'pemrograman web', 'web application', 'aplikasi web', 'laravel', 'api', 'rest api', 'frontend', 'backend'],
            'mobile' => ['mobile', 'android', 'ios', 'pemrograman mobile', 'aplikasi mobile', 'mobile application', 'flutter'],
            'programming' => ['programming', 'pemrograman', 'algoritma', 'algorithm', 'algorithms', 'struktur data', 'data structure', 'data structures', 'object oriented', 'berorientasi objek'],
            'network' => ['computer network', 'computer networks', 'jaringan komputer', 'network', 'networking', 'jaringan', 'wireless', 'nirkabel', 'routing', 'sdn', '5g', 'cisco', 'ccna'],
            'security' => ['cyber security', 'cybersecurity', 'keamanan siber', 'information security', 'keamanan informasi', 'network security', 'keamanan jaringan', 'kriptografi', 'cryptography', 'digital forensics', 'forensik digital', 'intrusion detection', 'malware', 'penetration testing', 'ethical hacking', 'ceh'],
            'iot' => ['internet of things', 'iot', 'embedded system', 'embedded systems', 'sistem tertanam', 'sensor', 'mikrokontroler', 'microcontroller', 'arduino', 'raspberry'],
            'information_system' => ['information system', 'information systems', 'sistem informasi', 'management information system', 'sistem informasi manajemen', 'academic information system', 'sistem informasi akademik'],
            'enterprise' => ['enterprise architecture', 'arsitektur enterprise', 'enterprise system', 'sistem enterprise', 'erp', 'enterprise resource planning', 'togaf', 'business process', 'proses bisnis', 'bpmn'],
            'it_governance' => ['it governance', 'tata kelola ti', 'tata kelola teknologi informasi', 'cobit', 'itil', 'audit sistem informasi', 'audit ti', 'risk management', 'manajemen risiko', 'manajemen layanan ti', 'it service management'],
            'ebusiness' => ['e-business', 'e business', 'ebusiness', 'e-commerce', 'e commerce', 'bisnis digital', 'digital business', 'electronic commerce'],
            'hci' => ['human computer interaction', 'interaksi manusia komputer', 'user experience', 'ux', 'user interface', 'usability', 'ui ux'],
            'project_management' => ['project management', 'manajemen proyek', 'pmp'],
            'cloud' => ['amazon web services', 'cloud computing', 'komputasi awan', 'cloud', 'aws', 'azure', 'devops', 'docker', 'kubernetes'],
            'research_method' => ['research methodology', 'metodologi penelitian', 'metode penelitian'],
            'mathematics' => ['matematika', 'mathematics', 'kalkulus', 'calculus', 'aljabar linier', 'linear algebra', 'matematika diskrit', 'discrete mathematics'],
            'game' => ['game development', 'pengembangan game', 'game', 'gamification', 'gamifikasi'],
            'operating_system' => ['operating system', 'operating systems', 'sistem operasi', 'arsitektur komputer', 'computer architecture', 'organisasi komputer'],
        ],

        // Konsep turunan juga menyumbang konsep induknya (mis. computer vision -> AI).
        'concept_parents' => [
            'machine_learning' => 'artificial_intelligence',
            'computer_vision' => 'artificial_intelligence',
            'nlp' => 'artificial_intelligence',
            'data_mining' => 'data_science',
            'web' => 'software_engineering',
            'mobile' => 'software_engineering',
            'enterprise' => 'information_system',
            'it_governance' => 'information_system',
            'ebusiness' => 'information_system',
            'iot' => 'network',
        ],

        // Kata umum yang tidak membedakan bidang (ID + EN).
        'stopwords' => [
            'dan', 'atau', 'yang', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'dalam', 'sebagai', 'oleh', 'terhadap', 'serta', 'tentang', 'menggunakan', 'berbasis', 'studi', 'kasus', 'metode', 'model', 'penerapan', 'implementasi', 'analisis', 'perancangan', 'rancang', 'bangun', 'pengembangan', 'sistem', 'aplikasi', 'dasar', 'pengantar', 'lanjut', 'lanjutan', 'topik', 'kapita', 'selekta', 'teknologi', 'informatika', 'komputer', 'universitas', 'fakultas', 'pada', 'ini', 'itu', 'adalah', 'akan', 'bagi', 'secara', 'para', 'tim', 'sertifikasi', 'certified', 'certificate', 'professional', 'associate',
            'the', 'a', 'an', 'of', 'for', 'and', 'or', 'in', 'on', 'to', 'with', 'by', 'from', 'using', 'based', 'study', 'case', 'approach', 'method', 'methods', 'system', 'systems', 'application', 'applications', 'analysis', 'design', 'development', 'implementation', 'is', 'are', 'its', 'at', 'as', 'into', 'toward', 'towards', 'new', 'technology', 'topics', 'topic', 'introduction', 'advanced', 'i', 'ii', 'iii', '1', '2', '3',
        ],
    ],
];
