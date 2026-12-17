<ul {!! $options !!}>
    @foreach ($menu_nodes->loadMissing('metadata') as $key => $row)
        @php
            $normalizedTitle = \Illuminate\Support\Str::lower(trim(strip_tags($row->title)));
            $isHiddenTopMenuItem = in_array($normalizedTitle, ['faq', 'faqs', 'contact', 'contacts', 'contact us'], true);

            if ($isHiddenTopMenuItem) {
                continue;
            }

            $isAffiliateItem = \Illuminate\Support\Str::lower(trim(strip_tags($row->title))) === 'affiliate';
            $itemTitle = $isAffiliateItem ? trans('plugins/coops::coops.public.menu_name') : $row->title;
            $itemUrl = $isAffiliateItem ? route('coops.public.index') : url($row->url);
            $itemActive = $row->active || ($isAffiliateItem && request()->routeIs('coops.public.index'));
        @endphp
        <li @if ($row->has_child || $row->css_class || $itemActive) class="@if ($row->has_child) menu-item-has-children @endif @if ($row->css_class) {{ $row->css_class }} @endif @if ($itemActive) current-menu-item @endif" @endif>
            <a href="{{ $itemUrl }}" @if ($row->target !== '_self' && ! $isAffiliateItem) target="{{ $row->target }}" @endif>
                {!! $row->icon_html !!}{{ $itemTitle }}
            </a>
            @if ($row->has_child)
                <span class="sub-toggle"></span>
                {!! Menu::generateMenu([
                    'menu'       => $menu,
                    'menu_nodes' => $row->child,
                    'view'       => 'menu',
                    'options' => [
                        'class' => 'sub-menu',
                    ]
                ]) !!}
            @endif
        </li>
    @endforeach

</ul>
