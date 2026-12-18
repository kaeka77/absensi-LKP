<x-auth-page title="Daftar sebagai siswa" description="Pilih kelas yang kamu ikuti. Admin akan memeriksa pendaftaranmu sebelum absensi dibuka.">
    @if ($courses->isEmpty())
        <div class="notice notice-bad" role="status">
            <x-icon name="calendar" size="18" />
            <span>Belum ada kelas. Hubungi admin lembaga kursus untuk mengetahui kapan pendaftaran dibuka.</span>
        </div>
    @else
        <form action="{{ route('registration.store') }}" method="post" class="form-stack" aria-labelledby="auth-heading">
            @csrf
            <x-field name="name" label="Nama lengkap" :value="old('name')" required autocomplete="name" enterkeyhint="next" maxlength="100" />
            <x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="username" spellcheck="false" enterkeyhint="next" maxlength="255" />
            <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" minlength="8" maxlength="72" hint="Minimal 8 karakter." />
            <div class="form-field">
                <label for="course_id"><span>Kelas <span class="required-mark" aria-hidden="true">*</span></span></label>
                <select name="course_id" id="course_id" required class="course-select"
                    @error('course_id') aria-invalid="true" aria-describedby="course-error" @enderror>
                    <button type="button"><selectedcontent></selectedcontent></button>
                    <option value="">Pilih kelas</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>{{ $course->name }} · {{ $course->code }}</option>
                    @endforeach
                </select>
                @error('course_id')<small id="course-error" class="field-error">{{ $message }}</small>@enderror
            </div>
            <button type="submit" class="button button-primary button-wide"><x-icon name="person" size="17" /> Daftar akun siswa</button>
        </form>
    @endif
    <p class="auth-switch">Sudah punya akun? <a class="text-link" href="{{ route('login') }}">Masuk</a></p>
</x-auth-page>
