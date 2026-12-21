<?php

namespace SuperAdmin\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use SuperAdmin\Admin\Facades\Admin;
use SuperAdmin\Admin\Layout\Content;
use SuperAdmin\Admin\Manual\ManualManager;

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
                'pages' => $manuals->pages(),
                'languages' => $this->languages(),
                'isStored' => $manuals->isStored(),
                'locked' => ! $manuals->panelEnabled() || ! $manuals->canStore(),
                'lockedReason' => ! $manuals->panelEnabled() ? admin_text('panel.panel_disabled') : admin_text('panel.not_migrated'),
                'links' => $this->links($manuals),
            ]));
    }

    public function update(Request $request): RedirectResponse
    {
        $manuals = Admin::manual();

        if ($response = $this->refuseWhenLocked($manuals)) {
            return $response;
        }

        $validated = $request->validate([
            'manual' => ['required', Rule::in(['0', '1'])],
            'manual_language' => ['required', 'string', Rule::in(ManualManager::LANGUAGES)],
            'manual_hidden' => ['nullable', 'array'],
            'manual_hidden.*' => ['string', Rule::in(array_keys($manuals->pages()))],
        ], [
            'manual_language.in' => admin_text('panel.unknown_language'),
            'manual_hidden.*.in' => admin_text('panel.unknown_page'),
        ]);

        $manuals->save($validated['manual'] === '1', $validated['manual_language'], $validated['manual_hidden'] ?? []);

        admin_toastr(admin_text('panel.saved'));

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
