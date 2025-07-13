<?php

namespace App\Models;

use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;
use App\Enums\UserActiveStatusEnum;
use Modules\Quotation\App\Models\Quotation;
use Modules\WindowDepartment\App\Models\Department;
use Modules\WindowProject\App\Models\Project;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;
use Jeffgreco13\FilamentBreezy\Traits\TwoFactorAuthenticatable;


class User extends Authenticatable implements FilamentUser, MustVerifyEmail, HasAvatar, HasName, HasMedia{

    use HasApiTokens,
        HasFactory,
        Notifiable,
        // Bỏ HasUuids nếu không muốn sử dụng UUID
        // HasUuids,
        InteractsWithMedia;

    // ** Bắt đầu: khi nào chạy migrate xong thì mở ra
    use HasRoles, HasPanelShield;

    // ** Kết thúc: khi nào chạy migrate xong thì mở ra

    use softDeletes;

    protected static function boot(){
        parent::boot();
        static::created(function ($user){
            if (Schema::hasTable('roles')){
                $user->assignRole('panel_user');
            }
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable
        = [
            'email',
            'full_name',
            'password',
            'phone',
            'department_id',
            'is_active',
        ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden
        = [
            'password',
            'remember_token',
        ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts
        = [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active' => UserActiveStatusEnum::class,
        ];

    public function getFilamentName()
    : string{
        return $this->full_name ?? $this->email;
    }

    public function canAccessPanel(Panel $panel)
    : bool{
        return TRUE;
    }

    public function getFilamentAvatarUrl()
    : ?string{
        return $this->getMedia('avatars')?->first()?->getUrl() ?? $this->getMedia('avatars')
                                                                       ?->first()
                                                                       ?->getUrl('thumb') ?? NULL;
    }

    public function getNameAttribute(){
        return "{$this->full_name}";
    }

    public function isSuperAdmin()
    : bool{
        return $this->hasRole(config('filament-shield.super_admin.name'));
    }

    public function registerMediaConversions(Media|null $media = NULL)
    : void{
        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 300, 300)
            ->nonQueued();
    }

    /**
     * WindowDepartment module - Lấy chi tiết phòng ban
     *
     *
     */
    public function department()
    : BelongsTo{
        return $this->belongsTo(Department::class);

    }

    /**
     * Quotation module - Lấy danh sách báo giá
     *
     *
     */
    public function quotations()
    : HasMany{
        return $this->hasMany(Quotation::class, 'created_by');
    }

    /**
     * WindowProject module - Lấy danh sách dự án
     *
     *
     */
    // public function projects()
    // : HasMany{
    //     return $this->hasMany(Project::class);
    // }

    public function projects()
    : BelongsToMany{
        return $this->belongsToMany(Project::class, 'project_users');
    }

}
