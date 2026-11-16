<?php

namespace App\Support\Documents;

use Throwable;

/**
 * Pembungkus pembuat matriks QR code.
 *
 * Memakai pustaka chillerlan/php-qrcode bila terpasang (composer require chillerlan/php-qrcode).
 * Bila belum terpasang, mengembalikan null sehingga dokumen tetap dibuat dengan URL verifikasi tertulis.
 */
class QrMatrix
{
    /**
     * @return array<int, array<int, bool>>|null
     */
    public static function for(string $data): ?array
    {
        if (! class_exists(\chillerlan\QRCode\QRCode::class)) {
            return null;
        }

        try {
            $options = new \chillerlan\QRCode\QROptions([
                'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
                'addQuietzone' => true,
                'quietzoneSize' => 2,
            ]);

            $matrix = (new \chillerlan\QRCode\QRCode($options))
                ->addByteSegment($data)
                ->getQRMatrix()
                ->getMatrix(true);

            return array_map(fn (array $row) => array_map(fn ($cell) => (bool) $cell, $row), $matrix);
        } catch (Throwable) {
            return null;
        }
    }
}
