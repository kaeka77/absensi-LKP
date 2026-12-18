@use('App\Support\Wib')
<x-layout title="Kehadiran Kelas">
    <x-page-heading :title="$meeting->course->name"
        :description="Wib::date($meeting->starts_at, 'l, d F Y') . ' · ' . Wib::time($meeting->starts_at) . '–' . Wib::time($meeting->ends_at) . ' WIB'">
        <a class="button button-quiet" href="{{ route('teaching') }}">Kembali ke kelas</a>
    </x-page-heading>
    <section class="card"><x-record-table :records="$records" :now="$now" mode="roster" /></section>
</x-layout>
