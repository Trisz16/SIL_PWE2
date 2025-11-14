<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loan extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'date_loan',
        'nim',
        'return_date',
        'loan_status',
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
            'date_loan' => 'date',
            'return_date' => 'date',
        ];
    }

    /**
     * Get the member that owns the loan.
     */
    public function member()
    {
        return $this->belongsTo(Member::class, 'nim', 'nim');
    }

    /**
     * Get the user (admin/staff) who confirmed the loan.
     */
    public function confirmedBy()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Get the loaning details for the loan.
     */
    public function loaningDetails()
    {
        return $this->hasMany(LoaningDetail::class, 'loan_id');
    }

    /**
     * Get the return record for the loan.
     */
    public function return()
    {
        return $this->hasOne(ReturnModel::class, 'loan_id');
    }
}
