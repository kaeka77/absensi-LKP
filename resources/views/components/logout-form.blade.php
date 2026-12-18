@props(['inDialog' => false])

<form class="button-group logout-actions" method="post" action="{{ route('logout') }}">
    @csrf
    @if ($inDialog)
        <button type="submit" formmethod="dialog" class="button button-quiet" autofocus>Batal</button>
    @else
        <a class="button button-quiet" href="{{ route('home') }}">Batal</a>
    @endif
    <button type="submit" class="button button-primary"><x-icon name="logout" size="17" /> Ya, keluar</button>
</form>
