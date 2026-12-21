<div data-manual="pagination" class="grid-pagination flex items-center justify-between px-4 py-1.5 border-t border-gray-200/30 flex-wrap gap-x-4 gap-y-1 @if (!empty($fixedFooter))sticky bottom-0 bg-white/85 backdrop-blur-md shadow-[0_-4px_16px_rgba(0,0,0,0.06)] rounded-b-glass z-30 @endif">
    <div class="flex-1 text-xs text-gray-500">{!!$range!!}</div>
    <div class="shrink-0">{!!$per_page!!}</div>
    <div>{!!$links!!}</div>
</div>
