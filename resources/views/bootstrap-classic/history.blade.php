<div class="row g-4">
    <div class="col-lg-8"><div class="card"><div class="card-body">
        <h5 class="card-title">{{ $action }}: {{ $label }}</h5>
        <p class="text-muted">{{ $record->created_at }} · {{ $record->user_name ?? '-' }} · {{ $record->ip }} · {{ $record->path }}</p>
        @if($record->rolled_back_at)
            <div class="alert alert-warning">{{ admin_text('history.rolled_back') }}: {{ $record->rolled_back_at }}</div>
        @endif

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ admin_text('history.field') }}</th>
                        <th>{{ admin_text('history.old') }}</th>
                        <th>{{ admin_text('history.new') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="fw-bold">{{ $row['field'] }}</td>
                            <td class="text-danger" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $row['old'] }}</td>
                            <td style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $row['new'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($conflicts)
            <div class="alert alert-warning">
                <p>{{ admin_text('history.conflicts') }}</p>
                <ul class="mb-0">
                    @foreach($conflicts as $conflict)
                        <li>{{ $conflict }}</li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="scope" value="{{ $conflictScope }}">
                    <input type="hidden" name="confirmed" value="1">
                    <button type="submit" class="btn btn-primary">{{ admin_text('history.roll_back_anyway') }}</button>
                </form>
            </div>
        @endif

        <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
            @if(! $record->rolled_back_at)
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ admin_text('history.confirm') }}">
                    @csrf
                    <input type="hidden" name="scope" value="entry">
                    <button type="submit" class="btn btn-primary"><i class="icon-undo"></i> {{ admin_text('history.roll_back') }}</button>
                </form>
            @endif
            <a href="{{ route('admin.auth.history.index') }}" class="btn btn-light">{{ admin_text('history.back') }}</a>
        </div>
    </div></div></div>

    @if($batch->count() > 1)
        <div class="col-lg-4"><div class="card"><div class="card-body">
            <h5 class="card-title">{{ admin_text('history.same_request') }}</h5>
            <ul class="list-unstyled">
                @foreach($batch as $entry)
                    <li>
                        @if($entry['current'])
                            <strong>{{ $entry['action'] }}: {{ $entry['label'] }}</strong>
                        @else
                            <a href="{{ route('admin.auth.history.show', $entry['id']) }}">{{ $entry['action'] }}: {{ $entry['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if($canRollBackBatch)
                <p class="small text-muted">{{ admin_text('history.roll_back_all_help') }}</p>
                <form method="POST" action="{{ route('admin.auth.history.rollback', $record->id) }}" class="mt-2" onsubmit="return confirm(this.dataset.confirm)" data-confirm="{{ admin_text('history.confirm') }}">
                    @csrf
                    <input type="hidden" name="scope" value="batch">
                    <button type="submit" class="btn btn-light"><i class="icon-undo"></i> {{ admin_text('history.roll_back_all') }}</button>
                </form>
            @endif
        </div></div></div>
    @endif
</div>
