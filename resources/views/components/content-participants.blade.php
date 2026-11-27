@props(['record', 'dosens', 'kind'])
@php($selectedMembers = array_map('intval', (array) old('smartcity_contributors', session()->hasOldInput('participants_present') ? [] : \App\Support\ContentParticipants::recipientIds($record))))
<fieldset class="border rounded p-3 mb-3">
    <legend class="float-none w-auto px-2 fs-6">Anggota terkait</legend>
    <input type="hidden" name="participants_present" value="1">
    <p class="form-text">Pilih akun dosen Smart City yang terlibat. Dosen terpilih mendapat notifikasi dan data ini masuk dalam penilaian potensinya sesuai periode DSS.</p>
    @if ($kind === 'aktivitas')
        <p class="form-text">Untuk penelitian, abdimas, dan produk, pilihan peran berlaku bagi dosen utama. Dosen tambahan dihitung sebagai anggota.</p>
    @endif
    <div class="row g-2 mb-3" style="max-height: 18rem; overflow-y: auto">
        @foreach ($dosens as $dosen)
            <div class="col-12 col-md-6">
                <label class="form-check d-flex gap-2 align-items-start">
                    <input class="form-check-input flex-shrink-0" type="checkbox" name="smartcity_contributors[]" value="{{ $dosen->id }}" @checked(in_array((int) $dosen->id, $selectedMembers, true))>
                    <span class="form-check-label text-break">{{ $dosen->fullname }}</span>
                </label>
            </div>
        @endforeach
    </div>
    @error('smartcity_contributors')<div class="text-danger">{{ $message }}</div>@enderror
    @error('smartcity_contributors.*')<div class="text-danger">{{ $message }}</div>@enderror
    <label for="external_contributors" class="form-label">Dosen non-Smart City / mahasiswa yang terlibat</label>
    <textarea id="external_contributors" name="external_contributors" class="form-control" rows="3" maxlength="5000" placeholder="Pisahkan nama dengan koma atau baris baru">{{ old('external_contributors', $record->external_contributors) }}</textarea>
    <div class="form-text">Nama ditampilkan pada detail {{ $kind }}. Isian ini tidak membuat akun dan tidak menambah peserta DSS.</div>
    @error('external_contributors')<div class="text-danger">{{ $message }}</div>@enderror
</fieldset>
