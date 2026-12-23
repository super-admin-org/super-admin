<?php

namespace SuperAdmin\Admin\Console;

use Illuminate\Console\Command;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Manual\ManualManager;

class ManualCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'admin:manual
        {--show : Show the user manuals}
        {--hide : Hide the user manuals}
        {--super-admin= : Manuals of the pages of the panel and its extensions: show or hide}
        {--project= : Manuals of the pages of your application: show or hide}
        {--language= : Language of the manuals: english, bangla or both}
        {--reset : Forget the settings chosen in the admin panel and use config/admin.php}
        {--menu : Add the "Panel settings" item to the Admin menu and the auth/panel path to the "Auth management" permission}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show or change the user manuals of the admin pages, or add the Panel settings menu item';

    public function handle(): int
    {
        $manuals = Admin::manual();

        if ($this->option('menu')) {
            $this->installMenu();
        }

        $language = $this->option('language');
        $groups = [];

        foreach (['super-admin' => ManualManager::GROUP_PANEL, 'project' => ManualManager::GROUP_PROJECT] as $option => $group) {
            $value = $this->option($option);

            if ($value === null) {
                continue;
            }

            if (! in_array($value, ['show', 'hide'], true)) {
                $this->error("Give --{$option} the value show or hide.");

                return self::FAILURE;
            }

            $groups[$group] = $value === 'show';
        }

        $changes = $this->option('show') || $this->option('hide') || $language !== null || $groups !== [] || $this->option('reset');

        if ($changes && ! $manuals->canStore()) {
            $this->error(admin_text('panel.not_migrated'));

            return self::FAILURE;
        }

        if ($this->option('reset')) {
            $manuals->forget();
        } elseif ($changes) {
            if ($language !== null && ! in_array($language, ManualManager::LANGUAGES, true)) {
                $this->error(admin_text('panel.unknown_language'));

                return self::FAILURE;
            }

            $enabled = $this->option('hide') ? false : ($this->option('show') ? true : $manuals->enabled());
            $manuals->save($enabled, $language ?? $manuals->language(), $manuals->hidden(), $groups);
        }

        $this->status($manuals);

        return self::SUCCESS;
    }

    protected function status(ManualManager $manuals): void
    {
        $hidden = $manuals->hidden();

        $this->table(['Setting', 'Value'], [
            ['Manuals', $manuals->enabled() ? 'shown' : 'hidden'],
            ['Super Admin pages', $manuals->groupEnabled(ManualManager::GROUP_PANEL) ? 'shown' : 'hidden'],
            ['Project pages', $manuals->groupEnabled(ManualManager::GROUP_PROJECT) ? 'shown' : 'hidden'],
            ['Language', $manuals->language()],
            ['Pages without a manual', $hidden === [] ? '-' : implode(', ', $hidden)],
            ['Set by', $manuals->isStored() ? 'admin panel (admin_settings)' : 'config/admin.php (manual)'],
            ['Panel may change it', $manuals->panelEnabled() ? 'yes' : 'no (manual.panel is false)'],
        ]);
    }

    protected function installMenu(): void
    {
        $menuModel = config('admin.database.menu_model');
        $permissionModel = config('admin.database.permissions_model');

        if ($menuModel::query()->where('uri', 'auth/panel')->exists()) {
            $this->line('Menu item "Panel settings" already exists.');
        } else {
            $parent = $menuModel::query()->where('uri', 'auth/menu')->value('parent_id') ?? 0;

            $menuModel::query()->create([
                'parent_id' => $parent,
                'order' => (int) $menuModel::query()->max('order') + 1,
                'title' => 'Panel settings',
                'icon' => 'icon-sliders-h',
                'uri' => 'auth/panel',
            ]);
            $this->info('Menu item "Panel settings" added.');
        }

        $permission = $permissionModel::query()->where('slug', 'auth.management')->first();

        if ($permission && ! str_contains((string) $permission->http_path, '/auth/panel')) {
            $permission->http_path = rtrim((string) $permission->http_path)."\r\n/auth/panel";
            $permission->save();
            $this->info('Path /auth/panel added to the "Auth management" permission.');
        }
    }
}
