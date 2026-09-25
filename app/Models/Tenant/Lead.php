<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Lead extends Model
{
    use HasFactory;

    protected $table = 'crm_leads';
    protected $connection = 'tenant';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'assigned_user_id',
        'first_name',
        'last_name',
        'company_name',
        'email',
        'phone',
        'status',
        'estimated_deal_value',
        'notes',
    ];

    protected $casts = [
        'estimated_deal_value' => 'decimal:2',
    ];

    protected $appends = [
        'full_name',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
