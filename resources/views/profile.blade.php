<x-layout title="Profil">
    <x-page-heading title="Profil siswa" description="Kelola nama, email, dan kata sandimu." />
    <div class="split-grid">
        <section class="card panel">
            <h2 id="profile-details">Informasi akun</h2>
            <form action="{{ route('profile.update') }}" method="post" class="form-stack" aria-labelledby="profile-details">
                @csrf
                @method('PATCH')
                <x-field id="profile-name" name="name" label="Nama lengkap" :value="old('name', $student->name)"
                    required autocomplete="name" maxlength="100" bag="profile" />
                <x-field id="profile-email" name="email" label="Email" type="email" :value="old('email', $student->email)"
                    required autocomplete="username" spellcheck="false" maxlength="255" bag="profile" />
                <button class="button button-primary" type="submit"><x-icon name="save" size="17" /> Simpan profil</button>
            </form>
            <section class="profile-courses" aria-labelledby="profile-courses">
                <h3 id="profile-courses">Kelas yang diikuti</h3>
                @if ($courses->isEmpty())
                    <p class="muted">Belum ada kelas yang terdaftar.</p>
                @else
                    <ul>
                        @foreach ($courses as $course)
                            <li>{{ $course->name }} <small class="muted">{{ $course->code }}</small></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </section>
        <section class="card panel">
            <h2 id="profile-password">Ganti kata sandi</h2>
            <form action="{{ route('profile.password') }}" method="post" class="form-stack" aria-labelledby="profile-password">
                @csrf
                @method('PATCH')
                <input type="hidden" name="email" value="{{ $student->email }}" autocomplete="username">
                <x-field name="current_password" label="Kata sandi saat ini" type="password" required autocomplete="current-password" bag="credentials" />
                <x-field id="profile-new-password" name="password" label="Kata sandi baru" type="password" required autocomplete="new-password"
                    minlength="8" maxlength="72" bag="credentials" hint="Minimal 8 karakter." />
                <button class="button button-primary" type="submit">Ganti kata sandi</button>
            </form>
        </section>
    </div>
</x-layout>
