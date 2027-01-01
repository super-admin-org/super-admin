<!-- Main Header -->
<header class="custom-navbar navbar navbar-light bg-white p-0 align-items-stretch">
    <a class="navbar-brand menu-width container-md bg-semi-dark text-center" href="{{ admin_url('/') }}">
        <span class="short">{!! config('admin.logo-mini', config('admin.name')) !!}</span><span class="long">{!! config('admin.logo', config('admin.name')) !!}</span>
    </a>
    <div class="d-flex flex-fill flex-wrap header-items">

        <a class="flex-shrink order-1 order-sm-0 valign-header px-4 link-secondary" type="button" id='menu-toggle' aria-controls="menu" aria-expanded="false" aria-label="Toggle navigation">
            <i class="icon-bars"></i>
        </a>

        <ul class="nav navbar-nav hidden-sm visible-lg-block">
            {!! Admin::getNavbar()->render('left') !!}
        </ul>

        <div class="flex-fill search order-0 order-sm-1" style="display:none;">
            <input class="form-control" type="text" placeholder="Search" aria-label="Search">
        </div>

        <ul class="nav order-2 ms-auto d-flex align-items-center">

            {!! Admin::getNavbar()->render() !!}

            <li class="nav-item d-flex align-items-center">
                <button type="button" class="btn btn-link link-secondary sa-manual-open px-2" data-manual-open data-manual="manual-open" title="{{ Admin::manual()->openLabel() }}" aria-label="{{ Admin::manual()->openLabel() }}" hidden>
                    <i class="icon-question-circle"></i>
                </button>
            </li>

            <li class="nav-item dropdown d-flex align-items-center" data-manual="colors">
                <button type="button" class="btn btn-link link-secondary px-2" data-bs-toggle="dropdown" aria-expanded="false" title="{{ admin_text('panel.colors') }}" aria-label="{{ admin_text('panel.colors') }}">
                    @foreach(\SuperAdmin\Admin\Template\ColorMode::MODES as $mode => $icon)
                        <i class="{{ $icon }}" data-color-mode-icon="{{ $mode }}" @if($mode !== 'light') hidden @endif></i>
                    @endforeach
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @foreach(\SuperAdmin\Admin\Template\ColorMode::MODES as $mode => $icon)
                        <li><button type="button" class="dropdown-item" data-color-mode-set="{{ $mode }}"><i class="{{ $icon }}"></i> {{ admin_text('panel.color_'.$mode) }}</button></li>
                    @endforeach
                </ul>
            </li>

            <li class="nav-item">
                <div class="dropdown user-menu d-flex align-items-center px-3" data-manual="user-menu" href="#" role="button" id="user-menu-link" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="bg-light inline rounded-circle user-image">
                        <img src="{{ Admin::user()->avatar }}" alt="User Image">
                    </span>
                    <span class="hidden-xs">{{ Admin::user()->name }}</span>
                </div>
                <ul class="dropdown-menu dropdown-menu-end user-menu" aria-labelledby="user-menu-link">
                    <!-- The user image in the menu -->
                    <li class="user-header text-center bg-semi-dark p-3">
                        <span class="bg-light inline rounded-circle user-image medium">
                            <img src="{{ Admin::user()->avatar }}" alt="User Image">
                        </span>
                        <p>
                            <h2>{{ Admin::user()->name }}</h2>
                            <small>Member since admin {{ Admin::user()->created_at }}</small>
                        </p>
                    </li>
                    <li class="px-2 pt-2">
                        <a href="{{ admin_url('auth/two-factor') }}" class="btn btn-light w-100"><i class="icon-shield-alt"></i> {{ Admin::twoFactor()->text('menu') }}</a>
                    </li>
                    <li class="user-footer p-2 clearfix">
                        <div class="float-start">
                            <a href="{{ admin_url('auth/setting') }}" class="btn btn-secondary">{{ __('admin.setting') }}</a>
                        </div>
                        <div class="float-end">
                            <a href="{{ admin_url('auth/logout') }}" class="btn no-ajax btn-secondary">{{ __('admin.logout') }}</a>
                        </div>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</header>
