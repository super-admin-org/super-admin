<details class="glass-card p-5 mb-6" data-manual="hierarchy" @if($errors->any()) open @endif>
    <summary class="text-sm font-medium text-gray-800" style="cursor: pointer;"><i class="icon-sitemap" style="margin-right: .35rem;"></i>{{ admin_text('hierarchy.title') }}</summary>
    <div class="grid gap-6 lg:grid-cols-3 mt-4">
        <form method="POST" action="{{ route('admin.auth.users.hierarchy') }}" class="lg:col-span-2 space-y-5">
            @csrf
            @method('PUT')
            @foreach(array_merge(['enable'], $switches) as $name)
                <div>
                    <label for="hierarchy-{{ $name }}" class="block text-sm font-medium text-gray-700 mb-1">{{ admin_text('hierarchy.'.$name) }}</label>
                    <select id="hierarchy-{{ $name }}" name="{{ $name }}" class="glass-input w-full">
                        <option value="1" {{ $settings[$name] ? 'selected' : '' }}>{{ admin_text('hierarchy.on') }}</option>
                        <option value="0" {{ $settings[$name] ? '' : 'selected' }}>{{ admin_text('hierarchy.off') }}</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">{{ admin_text('hierarchy.'.$name.'_help') }}</p>
                </div>
            @endforeach
            <p class="text-xs text-gray-500 mt-1">{{ admin_text('hierarchy.defaults_help') }}</p>
            <button type="submit" class="glass-btn-primary"><i class="icon-save"></i> {{ admin_text('hierarchy.save') }}</button>
        </form>
        <div class="text-sm text-gray-700">
            <strong>{{ admin_text('hierarchy.tree') }}</strong>
            <div class="overflow-y-auto mt-3 space-y-2" style="max-height: 26rem;">
                @forelse($tree as $row)
                    <div style="padding-left: {{ $row['depth'] * 1.25 }}rem;"><i class="{{ $row['depth'] ? 'icon-user' : 'icon-users' }}" style="margin-right: .35rem;"></i><a href="{{ route('admin.auth.users.edit', $row['id']) }}">{{ $row['name'] }}</a></div>
                @empty
                    {{ admin_text('hierarchy.tree_too_large') }}
                @endforelse
            </div>
        </div>
    </div>
</details>
