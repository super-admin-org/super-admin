<details class="card card-body mb-4" data-manual="hierarchy" @if($errors->any()) open @endif>
    <summary class="fw-bold" style="cursor: pointer;"><i class="icon-sitemap" style="margin-right: .35rem;"></i>{{ admin_text('hierarchy.title') }}</summary>
    <div class="row g-4 mt-1">
        <form method="POST" action="{{ route('admin.auth.users.hierarchy') }}" class="col-lg-8">
            @csrf
            @method('PUT')
            @foreach(array_merge(['enable'], $switches) as $name)
                <div class="mb-3">
                    <label for="hierarchy-{{ $name }}" class="form-label">{{ admin_text('hierarchy.'.$name) }}</label>
                    <select id="hierarchy-{{ $name }}" name="{{ $name }}" class="form-select">
                        <option value="1" {{ $settings[$name] ? 'selected' : '' }}>{{ admin_text('hierarchy.on') }}</option>
                        <option value="0" {{ $settings[$name] ? '' : 'selected' }}>{{ admin_text('hierarchy.off') }}</option>
                    </select>
                    <p class="small text-muted mb-2">{{ admin_text('hierarchy.'.$name.'_help') }}</p>
                </div>
            @endforeach
            <p class="small text-muted mb-2">{{ admin_text('hierarchy.defaults_help') }}</p>
            <button type="submit" class="btn btn-primary"><i class="icon-save"></i> {{ admin_text('hierarchy.save') }}</button>
        </form>
        <div class="col-lg-4">
            <strong>{{ admin_text('hierarchy.tree') }}</strong>
            <div class="overflow-auto mt-2" style="max-height: 26rem;">
                @forelse($tree as $row)
                    <div style="padding-left: {{ $row['depth'] * 1.25 }}rem;"><i class="{{ $row['depth'] ? 'icon-user' : 'icon-users' }}" style="margin-right: .35rem;"></i><a href="{{ route('admin.auth.users.edit', $row['id']) }}">{{ $row['name'] }}</a></div>
                @empty
                    {{ admin_text('hierarchy.tree_too_large') }}
                @endforelse
            </div>
        </div>
    </div>
</details>
