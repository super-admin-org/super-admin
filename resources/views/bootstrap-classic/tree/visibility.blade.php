<label class="dd-switch dd-nodrag" title="{{ admin_text('menu_visibility.label') }}">
    <input type="checkbox" role="switch" aria-label="{{ admin_text('menu_visibility.label') }}" onchange="admin.tree.visibility({{ $id }}, this);" @if($visible) checked @endif>
    <span></span>
</label>
