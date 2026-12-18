{{-- Carousel settings: ".logos-slider" in public/assests/js/script.js. Styles: service.css. --}}
@if(!empty($list_item))
<div class="section logos-slider-section">
    <div class="container">
        @if(!empty($title))
            <h2>{{ $title }}</h2>
        @endif
        <div class="logos-slider">
            @foreach($list_item as $item)
                @php
                    $name = $item['name'] ?? '';
                    $logo = !empty($item['image']) ? get_file_url($item['image'], 'full') : ($item['logo_file'] ?? '');
                    $show_name = !$logo || !empty($item['show_name']);
                    $tag = !empty($item['link']) ? 'a' : 'div';
                @endphp
                <div class="logos-slide">
                    <{{ $tag }} class="logos-card{{ $logo && $show_name ? ' has-name' : '' }}" @if($tag === 'a') href="{{ $item['link'] }}" target="_blank" rel="noopener" @endif>
                        @if($logo)
                            <img src="{{ $logo }}" alt="{{ $show_name ? '' : $name }}" width="120" height="48">
                        @endif
                        @if($show_name)
                            <span>{{ $name }}</span>
                        @endif
                    </{{ $tag }}>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif
