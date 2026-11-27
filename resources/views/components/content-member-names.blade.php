@props(['record', 'dosens'])
@php
    $memberIds = array_values(array_unique(array_filter(array_merge($record->smartcity_contributors ?? [], [$record->user_id]))));
    $memberNames = $dosens->whereIn('id', $memberIds)->pluck('fullname')->implode('; ');
@endphp
@if ($memberNames !== '')
    <div class="small text-break mt-1">Dosen Smart City: {{ $memberNames }}</div>
@endif
