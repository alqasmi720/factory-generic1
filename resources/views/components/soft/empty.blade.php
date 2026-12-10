@props([
    'icon' => 'bi-inbox',
    'title' => 'Nothing here yet',
    'message' => '',
])
<div class="soft-empty">
    <div class="soft-empty-icon">
        <i class="bi {{ $icon }}"></i>
    </div>
    @if($title)
        <h3 class="soft-empty-title">{{ $title }}</h3>
    @endif
    @if($message)
        <p class="soft-empty-text">{{ $message }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>
