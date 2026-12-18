<x-layout title="Riwayat">
    <x-page-heading title="Riwayat absensi" description="Catatan masuk, pulang, dan status kehadiranmu.">
        <a class="button button-quiet" href="{{ route('requests.index') }}"><x-icon name="request" size="17" /> Ajukan koreksi</a>
    </x-page-heading>
    <section class="card">
        <x-record-table :records="$records" :now="$now" />
        <x-pager :paginator="$records" />
    </section>
</x-layout>
