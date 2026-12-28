<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderResult extends Model
{
    protected $fillable = ['name', 'unit', 'min_value', 'max_value', 'value'];

    /** low | high | null */
    public function flag(): ?string
    {
        if ($this->min_value !== null && (float) $this->value < (float) $this->min_value) {
            return 'low';
        }

        return $this->max_value !== null && (float) $this->value > (float) $this->max_value ? 'high' : null;
    }
}
