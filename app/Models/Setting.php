<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getAllCached(): array
    {
        return Cache::rememberForever('app_settings', function () {
            $rows = self::pluck('value', 'key')->toArray();
            $logoPath = $rows['business_logo'] ?? null;

            return [
                'business_name' => $rows['business_name'] ?? 'Dua Persada',
                'business_tagline' => $rows['business_tagline'] ?? 'Sayur & Sembako',
                'business_phone' => $rows['business_phone'] ?? '',
                'business_address' => $rows['business_address'] ?? '',
                'business_logo' => $logoPath,
                'business_logo_url' => $logoPath ? '/storage/' . ltrim($logoPath, '/') : null,
            ];
        });
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('app_settings');
    }
}
