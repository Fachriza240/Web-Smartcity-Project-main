@props(['record', 'dosens'])
@php
    $memberNames = $record->participantNames($dosens)->implode('; ');
@endphp
@if ($memberNames !== '')
    <div class="small text-break mt-1">Dosen Smart City: {{ $memberNames }}</div>
@endif
