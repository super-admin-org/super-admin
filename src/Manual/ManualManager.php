<?php

namespace SuperAdmin\Admin\Manual;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;
use SuperAdmin\Admin\Auth\Database\Setting;
use SuperAdmin\Admin\Facades\Admin;
use Throwable;

/**
 * The user manuals of the admin pages: which manual a page shows, in which
 * language, and the settings that show or hide them.
 *
 * A page's manual is, in this order: the one the application wrote with
 * Admin::manual(), the one an extension wrote, the panel's own, or a general
 * manual for a list, form, detail page or tree of a resource.
 *
 * Settings come from `admin.manual` in config/admin.php, unless an
 * administrator changed them on Admin > Panel settings (stored in the
 * settings table).
 */
class ManualManager
{
    public const LANGUAGES = ['english', 'bangla', 'both'];

    /**
     * Keys of the settings in the settings table.
     */
    public const SETTING_ENABLE = 'manual';

    public const SETTING_LANGUAGE = 'manual_language';

    public const SETTING_HIDDEN = 'manual_hidden';

    /**
     * The two kinds of pages, whose manuals are shown or hidden separately:
     * those of the panel and its extensions, and those of the application.
     * The setting of each is stored under `manual_` and its name.
     */
    public const GROUP_PANEL = 'super_admin';

    public const GROUP_PROJECT = 'project';

    public const GROUPS = [self::GROUP_PANEL, self::GROUP_PROJECT];

    /**
     * The website with the full manual.
     */
    public const SITE = 'https://super-admin.org/';

    /**
     * Texts around the manual, in English and Bangla.
     */
    protected const TEXTS = [
        'heading' => ['How to use this page', 'এই পেজটি কীভাবে ব্যবহার করবেন'],
        'needs' => ['Before you start', 'শুরু করার আগে'],
        'mark' => ['Show the steps on the page', 'পেজে ধাপগুলো দেখান'],
        'settings' => ['Manual settings', 'ম্যানুয়াল সেটিংস'],
        'docs' => ['Full manual with pictures', 'ছবিসহ পূর্ণ ম্যানুয়াল'],
        'docs_own' => ['Full manual', 'পূর্ণ ম্যানুয়াল'],
        'open' => ['Help for this page', 'এই পেজের সাহায্য'],
    ];

    /**
     * @var array<string, Manual>
     */
    protected array $manuals = [];

    /**
     * @var array<string, Manual>
     */
    protected array $extensionManuals = [];

    /**
     * Request attributes that keep what the page rendered and the stored
     * settings, so nothing carries over to the next request.
     */
    protected const SEEN = 'admin.manual.seen';

    protected const STORED = 'admin.manual.stored';

    protected const SKIP = 'admin.manual.skip';

    /**
     * Write the manual of a page of the application. The page is a path of the
     * panel without its prefix: `posts` for the list, `posts/form` for create
     * and edit, `posts/show` for the detail page.
     */
    public function add(string $page, Manual $manual): static
    {
        $this->manuals[$this->cleanPage($page)] = $manual;

        return $this;
    }

    /**
     * Write the manual of a page of an extension. A manual of the application
     * for the same page wins.
     */
    public function addForExtension(string $page, Manual $manual): static
    {
        $this->extensionManuals[$this->cleanPage($page)] = $manual;

        return $this;
    }

    /**
     * Remember that the page rendered a grid, form, show or tree, so a page
     * without its own manual gets the general one.
     */
    public function saw(string $kind): void
    {
        $seen = $this->seen();

        if (! in_array($kind, $seen, true)) {
            $seen[] = $kind;
            request()->attributes->set(self::SEEN, $seen);
        }
    }

    /**
     * Show no manual on the current page, such as a form opened inside a
     * dialog of another page.
     */
    public function skip(bool $skip = true): static
    {
        request()->attributes->set(self::SKIP, $skip);

        return $this;
    }

    /**
     * Whether the current page shows no manual because skip() was called.
     */
    public function skipped(): bool
    {
        return (bool) request()->attributes->get(self::SKIP, false);
    }

    /**
     * What the page rendered so far: grid, form, show or tree.
     *
     * @return array<int, string>
     */
    public function seen(): array
    {
        return (array) request()->attributes->get(self::SEEN, []);
    }

    /**
     * The page name of a route: its path without the panel's prefix, with
     * `create` and `{id}/edit` named `form` and `{id}` named `show`.
     */
    public function pageOf(?Route $route = null): string
    {
        $route ??= request()->route();

        if (! $route instanceof Route) {
            return '';
        }

        $uri = trim($route->uri(), '/');
        $prefix = trim((string) config('admin.route.prefix'), '/');

        if ($prefix !== '') {
            if ($uri === $prefix) {
                return 'dashboard';
            }

            if (! str_starts_with($uri, $prefix.'/')) {
                return '';
            }

            $uri = substr($uri, strlen($prefix) + 1);
        }

        return $uri === '' ? 'dashboard' : static::pageOfPath($uri);
    }

    /**
     * The page name of a path of the panel, such as `auth/users/{user}/edit`.
     */
    public static function pageOfPath(string $path): string
    {
        $segments = explode('/', trim($path, '/'));
        $last = end($segments);
        $isParameter = fn (?string $segment) => is_string($segment) && str_starts_with($segment, '{') && str_ends_with($segment, '}');

        if ($last === 'create' && count($segments) > 1) {
            array_pop($segments);

            return implode('/', $segments).'/form';
        }

        if ($last === 'edit' && count($segments) > 2 && $isParameter($segments[count($segments) - 2])) {
            array_splice($segments, -2);

            return implode('/', $segments).'/form';
        }

        if ($isParameter($last) && count($segments) > 1) {
            array_pop($segments);

            return implode('/', $segments).'/show';
        }

        return implode('/', $segments);
    }

    /**
     * The manual of a page. The title names the page in a general manual.
     */
    public function find(string $page, string $title = ''): ?Manual
    {
        $page = $this->cleanPage($page);

        if ($manual = $this->manuals[$page] ?? $this->extensionManuals[$page] ?? BuiltInManuals::get($page)) {
            return $manual;
        }

        $title = $title !== '' ? $title : $this->titleOfPath($page);
        $kinds = $this->seen();

        if (str_ends_with($page, '/form') && in_array('form', $kinds, true)) {
            return BuiltInManuals::form($title);
        }

        if (str_ends_with($page, '/show') && in_array('show', $kinds, true)) {
            return BuiltInManuals::show($title);
        }

        if (in_array('tree', $kinds, true)) {
            return BuiltInManuals::tree($title);
        }

        if (in_array('grid', $kinds, true)) {
            return BuiltInManuals::grid($title);
        }

        if (in_array('form', $kinds, true)) {
            return BuiltInManuals::form($title);
        }

        if (in_array('show', $kinds, true)) {
            return BuiltInManuals::show($title);
        }

        return null;
    }

    /**
     * The name of a page: the title of its manual, or its path.
     */
    public function titleOf(string $page): string
    {
        $page = $this->cleanPage($page);
        $manual = $this->manuals[$page] ?? $this->extensionManuals[$page] ?? BuiltInManuals::get($page);

        if ($manual && $manual->getTitle() !== '') {
            return $manual->getTitle();
        }

        return $this->titleOfPath($page);
    }

    /**
     * What the manual of the current page shows, or null when it shows none.
     *
     * @return array{page: string, heading: array, intro: array, needsHeading: array, needs: array, steps: array, mark: string, docs: array, settings: string|null, settingsLabel: string}|null
     */
    public function current(string $title = ''): ?array
    {
        if ($this->skipped() || ! $this->enabled()) {
            return null;
        }

        $page = $this->pageOf();

        if ($page === '' || in_array($page, $this->hidden(), true) || ! $this->groupEnabled($this->groupOf($page, request()->route()))) {
            return null;
        }

        $manual = $this->find($page, $title);

        if (! $manual) {
            return null;
        }

        $language = $this->language();
        $signedIn = (bool) Admin::user();
        $intro = $manual->getIntro();

        $needs = [];
        foreach ($manual->getNeeds() as $need) {
            $needs[] = [
                'title' => $this->titleOf($need['page']),
                'url' => $signedIn && $this->userCan('GET', $need['page']) ? admin_url($need['page']) : null,
                'texts' => $this->texts($language, $need['en'], $need['bn']),
            ];
        }

        $steps = [];
        foreach ($manual->getSteps() as $step) {
            $steps[] = [
                'target' => $step['target'],
                'texts' => $this->texts($language, $step['en'], $step['bn']),
            ];
        }

        $settings = $signedIn && $this->panelEnabled() && $this->userCan('GET', 'auth/panel') ? admin_url('auth/panel') : null;

        return [
            'page' => $page,
            'heading' => $this->chrome('heading', $language),
            'intro' => $this->texts($language, $intro['en'], $intro['bn']),
            'needsHeading' => $this->chrome('needs', $language),
            'needs' => $needs,
            'steps' => $steps,
            'mark' => $this->label('mark', $language),
            'docs' => $this->docsLinks($manual->getDocs(), $language),
            'settings' => $settings,
            'settingsLabel' => $this->label('settings', $language),
        ];
    }

    /**
     * The label of the header button that opens the manual.
     */
    public function openLabel(): string
    {
        return $this->label('open', $this->language());
    }

    /**
     * The texts to show in a language setting: English, Bangla (English when
     * there is no Bangla text), or both.
     *
     * @return array<int, array{lang: string, text: string}>
     */
    public function texts(string $language, string $english, string $bangla = ''): array
    {
        $bangla = $bangla !== '' ? $bangla : $english;

        if ($english === '') {
            return [];
        }

        if ($language === 'bangla') {
            return [['lang' => $bangla === $english ? 'en' : 'bn', 'text' => $bangla]];
        }

        if ($language === 'both' && $bangla !== $english) {
            return [['lang' => 'en', 'text' => $english], ['lang' => 'bn', 'text' => $bangla]];
        }

        return [['lang' => 'en', 'text' => $english]];
    }

    /**
     * Links to the full manual: a page of the manual on super-admin.org in the
     * chosen languages, or the application's own URL.
     *
     * @return array<int, array{lang: string, label: string, url: string}>
     */
    public function docsLinks(string $docs, string $language): array
    {
        if ($docs === '') {
            return [];
        }

        if (preg_match('#^https?://#i', $docs)) {
            return [['lang' => $language === 'bangla' ? 'bn' : 'en', 'label' => $this->label('docs_own', $language), 'url' => $docs]];
        }

        $docs = trim($docs, '/');
        $english = ['lang' => 'en', 'label' => self::TEXTS['docs'][0], 'url' => self::SITE.'laravel/manual/'.$docs];
        $bangla = ['lang' => 'bn', 'label' => self::TEXTS['docs'][1], 'url' => self::SITE.'bn/laravel/manual/'.$docs];

        return match ($language) {
            'bangla' => [$bangla],
            'both' => [$english, $bangla],
            default => [$english],
        };
    }

    /**
     * Whether the manuals are shown.
     */
    public function enabled(): bool
    {
        $stored = $this->stored()[self::SETTING_ENABLE] ?? null;

        return $stored !== null ? $this->normalizeEnable($stored) ?? true : $this->configuredEnabled();
    }

    public function configuredEnabled(): bool
    {
        return $this->normalizeEnable(config('admin.manual.enable', true)) ?? true;
    }

    /**
     * Whether the manuals of a kind of pages are shown, while the manuals are
     * on. Those of the application's pages are hidden until someone asks for them.
     */
    public function groupEnabled(string $group): bool
    {
        $stored = $this->normalizeEnable($this->stored()[$this->groupSetting($group)] ?? null);

        $default = $group === self::GROUP_PANEL;

        return $stored ?? $this->normalizeEnable(config('admin.manual.groups.'.$group, $default)) ?? $default;
    }

    /**
     * The kind of a page: the panel's own pages and those of its extensions,
     * or a page of the application. The list, form and detail page of a
     * resource are of the same kind, also when an extension wrote the manual
     * of one of them and its controllers are copied into the application.
     */
    public function groupOf(string $page, mixed $route = null): string
    {
        $page = $this->cleanPage($page);

        $resource = preg_replace('#/(form|show)$#', '', $page);

        foreach ([$page, $resource, $resource.'/form', $resource.'/show'] as $name) {
            if (isset($this->extensionManuals[$name]) || BuiltInManuals::get($name)) {
                return self::GROUP_PANEL;
            }
        }

        return $route instanceof Route && str_starts_with(ltrim($route->getActionName(), '\\'), 'SuperAdmin\\')
            ? self::GROUP_PANEL
            : self::GROUP_PROJECT;
    }

    /**
     * The language of the manuals: english, bangla or both.
     */
    public function language(): string
    {
        $stored = $this->normalizeLanguage($this->stored()[self::SETTING_LANGUAGE] ?? null);

        return $stored ?? $this->configuredLanguage();
    }

    public function configuredLanguage(): string
    {
        return $this->normalizeLanguage(config('admin.manual.language', 'english')) ?? 'english';
    }

    /**
     * The pages that show no manual.
     *
     * @return array<int, string>
     */
    public function hidden(): array
    {
        $stored = $this->stored()[self::SETTING_HIDDEN] ?? null;

        if ($stored !== null) {
            $pages = json_decode($stored, true);

            return is_array($pages) ? $this->cleanPages($pages) : [];
        }

        return $this->configuredHidden();
    }

    /**
     * @return array<int, string>
     */
    public function configuredHidden(): array
    {
        return $this->cleanPages((array) config('admin.manual.hidden', []));
    }

    /**
     * Whether the manual settings were changed on Admin > Panel settings.
     */
    public function isStored(): bool
    {
        return $this->stored() !== [];
    }

    /**
     * Whether administrators may change the manual settings in the admin panel.
     */
    public function panelEnabled(): bool
    {
        return (bool) config('admin.manual.panel', true);
    }

    /**
     * Whether the settings table exists, so settings changed in the panel can be saved.
     */
    public function canStore(): bool
    {
        return Admin::template()->canStore();
    }

    /**
     * Save the settings chosen on Admin > Panel settings.
     *
     * @param  array<int, string>  $hidden
     * @param  array<string, bool>  $groups  By kind of page; one left out keeps its setting
     */
    public function save(bool $enable, string $language, array $hidden, array $groups = []): void
    {
        $model = $this->settingModel();
        $values = [
            self::SETTING_ENABLE => $enable ? '1' : '0',
            self::SETTING_LANGUAGE => $this->normalizeLanguage($language) ?? 'english',
            self::SETTING_HIDDEN => json_encode($this->cleanPages($hidden)),
        ];

        foreach (self::GROUPS as $group) {
            $values[$this->groupSetting($group)] = ($groups[$group] ?? $this->groupEnabled($group)) ? '1' : '0';
        }

        foreach ($values as $key => $value) {
            $model::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        request()->attributes->remove(self::STORED);
    }

    /**
     * Forget the settings chosen in the panel, so config/admin.php applies again.
     */
    public function forget(): void
    {
        $this->settingModel()::query()
            ->whereIn('key', $this->settingKeys())
            ->get()
            ->each
            ->delete();

        request()->attributes->remove(self::STORED);
    }

    /**
     * The pages that can show a manual, with their names: the panel's own
     * pages, the pages with a manual, and the lists, forms and detail pages
     * of the resources.
     *
     * @return array<string, string>
     */
    public function pages(): array
    {
        return array_merge(...array_values($this->groupedPages()));
    }

    /**
     * The pages that can show a manual, with their names, by kind of page.
     *
     * @return array<string, array<string, string>>
     */
    public function groupedPages(): array
    {
        $pages = [];
        $routes = [];

        foreach (array_keys(BuiltInManuals::all()) as $page) {
            $pages[$page] = $this->titleOf($page);
        }

        foreach (array_merge(array_keys($this->extensionManuals), array_keys($this->manuals)) as $page) {
            $pages[$page] = $this->titleOf($page);
        }

        foreach (app('router')->getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! in_array($route->getActionMethod(), ['index', 'create', 'edit', 'show'], true)) {
                continue;
            }

            $page = $this->pageOf($route);

            if ($page !== '' && ! str_starts_with($page, '_')) {
                $pages[$page] ??= $this->titleOf($page);
                $routes[$page] ??= $route;
            }
        }

        $grouped = array_fill_keys(self::GROUPS, []);

        foreach ($pages as $page => $title) {
            $grouped[$this->groupOf($page, $routes[$page] ?? null)][$page] = $title;
        }

        return $grouped;
    }

    /**
     * Whether the signed-in user may open a page of the panel.
     */
    public function userCan(string $method, string $page): bool
    {
        return Admin::twoFactor()->userCan($method, $page);
    }

    /**
     * @return array<int, string>
     */
    protected function settingKeys(): array
    {
        return array_merge(
            [self::SETTING_ENABLE, self::SETTING_LANGUAGE, self::SETTING_HIDDEN],
            array_map([$this, 'groupSetting'], self::GROUPS)
        );
    }

    protected function groupSetting(string $group): string
    {
        return 'manual_'.$group;
    }

    /**
     * Text around the manual in the chosen languages.
     *
     * @return array<int, array{lang: string, text: string}>
     */
    protected function chrome(string $key, string $language): array
    {
        return $this->texts($language, self::TEXTS[$key][0], self::TEXTS[$key][1]);
    }

    /**
     * A short label in one language: Bangla for bangla, English otherwise.
     */
    protected function label(string $key, string $language): string
    {
        return self::TEXTS[$key][$language === 'bangla' ? 1 : 0];
    }

    protected function titleOfPath(string $page): string
    {
        $page = preg_replace('#/(form|show)$#', '', $page);
        $name = str_replace(['-', '_'], ' ', (string) last(explode('/', (string) $page)));

        return ucwords($name);
    }

    /**
     * @return array<string, string>
     */
    protected function stored(): array
    {
        $attributes = request()->attributes;

        if ($attributes->has(self::STORED)) {
            return (array) $attributes->get(self::STORED);
        }

        $stored = [];

        if ($this->panelEnabled() && $this->canStore()) {
            try {
                $rows = $this->settingModel()::query()
                    ->whereIn('key', $this->settingKeys())
                    ->pluck('value', 'key')
                    ->all();

                $stored = array_map(fn ($value) => (string) $value, $rows);
            } catch (Throwable) {
                $stored = [];
            }
        }

        $attributes->set(self::STORED, $stored);

        return $stored;
    }

    protected function cleanPage(string $page): string
    {
        $page = trim($page, '/');

        return $page === '' ? 'dashboard' : $page;
    }

    /**
     * @param  array<int|string, mixed>  $pages
     * @return array<int, string>
     */
    protected function cleanPages(array $pages): array
    {
        $clean = [];

        foreach ($pages as $page) {
            if (is_string($page) && trim($page, '/ ') !== '') {
                $clean[] = $this->cleanPage(trim($page));
            }
        }

        return array_values(array_unique($clean));
    }

    protected function normalizeEnable(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $value = is_scalar($value) ? strtolower(trim((string) $value)) : null;

        return match ($value) {
            '1', 'true', 'on', 'yes', 'show' => true,
            '0', 'false', 'off', 'no', 'hide' => false,
            default => null,
        };
    }

    protected function normalizeLanguage(mixed $language): ?string
    {
        $language = is_string($language) ? strtolower(trim($language)) : null;

        $language = match ($language) {
            'en' => 'english',
            'bn' => 'bangla',
            default => $language,
        };

        return in_array($language, self::LANGUAGES, true) ? $language : null;
    }

    /**
     * @return class-string<Model>
     */
    protected function settingModel(): string
    {
        return config('admin.database.settings_model', Setting::class);
    }
}
