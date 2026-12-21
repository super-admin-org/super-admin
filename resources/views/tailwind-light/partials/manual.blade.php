{{-- The user manual of the page, under its content. $manualTitle names the page in a general manual; $manualDark styles it for the login pages. --}}
@php($manual = Admin::manual()->current($manualTitle ?? ''))
@if($manual)
<details id="page-manual" class="sa-manual{{ !empty($manualDark) ? ' sa-manual--dark' : '' }}" open data-manual-box data-manual-page="{{ $manual['page'] }}">
    <summary class="sa-manual-summary">
        <i class="icon-question-circle" aria-hidden="true"></i>
        <span>@foreach($manual['heading'] as $i => $text)@if($i) &middot; @endif<span lang="{{ $text['lang'] }}">{{ $text['text'] }}</span>@endforeach</span>
    </summary>
    <div class="sa-manual-body">
        @foreach($manual['intro'] as $text)
            <p class="sa-manual-intro" lang="{{ $text['lang'] }}">{{ $text['text'] }}</p>
        @endforeach

        @if($manual['needs'])
            <div class="sa-manual-needs">
                <h4>@foreach($manual['needsHeading'] as $i => $text)@if($i) &middot; @endif<span lang="{{ $text['lang'] }}">{{ $text['text'] }}</span>@endforeach</h4>
                <ul>
                    @foreach($manual['needs'] as $need)
                        <li>
                            <i class="icon-link" aria-hidden="true"></i>
                            <span>@if($need['url'])<a href="{{ $need['url'] }}">{{ $need['title'] }}</a>@else<strong>{{ $need['title'] }}</strong>@endif:
                                @foreach($need['texts'] as $text)<span class="sa-manual-text" lang="{{ $text['lang'] }}">{{ $text['text'] }}</span>@endforeach</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($manual['steps'])
            <ol class="sa-manual-steps">
                @foreach($manual['steps'] as $step)
                    <li @if($step['target'] !== '') data-manual-step="{{ $step['target'] }}" @endif>@foreach($step['texts'] as $text)<span class="sa-manual-text" lang="{{ $text['lang'] }}">{{ $text['text'] }}</span>@endforeach</li>
                @endforeach
            </ol>
        @endif

        <div class="sa-manual-links">
            @if($manual['steps'])
                <button type="button" class="sa-manual-mark" data-manual-mark aria-pressed="false" hidden><i class="icon-map-marker-alt" aria-hidden="true"></i> {{ $manual['mark'] }}</button>
            @endif
            @foreach($manual['docs'] as $link)
                <a href="{{ $link['url'] }}" lang="{{ $link['lang'] }}" target="_blank" rel="noopener"><i class="icon-book" aria-hidden="true"></i> {{ $link['label'] }}</a>
            @endforeach
            @if($manual['settings'])
                <a href="{{ $manual['settings'] }}" class="sa-manual-settings"><i class="icon-cog" aria-hidden="true"></i> {{ $manual['settingsLabel'] }}</a>
            @endif
        </div>
    </div>
</details>
@endif
