<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'telefono',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function adminlte_image()
    {
        $name = trim($this->name ?? '');
        $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = $parts ? mb_strtoupper(mb_substr($parts[0], 0, 1)) : 'U';
        if (count($parts) > 1) {
            $initials .= mb_strtoupper(mb_substr(end($parts), 0, 1));
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            . '<rect width="128" height="128" rx="64" fill="#4f46e5"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" '
            . 'font-family="Arial, Helvetica, sans-serif" font-size="52" '
            . 'fill="#ffffff">' . e($initials) . '</text>'
            . '</svg>';

        return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
    }

    public function adminlte_desc()
    {
        return $this->roles->first()?->name ?? 'Usuario';
    }

    public function adminlte_profile_url()
    {
        return 'admin/profile';
    }

/**
     * Relación con almacenes (muchos a muchos)
     * Usando la tabla pivote almacen_user y las claves correctas
     */
    public function almacenes(): BelongsToMany
    {
        return $this->belongsToMany(Almacene::class, 'almacen_user', 'id_user', 'alm_id');
    }
    
    /**
     * Obtener el primer almacén del usuario (almacén principal)
     */
    public function almacenPrincipal()
    {
        return $this->almacenes()->first();
    }
    
    /**
     * Obtener el almacén marcado como principal
     */
    public function almacenPrincipalMarcado()
    {
        return $this->almacenes()->where('almacenes.alm_principal', 1)->first();
    }
    
    /**
     * Verificar si el usuario tiene acceso a un almacén específico
     */
    public function tieneAccesoAlmacen($almacenId): bool
    {
        return DB::table('almacen_user')
            ->where('id_user', $this->id)
            ->where('alm_id', $almacenId)
            ->exists();
    }
}
