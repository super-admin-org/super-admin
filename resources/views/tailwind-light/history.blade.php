<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 glass-card p-6">
        <h2 class="text-lg font-semibold text-gray-800">{{ $action }}: {{ $label }}</h2>
        <p class="text-sm text-gray-500 mt-1">{{ $record->created_at }} · {{ $record->user_name ?? '-' }} · {{ $record->ip }} · {{ $record->path }}</p>
        @if($record->rolled_back_at)
            <div class="glass-alert-warning mt-4 text-sm">{{ admin_text('history.rolled_back') }}: {{ $record->rolled_back_at }}</div>
        @endif

        <div class="overflow-x-auto mt-5">
            <table class="w-full text-sm text-left">
                <thead class="text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="py-2 pr-4">{{ admin_text('history.field') }}</th>
                        <th class="py-2 pr-4">{{ admin_text('history.old') }}</th>
                        <th class="py-2">{{ admin_text('history.new') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr class="border-b border-gray-100 align-top">
                            <td class="py-2 pr-4 font-medium text-gray-700">{{ $row['field'] }}</td>
                            <td class="py-2 pr-4 text-red-600" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $row['old'] }}</td>
                            <td class="py-2 text-gray-800" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $row['new'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($conflicts)
            <div class="glass-alert-warning mt-5 text-sm">
                <p>{{ admin_text('history.conflicts') }}</p>
                <ul class="list-disc pl-5 mt-2">
                    @foreach($conflicts as $conflict)
                        <li>{{ $conflict }}</li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="scope" value="{{ $conflictScope }}">
                    <input type="hidden" name="confirmed" value="1">
                    <button type="submit" class="glass-btn-primary">{{ admin_text('history.roll_back_anyway') }}</button>
                </form>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-2 mt-6">
            @if(! $record->rolled_back_at)
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ admin_text('history.confirm') }}">
                    @csrf
                    <input type="hidden" name="scope" value="entry">
                    <button type="submit" class="glass-btn-primary"><i class="icon-undo"></i> {{ admin_text('history.roll_back') }}</button>
                </form>
            @endif
            <a href="{{ route('admin.auth.history.index') }}" class="glass-btn-secondary">{{ admin_text('history.back') }}</a>
        </div>
    </div>

    @if($batch->count() > 1)
        <div class="glass-card p-6 self-start">
            <h2 class="text-lg font-semibold text-gray-800">{{ admin_text('history.same_request') }}</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach($batch as $entry)
                    <li>
                        @if($entry['current'])
                            <strong>{{ $entry['action'] }}: {{ $entry['label'] }}</strong>
                        @else
                            <a class="text-primary-500" href="{{ route('admin.auth.history.show', $entry['id']) }}">{{ $entry['action'] }}: {{ $entry['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if($canRollBackBatch)
                <p class="text-xs text-gray-500 mt-4">{{ admin_text('history.roll_back_all_help') }}</p>
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" class="mt-2" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ admin_text('history.confirm') }}">
                    @csrf
                    <input type="hidden" name="scope" value="batch">
                    <button type="submit" class="glass-btn-secondary"><i class="icon-undo"></i> {{ admin_text('history.roll_back_all') }}</button>
                </form>
            @endif
        </div>
    @endif
</div>
