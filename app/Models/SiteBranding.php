<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SiteBranding extends Model
{
    public const ID = 1;

    private const DEFAULT_LOGO = 'kurti-college.png';

    private const DEFAULT_LOGO_SIZE = [525, 526];

    protected $table = 'site_branding';

    public $timestamps = false;

    protected $fillable = ['display_name', 'show_logo', 'logo_path'];

    protected function casts(): array
    {
        return ['show_logo' => 'boolean'];
    }

    public static function forRequest(Request $request): self
    {
        $attributes = $request->attributes;

        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, self::query()->findOrFail(self::ID));
        }

        return $attributes->get(self::class);
    }

    public function logoFile(): string
    {
        return once(function () {
            $disk = Storage::disk('local');

            return $this->logo_path && $disk->exists($this->logo_path)
                ? $disk->path($this->logo_path)
                : public_path(self::DEFAULT_LOGO);
        });
    }

    public function hasCustomLogo(): bool
    {
        return $this->logoFile() !== public_path(self::DEFAULT_LOGO);
    }

    /** @return array{int, int} */
    public function logoDimensions(): array
    {
        return once(function () {
            // The file may have been replaced by another request while this page was rendering.
            $size = $this->hasCustomLogo() ? @getimagesize($this->logoFile()) : false;

            return $size ? [$size[0], $size[1]] : self::DEFAULT_LOGO_SIZE;
        });
    }
}
