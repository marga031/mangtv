@extends ('layouts.app')

@section ('title', 'Set Up Staff Account | Mang TV Laundry Shop')

@section ('styles')
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    />
@endsection

@section ('content')
    <main class="container py-5" style="max-width: 560px">
        <div class="card border-0 shadow-sm p-4">
            <p class="text-uppercase text-muted small fw-bold mb-2">Staff account setup</p>
            <h1 class="h3">Create your password</h1>
            <p class="text-muted">This secure link is for {{ $invitation->email }} and expires {{ date('M j, Y g:i A', strtotime($invitation->expires_at)) }}.</p>
            <form
                method="POST"
                action="{{ route('staff.setup.complete', $token) }}"
            >
                @csrf
                <label class="form-label" for="password">Password</label>
                <input
                    class="form-control mb-3"
                    id="password"
                    type="password"
                    name="password"
                    minlength="12"
                    autocomplete="new-password"
                    required
                />
                <label class="form-label" for="password_confirmation"
                    >Confirm password</label
                >
                <input
                    class="form-control mb-3"
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    minlength="12"
                    autocomplete="new-password"
                    required
                />
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <button class="btn btn-primary w-100" type="submit">
                    Finish account setup
                </button>
            </form>
        </div>
    </main>
@endsection
