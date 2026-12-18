@props(['iconOnly' => false])

<a href="{{ route('logout.confirm') }}" data-logout-trigger
    @class(['icon-button' => $iconOnly, 'button button-quiet' => ! $iconOnly])
    @if ($iconOnly) title="Keluar" aria-label="Keluar" @endif>
    <x-icon name="logout" :size="$iconOnly ? 19 : 17" />
    @unless ($iconOnly)<span>Keluar</span>@endunless
</a>

@pushOnce('dialogs')
    <dialog id="logout-dialog" class="logout-dialog" aria-labelledby="logout-title">
        <h2 id="logout-title">Keluar dari akun?</h2>
        <x-logout-form in-dialog />
    </dialog>
@endPushOnce
