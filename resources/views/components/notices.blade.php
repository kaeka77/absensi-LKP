@if (session('success'))
    <div class="notice notice-good" role="status">
        <x-icon name="check" size="18" /> <span>{{ session('success') }}</span>
    </div>
@endif
@if ($errors->any())
    <div class="notice notice-bad" role="alert">
        <x-icon name="alert" size="18" />
        <div>
            @foreach ($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    </div>
@endif
