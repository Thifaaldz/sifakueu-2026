<?php

namespace App\Filament\Support;

use Filament\Facades\Filament;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Mengganti tabel generik Filament dengan tampilan kartu pada panel tertentu.
 * Aksi baris (modal, konfirmasi) tetap dipakai apa adanya di bawah setiap kartu.
 */
class CardTable
{
    /**
     * @param  array<string, int>  $grid  kolom grid per breakpoint, mis. ['md' => 2, 'xl' => 3]
     * @param  list<string>|null  $panels  panel yang memakai kartu; null = semua panel
     */
    public static function apply(Table $table, string $view, array $grid = ['md' => 2], ?array $panels = ['mahasiswa']): Table
    {
        if ($panels !== null && ! in_array(Filament::getCurrentPanel()?->getId(), $panels, true)) {
            return $table;
        }

        return $table
            ->columns([Tables\Columns\Layout\View::make($view)])
            ->contentGrid($grid)
            ->recordUrl(null);
    }
}
