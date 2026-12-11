<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'company_id',
        'employee_id',
        'full_name',
        'photo_path',
        'gender',
        'dob',
        'mobile',
        'email',
        'blood_group',
        'father_name',
        'marital_status',
        'husband_name',
        'address',
        'identification_mark',
        'joining_date',
        'department',
        'designation',
        'habits',
        'dependent',
        'prev_occ_history',
        'status',
    ];

    protected $casts = [
        'dob' => 'date',
        'joining_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getPhotoDataUriAttribute(): ?string
    {
        $path = $this->photo_path;
        if (!$path || !str_starts_with($path, 'employee-photos/') || str_contains($path, '..')) {
            return null;
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        if (!$disk->exists($path)) {
            return null;
        }

        $mime = $disk->mimeType($path);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function checkups()
    {
        return $this->hasMany(HealthCheckup::class)->latest();
    }
}
