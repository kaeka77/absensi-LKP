@props(['records', 'now', 'mode' => 'self'])
@use('App\Support\Wib')
@if ($records->count())
    <div class="table-scroll">
        <table>
            <thead><tr>
                @if ($mode !== 'self')<th>Nama</th>@endif
                @if ($mode !== 'roster')<th>Kelas</th><th>Tanggal</th>@endif
                <th>Masuk</th><th>Pulang</th><th>Status</th>
                @if ($mode === 'admin')<th><span class="sr-only">Detail</span></th>@endif
            </tr></thead>
            <tbody>
                @foreach ($records as $record)
                    <tr>
                        @if ($mode !== 'self')<td><strong>{{ $record->user->name }}</strong><small>{{ $record->user->roleLabel() }}</small></td>@endif
                        @if ($mode !== 'roster')
                            <td><strong>{{ $record->meeting->course->name }}</strong></td>
                            <td class="no-wrap">{{ Wib::date($record->meeting->starts_at) }}</td>
                        @endif
                        <td class="no-wrap">{{ Wib::time($record->entry(), true) }}</td>
                        <td class="no-wrap">{{ Wib::time($record->exitTime(), true) }}</td>
                        <td><x-record-status :record="$record" :now="$now" /></td>
                        @if ($mode === 'admin')<td><a class="text-link" href="{{ route('admin.reports.show', $record) }}">Detail<span class="sr-only"> {{ $record->user->name }}</span></a></td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="empty"><span class="empty-icon"><x-icon name="history" /></span><strong>Belum ada catatan</strong></div>
@endif
