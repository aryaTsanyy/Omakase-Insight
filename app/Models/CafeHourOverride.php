<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Satu tanggal boleh punya beberapa baris (beberapa rentang jam).
#[Fillable(['date', 'open_time', 'close_time', 'is_closed', 'preset'])]
class CafeHourOverride extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_closed' => 'boolean',
        ];
    }
}
