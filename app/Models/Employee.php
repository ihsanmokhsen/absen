<?php

namespace App\Models;

use App\Support\AttendanceMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'name',
        'nip',
        'bidang',
        'sort_order',
        'is_pppk',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'is_pppk' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        return $this->name.($this->is_pppk ? ' (PPPK)' : '');
    }

    /**
     * Pisahkan nama dan gelar belakang untuk tampilan, misalnya
     * "Johny Ericson Ataupah, SP., MM" menjadi nama "Johny Ericson Ataupah" dan gelar "SP., MM".
     *
     * @return array{name: string, title: string|null}
     */
    public function nameParts(): array
    {
        $parts = explode(',', $this->name, 2);
        $title = isset($parts[1]) ? trim($parts[1]) : '';

        return [
            'name' => trim($parts[0]),
            'title' => $title !== '' ? $title : null,
        ];
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return list<string>
     */
    public static function bidangOptions(): array
    {
        return AttendanceMeta::bidang();
    }
}
