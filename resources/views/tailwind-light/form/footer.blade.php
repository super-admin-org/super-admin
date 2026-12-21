
<div class="flex items-center justify-between px-5 py-4 border-t border-gray-200/30 @if (!empty($fixedFooter))sticky bottom-0 bg-white/85 backdrop-blur-md shadow-[0_-4px_16px_rgba(0,0,0,0.06)] rounded-b-glass z-30 @endif">
    {{ csrf_field() }}

    <div style="flex: 0 0 {{ ($width['label']/12 * 100) }}%; max-width: {{ ($width['label']/12 * 100) }}%;">
    </div>

    <div class="flex items-center gap-3">
        @if(in_array('reset', $buttons))
        <button type="reset" class="glass-btn-secondary">{{ trans('admin.reset') }}</button>
        @endif

        @if(in_array('submit', $buttons))

        <div class="flex items-center gap-3">
        <span class="inline-flex items-center gap-3" data-manual="after-save">
        @foreach($submit_redirects as $value => $redirect)
            @if(in_array($redirect, $checkboxes))
            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" class="rounded border-gray-300 text-primary-500 focus:ring-primary-400 after-submit" id="after-save-{{$redirect}}" name="after-save" value="{{ $value }}" {{ ($default_check == $redirect) ? 'checked' : '' }}>
                <span class="text-sm text-gray-700">{{ trans("admin.{$redirect}") }}</span>
            </label>
            @endif
        @endforeach
        </span>

            <button type="submit" class="glass-btn-primary" data-manual="save">{{ trans('admin.submit') }}</button>
        </div>

        @endif
    </div>
</div>
