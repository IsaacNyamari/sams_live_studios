@props([
    'media',
    'variant' => 'medium',
    'sizes' => '100vw',
    'alt' => null,
    'lazy' => true,
    'imgClass' => '',
])
{{--
    Responsive <picture> for a Media item: WebP srcset with JPEG/PNG fallback,
    intrinsic width/height to prevent layout shift, lazy by default.
    Never serves the original upload.
--}}
@if ($media && $media->isReady())
    @php
        $size = $media->variantSize($variant);
        $alt ??= $media->altText();
        $upTo = match ($variant) {
            'thumb' => ['thumb'],
            'medium' => ['thumb', 'medium'],
            default => ['thumb', 'medium', 'large'],
        };
    @endphp
    <picture {{ $attributes }}>
        @if ($media->is_animated)
            <img src="{{ $media->masterUrl() }}" alt="{{ $alt }}" width="{{ $media->width }}" height="{{ $media->height }}"
                 @if ($lazy) loading="lazy" @endif decoding="async" class="{{ $imgClass }}">
        @else
            @if ($media->hasWebp())
                <source type="image/webp" srcset="{{ $media->srcset('webp', $upTo) }}" sizes="{{ $sizes }}">
            @endif
            <img src="{{ $media->url($variant) }}" srcset="{{ $media->srcset('fallback', $upTo) }}" sizes="{{ $sizes }}"
                 alt="{{ $alt }}" width="{{ $size['width'] }}" height="{{ $size['height'] }}"
                 @if ($lazy) loading="lazy" @endif decoding="async" class="{{ $imgClass }}">
        @endif
    </picture>
@endif
