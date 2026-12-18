<x-auth-page title="Masuk ke akun" description="Gunakan email dan kata sandi akunmu.">
    <form action="{{ route('login.store') }}" method="post" class="form-stack" aria-labelledby="auth-heading">
        @csrf
        <x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="username" spellcheck="false" enterkeyhint="next" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" enterkeyhint="done" />
        <button class="button button-primary button-wide" type="submit"><x-icon name="in" size="17" /> Masuk</button>
    </form>
    <p class="auth-switch">Belum punya akun? <a class="text-link" href="{{ route('registration.create') }}">Daftar sebagai siswa</a></p>
</x-auth-page>
