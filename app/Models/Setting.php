<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const KEYS = [
        'center_name' => ['اسم المركز', 'المركز الطبي'],
        'phone' => ['هاتف المركز', ''],
        'address' => ['العنوان', ''],
        'currency' => ['العملة', 'ل.س'],
    ];

    protected $fillable = ['key', 'value'];

    public static function get(string $key): string
    {
        $all = once(fn () => self::pluck('value', 'key')->all());

        return $all[$key] ?? self::KEYS[$key][1] ?? '';
    }
}
