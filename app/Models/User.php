<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nip_lama', 'name', 'email', 'nip_baru', 'fungsi', 'jabatan', 'password', 'is_jarkom', 'is_umum', 'id_ruang', 'id_satker', 'no_wa'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'nip_lama';

    public $incrementing = false;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_jarkom' => 'integer',
            'is_umum' => 'integer',
        ];
    }

    /**
     * Tujuan kanal notifikasi 'whatsapp' (format 62812...).
     */
    public function routeNotificationForWhatsapp(): ?string
    {
        return PhoneNumber::normalize($this->no_wa);
    }

    public function devices()
    {
        return $this->hasMany(Device::class, 'id_user', 'nip_lama');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'reported_by', 'nip_lama');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'id_ruang');
    }

    public function team()
    {
        return $this->belongsTo(Team::class, 'fungsi');
    }

    public function satker()
    {
        return $this->belongsTo(Satker::class, 'id_satker');
    }
}
