@extends ('layouts.ownerstaff')

@section ('title', 'Archived Records')
@section ('page_title', 'Archived Records')

@section ('content')
    <section class="content-card">
        <div class="section-header">
            <div>
                <h5>Archived records</h5>
                <small>Deleted records can be restored before they are permanently removed.</small>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Record</th><th>Details</th><th>Archived</th><th>Permanent removal</th><th></th></tr></thead>
                <tbody>
                    @forelse ($archives as $archive)
                        @php
                            $record = json_decode($archive->record_data, true) ?: [];
                            $kind = $archive->source_table === 'expenses' ? 'Expense' : 'Reservation slot';
                            $details = $archive->source_table === 'expenses'
                                ? (($record['description'] ?? 'Expense').' · '.($record['category'] ?? '').' · ₱'.number_format((float) ($record['amount'] ?? 0), 2))
                                : (($record['slot_date'] ?? '').' · '.($record['start_time'] ?? '').'–'.($record['end_time'] ?? ''));
                        @endphp
                        <tr>
                            <td>{{ $kind }} #{{ $archive->source_key }}</td>
                            <td>{{ $details }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($archive->archived_at)->format('M j, Y g:i A') }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($archive->expires_at)->diffForHumans() }}</td>
                            <td>
                                <form method="POST" action="{{ route('owner.archives.restore', $archive->archive_id) }}" data-swal-confirm="Restore this record to the system?" data-swal-title="Restore record" data-swal-confirm-button="Restore">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Restore</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4">There are no archived records awaiting permanent removal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $archives->links() }}
    </section>
@endsection
