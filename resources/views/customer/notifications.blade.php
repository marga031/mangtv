@extends ('layouts.app')

@section ('title', 'Notifications | Mang TV Laundry Shop')

@section ('styles')
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
    />
    <link
        rel="stylesheet"
        href="{{ asset('css/customer_dashboard.css') . '?v=7' }}"
    />
@endsection

@section ('content')
    <div class="dashboard customer-dashboard" data-page="notifications">
        @include('shared.customer-sidebar')

        <div class="main">
            <nav class="navbar border-bottom">
                <div class="dashboard-toolbar">
                    <button
                        class="theme-toggle"
                        id="theme-toggle"
                        type="button"
                    >
                        <i class="bi bi-moon-stars-fill"></i>
                    </button>
                    @include('shared.customer-toolbar-profile')
                </div>
            </nav>
            <main class="p-3">
                <div class="container-fluid dashboard-content">
                    <header class="page-header">
                        <div>
                            <span class="dashboard-kicker">STAY UPDATED</span>
                            <h1>Notifications</h1>
                            <p>Important updates about your reservations.</p>
                        </div>
                        <form
                            method="POST"
                            action="{{ route('customer.notifications.read') }}"
                            data-swal-confirm="Mark all notifications as read?"
                            data-swal-confirm-button="Mark all as read"
                        >
                            @csrf
                            @method ('PATCH')
                            <button
                                class="btn btn-soft"
                                id="mark-all-read"
                                type="submit"
                            >
                                <i class="bi bi-check2-all me-1"></i>Mark all as
                                read
                            </button>
                        </form>
                    </header>

                    @if (session('success'))
                        <div class="alert alert-success" role="status">
                            {{ session('success') }}
                        </div>
                    @endif

                    <section
                        class="page-card p-0 overflow-hidden"
                        aria-label="Notification history"
                    >
                        @forelse ($notifications as $notification)
                            <article
                                class="notification-item {{ $notification->read_at ? '' : 'unread' }}"
                            >
                                <span class="notification-icon"
                                    ><i
                                        class="bi {{ str_contains($notification->notification_type, 'reservation') ? 'bi-calendar2-check' : 'bi-basket2' }}"
                                    ></i
                                ></span>
                                <div class="flex-grow-1">
                                    <h3>{{ $notification->subject }}</h3>
                                    <p>{{ $notification->message }}</p>
                                    <small
                                        >{{ \Illuminate\Support\Carbon::parse($notification->created_at)->format('M j, Y g:i A') }} Â· {{ ucfirst($notification->status) }}</small
                                    >
                                </div>
                                @if (!$notification->read_at)
                                    <form
                                        method="POST"
                                        action="{{ route('customer.notifications.read.one', $notification->notification_id) }}"
                                        class="notification-read-form"
                                    >
                                        @csrf
                                        @method ('PATCH')
                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-soft"
                                            aria-label="Mark {{ $notification->subject }} as read"
                                        >
                                            Mark as read
                                        </button>
                                    </form>
                                @else
                                    <span class="badge text-bg-light"
                                        >Read</span
                                    >
                                @endif
                            </article>
                        @empty
                            <div class="notification-item empty-state">
                                <div>
                                    <h3>No notifications yet</h3>
                                    <p>Updates about your reservations will appear here.</p>
                                </div>
                            </div>
                        @endforelse
                    </section>
                    <div class="mt-3">{{ $notifications->links() }}</div>
                </div>
            </main>
        </div>
    </div>
@endsection

@section ('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/crud_modals.js') }}?v=6"></script>
    <script src="{{ asset('js/customer_dashboard.js') }}?v=2"></script>
    <script src="{{ asset('js/session-revalidation.js') }}?v=1"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
@endsection
