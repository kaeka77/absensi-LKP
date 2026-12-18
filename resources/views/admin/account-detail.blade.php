@use('App\Support\Wib')
<x-layout title="Detail Akun">
    <x-page-heading :title="$account->name" :description="$account->roleLabel()">
        <div class="button-group">
            <a class="button button-quiet" href="{{ route('admin.accounts.index') }}">Kembali ke akun</a>
            <a class="button button-primary" href="{{ route('admin.accounts.edit', $account) }}"><x-icon name="pencil" size="17" /> Edit akun</a>
        </div>
    </x-page-heading>
    <section class="card panel form-width">
        <h2>Detail akun</h2>
        <dl class="detail-list account-detail">
            <div><dt>Email</dt><dd>{{ $account->email }}</dd></div>
            <div><dt>Peran</dt><dd>{{ $account->roleLabel() }}</dd></div>
            <div><dt>Status</dt><dd><x-account-status :account="$account" /></dd></div>
            <div><dt>Dibuat</dt><dd>{{ Wib::date($account->created_at, 'd M Y') }}</dd></div>
            @if ($account->registration)
                <div><dt>Kelas yang dipilih</dt><dd>{{ $account->registration->course->name }}</dd></div>
            @endif
            @if ($account->courses->isNotEmpty())
                <div><dt>Kelas aktif</dt><dd>{{ $account->courses->sortBy('name')->pluck('name')->join(', ') }}</dd></div>
            @endif
        </dl>
    </section>
</x-layout>
