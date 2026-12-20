@php
    $profileUser = auth()->user();
    $profileCustomer = $profileUser->customer;
    $profileName = $profileCustomer?->full_name ?? $profileUser->full_name;
    $profileInitials = \Illuminate\Support\Str::upper(
        collect(preg_split('/\s+/', trim((string) $profileName), -1, PREG_SPLIT_NO_EMPTY))
            ->take(2)
            ->map(fn (string $part): string => \Illuminate\Support\Str::substr($part, 0, 1))
            ->implode('')
    ) ?: '?';
@endphp
<a
    class="toolbar-profile"
    href="{{ route('customer.settings') }}"
    aria-label="Edit profile for {{ $profileName }}"
>
    @if (!empty($profileCustomer?->profile_picture_path))
        <img
            class="toolbar-profile-picture"
            src="{{ route('customer.profile-picture') }}"
            alt=""
        />
    @else
        <span
            class="toolbar-profile-picture toolbar-profile-initials"
            aria-hidden="true"
            >{{ $profileInitials }}</span
        >
    @endif
    <span class="toolbar-profile-name">{{ $profileName }}</span>
    <i class="bi bi-pencil-square" aria-hidden="true"></i>
</a>
