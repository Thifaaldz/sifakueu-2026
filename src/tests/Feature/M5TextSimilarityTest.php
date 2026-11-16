<?php

use App\Support\Profiling\TextSimilarity;

function m5Similarity(): TextSimilarity
{
    return app(TextSimilarity::class)->fit([
        'Pengolahan Citra Pengolahan Citra',
        'Kecerdasan Artifisial Kecerdasan Artifisial',
        'Jaringan Komputer Jaringan Komputer',
        'Basis Data Basis Data',
        'Analisis dan Perancangan Sistem Informasi',
        'Audit dan Kendali Sistem Informasi',
    ]);
}

it('cocokkan publikasi berbahasa Inggris dengan MK berbahasa Indonesia', function () {
    $text = m5Similarity();
    $paper = 'Convolutional Neural Network for Medical Image Classification';

    expect($text->strength($paper, 'Pengolahan Citra Pengolahan Citra'))->toBeGreaterThan(0.5)
        ->and($text->strength($paper, 'Kecerdasan Artifisial Kecerdasan Artifisial'))->toBeGreaterThan(0.3)
        ->and($text->strength($paper, 'Jaringan Komputer Jaringan Komputer'))->toBe(0.0);
});

it('mengabaikan kata umum seperti dan, sistem, dan is', function () {
    $text = m5Similarity();

    expect($text->tokenize('this method is efficient and it is robust'))->not->toContain('is', 'and')
        ->and($text->strength('rancang bangun sistem dan aplikasi', 'Audit dan Kendali Sistem Informasi'))->toBe(0.0);
});

it('menghitung frasa yang berulang', function () {
    expect(array_count_values(m5Similarity()->tokenize('Basis Data Basis Data'))['c_database'])->toBe(2);
});

it('tidak menganggap Amazon Web Services sebagai pengembangan web', function () {
    expect(m5Similarity()->tokenize('AWS Certified Machine Learning, Amazon Web Services'))->not->toContain('c_web');
});
