<?php

namespace SuperAdmin\Admin\Template;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use SuperAdmin\Admin\Auth\Database\Setting;
use SuperAdmin\Admin\Facades\Admin;
use Throwable;

/**
 * The colors of the panel: bright, dark, or those of the user's device.
 *
 * This is the default for the whole panel. What a user picks in the top bar
 * is kept in their browser and wins.
 */
class ColorMode
{
    public const LIGHT = 'light';

    public const DARK = 'dark';

    public const SYSTEM = 'system';

    /**
     * The modes, with the icon of each.
     */
    public const MODES = [self::LIGHT => 'icon-sun', self::DARK => 'icon-moon', self::SYSTEM => 'icon-desktop'];

    /**
     * Key in the admin_settings table.
     */
    public const SETTING = 'color_mode';

    protected const STORED = 'admin.color_mode.stored';

    /**
     * The mode chosen in the panel, or else that of config/admin.php.
     */
    public function current(): string
    {
        return $this->stored() ?? $this->configured();
    }

    public function configured(): string
    {
        return $this->normalize(config('admin.color_mode')) ?? self::LIGHT;
    }

    /**
     * Whether the mode was chosen on Admin > Panel settings.
     */
    public function isStored(): bool
    {
        return $this->stored() !== null;
    }

    /**
     * Save the mode for the whole panel. Null goes back to config/admin.php.
     */
    public function save(?string $mode): void
    {
        $model = $this->settingModel();
        $mode = $this->normalize($mode);

        if ($mode === null) {
            $model::query()->where('key', self::SETTING)->get()->each->delete();
        } else {
            $model::query()->updateOrCreate(['key' => self::SETTING], ['value' => $mode]);
        }

        request()->attributes->remove(self::STORED);
    }

    /**
     * The script that sets the colors before the page shows. It belongs in
     * <head>, above the style sheets.
     */
    public function script(): HtmlString
    {
        return new HtmlString(sprintf(
            '<script src="%s" data-color-mode="%s"></script>',
            e(Admin::asset('super-admin/js/color-mode.js').'?v='.\SuperAdmin\Admin\Admin::VERSION),
            $this->current()
        ));
    }

    protected function stored(): ?string
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::STORED)) {
            $stored = null;

            if (Admin::template()->canStore()) {
                try {
                    $stored = $this->normalize($this->settingModel()::query()->where('key', self::SETTING)->value('value'));
                } catch (Throwable) {
                    $stored = null;
                }
            }

            $attributes->set(self::STORED, $stored);
        }

        return $attributes->get(self::STORED);
    }

    protected function normalize(mixed $mode): ?string
    {
        $mode = is_string($mode) ? strtolower(trim($mode)) : null;
        $mode = $mode === 'auto' ? self::SYSTEM : $mode;

        return isset(self::MODES[$mode ?? '']) ? $mode : null;
    }

    /**
     * @return class-string<Model>
     */
    protected function settingModel(): string
    {
        return config('admin.database.settings_model', Setting::class);
    }
}
