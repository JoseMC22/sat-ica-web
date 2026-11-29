@php
    /*
     | Public banner slot (S8).
     |
     | Contract: $banner (Banner|null) supplied by the caller, normally from
     | App\Services\BannerRotationService. Server-rendered only: zero inline
     | JavaScript (S5/L13), the click and the impression are plain links to the
     | anonymized tracking endpoints.
     |
     | Privacy: the impression pixel hits a route that only increments an
     | aggregate counter. No cookie is read or written, and no visitor data is
     | attached to the request.
     */
    $banner = $banner ?? null;
    $imageUrl = $banner instanceof \App\Models\Banner
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path)
        : null;
@endphp

@if ($banner instanceof \App\Models\Banner)
    <figure class="flex flex-col gap-2">
        @if ($banner->hasDestination())
            <a href="{{ route('banners.click', $banner) }}"
               rel="noopener"
               class="inline-flex rounded-xl">
                <img src="{{ $imageUrl }}"
                     alt="{{ $banner->alt_text ?? '' }}"
                     loading="lazy"
                     decoding="async"
                     @if ($banner->zone?->width) width="{{ $banner->zone->width }}" @endif
                     @if ($banner->zone?->height) height="{{ $banner->zone->height }}" @endif
                     class="h-auto w-full rounded-xl border border-ink-200">
            </a>
        @else
            <img src="{{ $imageUrl }}"
                 alt="{{ $banner->alt_text ?? '' }}"
                 loading="lazy"
                 decoding="async"
                 @if ($banner->zone?->width) width="{{ $banner->zone->width }}" @endif
                 @if ($banner->zone?->height) height="{{ $banner->zone->height }}" @endif
                 class="h-auto w-full rounded-xl border border-ink-200">
        @endif

        {{-- Impression counter: decorative, hidden from assistive technology. --}}
        <img src="{{ route('banners.impress', $banner) }}"
             alt=""
             aria-hidden="true"
             width="1"
             height="1"
             loading="lazy">
    </figure>
@endif
