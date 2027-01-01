<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-3 glass-card p-6" data-manual="color-mode">
        <h2 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
            <i class="icon-palette text-primary-500"></i> {{ admin_text('panel.colors') }}
        </h2>
        <form method="POST" action="{{ route('admin.auth.panel.update') }}" class="mt-3 flex flex-wrap items-center gap-3">
            @csrf
            @method('PUT')
            <select name="color_mode" class="glass-input w-64" aria-label="{{ admin_text('panel.colors') }}" {{ $canStore ? '' : 'disabled' }}>
                @foreach($colorModes as $value => $label)
                    <option value="{{ $value }}" {{ $colorMode === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="glass-btn-primary" {{ $canStore ? '' : 'disabled' }}><i class="icon-save"></i> {{ admin_text('panel.save') }}</button>
        </form>
        <p class="text-xs text-gray-500 mt-2">{{ admin_text('panel.colors_help') }}</p>
    </div>

    <div class="lg:col-span-2 glass-card p-6">
        <h2 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
            <i class="icon-question-circle text-primary-500"></i> {{ admin_text('panel.manual') }}
        </h2>
        <p class="text-sm text-gray-500 mt-1">{{ admin_text('panel.manual_help') }}</p>
        <p class="text-xs text-gray-400 mt-2">{{ $isStored ? admin_text('panel.source_panel') : admin_text('panel.source_config') }}</p>

        @if($locked)
            <div class="glass-alert-warning mt-4 text-sm">{{ $lockedReason }}</div>
        @endif

        <form method="POST" action="{{ route('admin.auth.panel.update') }}" class="mt-5 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="manual" class="block text-sm font-medium text-gray-700 mb-1">{{ admin_text('panel.manual_show') }}</label>
                    <select id="manual" name="manual" class="glass-input w-full" {{ $locked ? 'disabled' : '' }}>
                        <option value="1" {{ $enabled ? 'selected' : '' }}>{{ admin_text('panel.show') }}</option>
                        <option value="0" {{ $enabled ? '' : 'selected' }}>{{ admin_text('panel.hide') }}</option>
                    </select>
                </div>

                <div>
                    <label for="manual_language" class="block text-sm font-medium text-gray-700 mb-1">{{ admin_text('panel.language') }}</label>
                    <select id="manual_language" name="manual_language" class="glass-input w-full" {{ $locked ? 'disabled' : '' }}>
                        @foreach($languages as $value => $label)
                            <option value="{{ $value }}" {{ $language === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if($errors->has('manual_language'))
                        <p class="text-xs text-red-600 mt-1">{{ $errors->first('manual_language') }}</p>
                    @endif
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2" data-manual="manual-groups">
                @foreach($groups as $group => $settings)
                    <div>
                        <label for="manual_{{ $group }}" class="block text-sm font-medium text-gray-700 mb-1">{{ admin_text('panel.group_'.$group) }}</label>
                        <select id="manual_{{ $group }}" name="manual_{{ $group }}" class="glass-input w-full" {{ $locked ? 'disabled' : '' }}>
                            <option value="1" {{ $settings['enabled'] ? 'selected' : '' }}>{{ admin_text('panel.show') }}</option>
                            <option value="0" {{ $settings['enabled'] ? '' : 'selected' }}>{{ admin_text('panel.hide') }}</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">{{ admin_text('panel.group_'.$group.'_help') }}</p>
                    </div>
                @endforeach
            </div>

            <fieldset data-manual="manual-hidden">
                <legend class="block text-sm font-medium text-gray-700">{{ admin_text('panel.hidden') }}</legend>
                <p class="text-xs text-gray-500 mb-2">{{ admin_text('panel.hidden_help') }}</p>
                @if($errors->has('manual_hidden.*'))
                    <p class="text-xs text-red-600 mb-2">{{ $errors->first('manual_hidden.*') }}</p>
                @endif
                @foreach($groups as $group => $settings)
                    <p class="text-sm font-medium text-gray-700 mt-3 mb-1">{{ admin_text('panel.group_'.$group) }} ({{ count($settings['pages']) }})</p>
                    <div class="grid gap-x-4 gap-y-1.5 sm:grid-cols-2 max-h-80 overflow-y-auto rounded-xl border border-gray-200/60 bg-white/40 p-3" data-manual-group="{{ $group }}">
                        @forelse($settings['pages'] as $page => $title)
                            <label class="flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="checkbox" name="manual_hidden[]" value="{{ $page }}" class="mt-0.5 rounded border-gray-300 text-primary-500" {{ in_array($page, $hidden, true) ? 'checked' : '' }} {{ $locked ? 'disabled' : '' }}>
                                <span>{{ $title }} <code class="text-xs text-gray-400">{{ $page }}</code></span>
                            </label>
                        @empty
                            <span class="text-sm text-gray-500">{{ admin_text('panel.no_pages') }}</span>
                        @endforelse
                    </div>
                @endforeach
            </fieldset>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="glass-btn-primary" data-manual="save" {{ $locked ? 'disabled' : '' }}>
                    <i class="icon-save"></i> {{ admin_text('panel.save') }}
                </button>
            </div>
        </form>

        @if($isStored && ! $locked)
            <form method="POST" action="{{ route('admin.auth.panel.destroy') }}" class="mt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="glass-btn-secondary text-sm"><i class="icon-undo"></i> {{ admin_text('panel.use_config') }}</button>
            </form>
        @endif
    </div>

    @if($links)
        <div class="glass-card p-6 self-start" data-manual="other-settings">
            <h2 class="text-lg font-semibold text-gray-800">{{ admin_text('panel.other') }}</h2>
            <ul class="mt-3 space-y-3">
                @foreach($links as $link)
                    <li>
                        <a href="{{ $link['url'] }}" class="flex items-start gap-3 rounded-xl p-2 -m-2 hover:bg-white/50 transition-colors">
                            <i class="{{ $link['icon'] }} text-primary-500 mt-1"></i>
                            <span>
                                <span class="block text-sm font-medium text-gray-800">{{ $link['title'] }}</span>
                                <span class="block text-xs text-gray-500">{{ $link['text'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
