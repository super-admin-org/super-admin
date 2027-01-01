<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Manual\ManualManager;
use SuperAdmin\Admin\Template\ColorMode;

/**
 * Admin > Panel settings: settings for the whole panel, such as the user
 * manuals, with links to the settings that have a page of their own.
 */
class PanelController extends Controller
{
    public function index(Content $content): Content
    {
        $manuals = Admin::manual();

        return $content
            ->title(admin_text('panel.title'))
            ->description(admin_text('panel.description'))
            ->body(view('admin::panel', [
                'enabled' => $manuals->enabled(),
                'language' => $manuals->language(),
                'hidden' => $manuals->hidden(),
                'groups' => $this->groups($manuals),
                'languages' => $this->languages(),
                'isStored' => $manuals->isStored(),
                'locked' => ! $manuals->panelEnabled() || ! $manuals->canStore(),
                'lockedReason' => ! $manuals->panelEnabled() ? admin_text('panel.panel_disabled') : admin_text('panel.not_migrated'),
                'colorMode' => Admin::colorMode()->isStored() ? Admin::colorMode()->current() : '',
                'colorModes' => $this->colorModes(),
                'canStore' => $manuals->canStore(),
                'links' => $this->links($manuals),
            ]));
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->has('color_mode')) {
            return $this->updateColors($request);
        }

        $manuals = Admin::manual();

        if ($response = $this->refuseWhenLocked($manuals)) {
            return $response;
        }

        $validated = $request->validate([
            'manual' => ['required', Rule::in(['0', '1'])],
            'manual_super_admin' => ['nullable', Rule::in(['0', '1'])],
            'manual_project' => ['nullable', Rule::in(['0', '1'])],
            'manual_language' => ['required', 'string', Rule::in(ManualManager::LANGUAGES)],
            'manual_hidden' => ['nullable', 'array'],
            'manual_hidden.*' => ['string', Rule::in(array_keys($manuals->pages()))],
        ], [
            'manual_language.in' => admin_text('panel.unknown_language'),
            'manual_hidden.*.in' => admin_text('panel.unknown_page'),
        ]);

        $groups = [];

        foreach (ManualManager::GROUPS as $group) {
            if (isset($validated['manual_'.$group])) {
                $groups[$group] = $validated['manual_'.$group] === '1';
            }
        }

        $manuals->save($validated['manual'] === '1', $validated['manual_language'], $validated['manual_hidden'] ?? [], $groups);

        admin_toastr(admin_text('panel.saved'));

        return redirect()->route('admin.auth.panel.index');
    }

    /**
     * Save the colors of the panel. An empty choice goes back to the config.
     */
    protected function updateColors(Request $request): RedirectResponse
    {
        if (! Admin::manual()->canStore()) {
            admin_toastr(admin_text('panel.not_migrated'), 'error');

            return redirect()->route('admin.auth.panel.index');
        }

        $validated = $request->validate([
            'color_mode' => ['nullable', Rule::in(array_keys(ColorMode::MODES))],
        ]);

        Admin::colorMode()->save($validated['color_mode'] ?? null);

        admin_toastr(admin_text('panel.colors_saved'));

        return redirect()->route('admin.auth.panel.index');
    }

    public function destroy(): RedirectResponse
    {
        $manuals = Admin::manual();

        if ($response = $this->refuseWhenLocked($manuals)) {
            return $response;
        }

        $manuals->forget();

        admin_toastr(admin_text('panel.reset_done'));

        return redirect()->route('admin.auth.panel.index');
    }

    protected function refuseWhenLocked(ManualManager $manuals): ?RedirectResponse
    {
        if (! $manuals->panelEnabled()) {
            admin_toastr(admin_text('panel.panel_disabled'), 'error');
        } elseif (! $manuals->canStore()) {
            admin_toastr(admin_text('panel.not_migrated'), 'error');
        } else {
            return null;
        }

        return redirect()->route('admin.auth.panel.index');
    }

    /**
     * @return array<string, string>
     */
    protected function colorModes(): array
    {
        $modes = ['' => admin_text('panel.colors_default', ['mode' => admin_text('panel.color_'.Admin::colorMode()->configured())])];

        foreach (array_keys(ColorMode::MODES) as $mode) {
            $modes[$mode] = admin_text('panel.color_'.$mode);
        }

        return $modes;
    }

    /**
     * The pages with their titles, by kind of page, and whether that kind shows its manuals.
     *
     * @return array<string, array{enabled: bool, pages: array<string, string>}>
     */
    protected function groups(ManualManager $manuals): array
    {
        $groups = [];

        foreach ($manuals->groupedPages() as $group => $pages) {
            $groups[$group] = ['enabled' => $manuals->groupEnabled($group), 'pages' => $pages];
        }

        return $groups;
    }

    /**
     * @return array<string, string>
     */
    protected function languages(): array
    {
        $languages = [];

        foreach (ManualManager::LANGUAGES as $language) {
            $languages[$language] = admin_text('panel.language_'.$language);
        }

        return $languages;
    }

    /**
     * The settings that have a page of their own and that the user may open.
     *
     * @return array<int, array{url: string, title: string, text: string, icon: string}>
     */
    protected function links(ManualManager $manuals): array
    {
        $links = [];

        foreach ([
            'auth/templates' => ['templates', 'icon-palette'],
            'auth/two-factor' => ['two_factor', 'icon-shield-alt'],
        ] as $page => [$key, $icon]) {
            if ($manuals->userCan('GET', $page)) {
                $links[] = [
                    'url' => admin_url($page),
                    'title' => admin_text('panel.other_'.$key),
                    'text' => admin_text('panel.other_'.$key.'_help'),
                    'icon' => $icon,
                ];
            }
        }

        return $links;
    }
}
