<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'nim';

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nim',
        'name',
        'major',
        'no_hp',
        'email',
        'address',
    ];

    /**
     * Get the user associated with the member.
     */
    public function user()
    {
        return $this->hasOne(User::class, 'nim', 'nim');
    }

    /**
     * Get the loans for the member.
     */
    public function loans()
    {
        return $this->hasMany(Loan::class, 'nim', 'nim');
    }
}
