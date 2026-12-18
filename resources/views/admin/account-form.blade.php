@use('App\Models\User')
@php
    $editing = $account !== null;
    $title = $editing ? 'Edit akun' : 'Tambah akun';
@endphp
<x-layout :title="$title">
    <x-page-heading :title="$editing ? 'Edit akun '.$account->name : $title" :description="$account?->roleLabel()">
        <a class="button button-quiet" href="{{ route('admin.accounts.index') }}">Kembali ke akun</a>
    </x-page-heading>
    <section class="card panel form-width">
        <form action="{{ $editing ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}" method="post" class="form-stack" aria-label="{{ $title }}">
            @csrf
            @if ($editing)@method('PATCH')@endif
            <x-field name="name" label="Nama lengkap" :value="old('name', $account?->name)" required autocomplete="name" maxlength="100" />
            <x-field name="email" label="Email" type="email" :value="old('email', $account?->email)" required autocomplete="email" spellcheck="false" maxlength="255" />
            @if (! $editing)
                <label>Peran
                    <select name="role" required>
                        @foreach (User::ROLES as $key => $label)
                            <option value="{{ $key }}" @selected(old('role') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif ($account->hasUnapprovedRegistration())
                <p class="muted">Status akun ditentukan dari <a class="text-link" href="{{ route('admin.registrations.index', ['status' => $account->registration->status]) }}">pendaftaran siswa</a>.</p>
            @elseif ($account->role !== 'admin')
                <label>Status
                    <select name="active" required>
                        <option value="1" @selected((string) old('active', (int) $account->active) === '1')>Aktif</option>
                        <option value="0" @selected((string) old('active', (int) $account->active) === '0')>Nonaktif</option>
                    </select>
                </label>
            @endif
            <x-field name="password" type="password" :label="$editing ? 'Kata sandi baru' : 'Kata sandi'"
                :hint="$editing ? 'Isi jika perlu mengganti kata sandi.' : 'Minimal 8 karakter.'"
                :required="! $editing" minlength="8" maxlength="72" autocomplete="new-password" />
            <button type="submit" class="button button-primary"><x-icon :name="$editing ? 'save' : 'plus'" size="17" /> {{ $editing ? 'Simpan perubahan' : 'Tambah akun' }}</button>
        </form>
    </section>
</x-layout>
