<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReturnModel extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'returns';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'loan_id',
        'return_date',
        'day_late',
        'charge',
        'note',
        'id_user',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'day_late' => 'integer',
            'charge' => 'decimal:2',
        ];
    }

    /**
     * Get the loan that owns the return.
     */
    public function loan()
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    /**
     * Get the user (admin/staff) who confirmed the return.
     */
    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
