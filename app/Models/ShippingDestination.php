<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingDestination extends Model
{
    use HasFactory;

    protected $fillable = [
        'rajaongkir_id',
        'type',
        'province_name',
        'city_name',
        'district_name',
        'subdistrict_name',
        'postal_code',
        'raw_name',
    ];

    /**
     * Format ringkas alamat destinasi untuk ditampilkan di UI.
     */
    public function getDisplayLabelAttribute(): string
    {
        if (! empty($this->raw_name)) {
            return $this->raw_name;
        }

        return implode(', ', array_filter([
            $this->subdistrict_name,
            $this->district_name,
            $this->city_name,
            $this->province_name,
            $this->postal_code,
        ]));
    }

    /**
     * Cari destinasi yang sudah tersimpan di cache DB lokal.
     */
    public static function searchCached(string $keyword, int $limit = 10)
    {
        $terms = array_values(array_filter(preg_split('/\s+/', trim($keyword))));
        if (empty($terms)) {
            return collect();
        }

        $query = self::query();
        foreach ($terms as $term) {
            $query->where(function ($q) use ($term) {
                $q->where('raw_name', 'like', "%{$term}%")
                  ->orWhere('subdistrict_name', 'like', "%{$term}%")
                  ->orWhere('district_name', 'like', "%{$term}%")
                  ->orWhere('city_name', 'like', "%{$term}%")
                  ->orWhere('province_name', 'like', "%{$term}%")
                  ->orWhere('postal_code', 'like', "%{$term}%");
            });
        }

        return $query->limit($limit)->get();
    }
}

