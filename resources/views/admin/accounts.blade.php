<x-layout title="Akun">
    <x-page-heading title="Daftar akun">
        <a class="button button-primary" href="{{ route('admin.accounts.create') }}"><x-icon name="plus" size="17" /> Tambah akun</a>
    </x-page-heading>
    <section class="card">
        <div class="table-scroll accounts-table-region" tabindex="0" role="region" aria-labelledby="accounts-caption">
            <table class="account-table">
                <caption class="sr-only" id="accounts-caption">Daftar akun siswa, pengajar, dan admin</caption>
                <thead>
                    <tr>
                        <th scope="col" class="account-name">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="account-actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <th scope="row" class="account-name">
                                {{ $account->name }}
                                @if ($account->is(auth()->user()))<small class="account-self">Akunmu</small>@endif
                            </th>
                            <td class="account-email">{{ $account->email }}</td>
                            <td>{{ $account->roleLabel() }}</td>
                            <td><x-account-status :account="$account" /></td>
                            <td>
                                <div class="account-actions">
                                    <a class="button button-quiet" href="{{ route('admin.accounts.show', $account) }}" aria-label="Detail {{ $account->name }}"><x-icon name="eye" size="15" /> Detail</a>
                                    <a class="button button-quiet" href="{{ route('admin.accounts.edit', $account) }}" aria-label="Edit {{ $account->name }}"><x-icon name="pencil" size="15" /> Edit</a>
                                    @unless ($account->is(auth()->user()))
                                        <form method="post" action="{{ route('admin.accounts.destroy', $account) }}"
                                            data-confirm="Hapus akun {{ $account->name }}? Riwayat absensinya tetap tersimpan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="button button-danger" aria-label="Hapus {{ $account->name }}"><x-icon name="trash" size="15" /> Hapus</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty compact"><strong>Belum ada akun</strong></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-pager :paginator="$accounts" />
    </section>
</x-layout>
