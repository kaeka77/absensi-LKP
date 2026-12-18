<x-layout title="Pengaturan">
    <x-page-heading title="Pengaturan" description="Kelola nama dan logo yang muncul di beranda dan halaman masuk." />
    <div class="split-grid">
        <section class="card panel">
            <h2 id="branding-heading">Nama aplikasi</h2>
            <form action="{{ route('admin.branding.identity') }}" method="post" class="form-stack" aria-labelledby="branding-heading">
                @csrf
                @method('PATCH')
                <x-field name="display_name" label="Nama yang ditampilkan" :value="old('display_name', $branding->display_name)"
                    required maxlength="60" hint="Nama ini juga tampil di judul tab browser." />
                <fieldset @error('show_logo') aria-describedby="branding-mode-error" @enderror>
                    <legend>Tampilan di kiri atas</legend>
                    <div class="radio-list">
                        @foreach (['1' => 'Nama dan logo', '0' => 'Nama saja'] as $value => $label)
                            <div class="radio-option">
                                <input type="radio" id="branding-mode-{{ $value }}" name="show_logo" value="{{ $value }}" required
                                    @checked((string) old('show_logo', (int) $branding->show_logo) === (string) $value)
                                    @error('show_logo') aria-invalid="true" @enderror>
                                <label for="branding-mode-{{ $value }}">
                                    {{ $label }} <x-icon :name="$value ? 'image' : 'type'" size="18" />
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('show_logo')<small id="branding-mode-error" class="field-error">{{ $message }}</small>@enderror
                </fieldset>
                <button type="submit" class="button button-primary"><x-icon name="save" size="17" /> Simpan nama dan tampilan</button>
            </form>
        </section>
        <section class="card panel">
            <h2 id="logo-heading">Logo saat ini</h2>
            <div class="logo-preview">
                <x-logo-image :branding="$branding" class="brand-logo" alt="Logo aplikasi saat ini" />
                <span class="status status-{{ $branding->hasCustomLogo() ? 'approved' : 'upcoming' }}">{{ $branding->hasCustomLogo() ? 'Logo kustom' : 'Logo bawaan' }}</span>
            </div>
            <form action="{{ route('admin.branding.update') }}" method="post" enctype="multipart/form-data" class="form-stack" aria-label="Unggah logo baru">
                @csrf
                <x-field name="logo" label="Pilih logo baru" type="file" accept="image/png,image/jpeg,image/webp" required
                    hint="PNG, JPEG, atau WebP. Maksimal 1 MB dan 1.600 × 1.600 piksel. Untuk latar transparan, gunakan PNG atau WebP transparan." />
                <button type="submit" class="button button-primary"><x-icon name="upload" size="17" /> Simpan logo</button>
            </form>
            @if ($branding->logo_path)
                <form action="{{ route('admin.branding.reset') }}" method="post" class="form-stack separated-form" aria-label="Hapus logo kustom">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button button-danger" aria-describedby="logo-reset-hint"><x-icon name="trash" size="17" /> Hapus logo kustom</button>
                    <p id="logo-reset-hint" class="field-hint">Logo bawaan akan dipakai kembali.</p>
                </form>
            @endif
        </section>
    </div>
</x-layout>
