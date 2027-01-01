<div class="row g-4">
    <div class="col-12">
        <div class="card" data-manual="color-mode">
            <div class="card-body">
                <h5 class="card-title"><i class="icon-palette text-primary"></i> {{ admin_text('panel.colors') }}</h5>
                <form method="POST" action="{{ route('admin.auth.panel.update') }}" class="d-flex flex-wrap align-items-center gap-2">
                    @csrf
                    @method('PUT')
                    <select name="color_mode" class="form-select" style="width: 16rem;" aria-label="{{ admin_text('panel.colors') }}" {{ $canStore ? '' : 'disabled' }}>
                        @foreach($colorModes as $value => $label)
                            <option value="{{ $value }}" {{ $colorMode === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary" {{ $canStore ? '' : 'disabled' }}><i class="icon-save"></i> {{ admin_text('panel.save') }}</button>
                </form>
                <small class="text-muted">{{ admin_text('panel.colors_help') }}</small>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="icon-question-circle text-primary"></i> {{ admin_text('panel.manual') }}</h5>
                <p class="text-muted mb-1">{{ admin_text('panel.manual_help') }}</p>
                <small class="text-muted">{{ $isStored ? admin_text('panel.source_panel') : admin_text('panel.source_config') }}</small>

                @if($locked)
                    <div class="alert alert-warning mt-3 mb-0">{{ $lockedReason }}</div>
                @endif

                <form method="POST" action="{{ route('admin.auth.panel.update') }}" class="mt-4">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="manual" class="form-label">{{ admin_text('panel.manual_show') }}</label>
                            <select id="manual" name="manual" class="form-select" {{ $locked ? 'disabled' : '' }}>
                                <option value="1" {{ $enabled ? 'selected' : '' }}>{{ admin_text('panel.show') }}</option>
                                <option value="0" {{ $enabled ? '' : 'selected' }}>{{ admin_text('panel.hide') }}</option>
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label for="manual_language" class="form-label">{{ admin_text('panel.language') }}</label>
                            <select id="manual_language" name="manual_language" class="form-select {{ $errors->has('manual_language') ? 'is-invalid' : '' }}" {{ $locked ? 'disabled' : '' }}>
                                @foreach($languages as $value => $label)
                                    <option value="{{ $value }}" {{ $language === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('manual_language'))
                                <div class="invalid-feedback">{{ $errors->first('manual_language') }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="row g-3 mb-3" data-manual="manual-groups">
                        @foreach($groups as $group => $settings)
                            <div class="col-sm-6">
                                <label for="manual_{{ $group }}" class="form-label">{{ admin_text('panel.group_'.$group) }}</label>
                                <select id="manual_{{ $group }}" name="manual_{{ $group }}" class="form-select" {{ $locked ? 'disabled' : '' }}>
                                    <option value="1" {{ $settings['enabled'] ? 'selected' : '' }}>{{ admin_text('panel.show') }}</option>
                                    <option value="0" {{ $settings['enabled'] ? '' : 'selected' }}>{{ admin_text('panel.hide') }}</option>
                                </select>
                                <small class="text-muted">{{ admin_text('panel.group_'.$group.'_help') }}</small>
                            </div>
                        @endforeach
                    </div>

                    <fieldset class="mb-3" data-manual="manual-hidden">
                        <legend class="form-label fs-6 mb-0">{{ admin_text('panel.hidden') }}</legend>
                        <small class="text-muted d-block mb-2">{{ admin_text('panel.hidden_help') }}</small>
                        @if($errors->has('manual_hidden.*'))
                            <div class="text-danger small mb-2">{{ $errors->first('manual_hidden.*') }}</div>
                        @endif
                        @foreach($groups as $group => $settings)
                            <div class="fw-semibold mt-3 mb-1">{{ admin_text('panel.group_'.$group) }} ({{ count($settings['pages']) }})</div>
                            <div class="row g-1 border rounded p-2 mx-0 overflow-auto" style="max-height: 20rem;" data-manual-group="{{ $group }}">
                                @forelse($settings['pages'] as $page => $title)
                                    <div class="col-sm-6">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" name="manual_hidden[]" value="{{ $page }}" id="manual-hidden-{{ $group }}-{{ $loop->index }}" {{ in_array($page, $hidden, true) ? 'checked' : '' }} {{ $locked ? 'disabled' : '' }}>
                                            <label class="form-check-label" for="manual-hidden-{{ $group }}-{{ $loop->index }}">{{ $title }} <code class="small text-muted">{{ $page }}</code></label>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-muted">{{ admin_text('panel.no_pages') }}</div>
                                @endforelse
                            </div>
                        @endforeach
                    </fieldset>

                    <button type="submit" class="btn btn-primary" data-manual="save" {{ $locked ? 'disabled' : '' }}>
                        <i class="icon-save"></i> {{ admin_text('panel.save') }}
                    </button>
                </form>

                @if($isStored && ! $locked)
                    <form method="POST" action="{{ route('admin.auth.panel.destroy') }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-light btn-sm"><i class="icon-undo"></i> {{ admin_text('panel.use_config') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if($links)
        <div class="col-lg-4">
            <div class="card" data-manual="other-settings">
                <div class="card-body">
                    <h5 class="card-title">{{ admin_text('panel.other') }}</h5>
                    <div class="list-group list-group-flush">
                        @foreach($links as $link)
                            <a href="{{ $link['url'] }}" class="list-group-item list-group-item-action d-flex gap-3 px-0">
                                <i class="{{ $link['icon'] }} text-primary mt-1"></i>
                                <span>
                                    <span class="d-block fw-semibold">{{ $link['title'] }}</span>
                                    <small class="text-muted">{{ $link['text'] }}</small>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
