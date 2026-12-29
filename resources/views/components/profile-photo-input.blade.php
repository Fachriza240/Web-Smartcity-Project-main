@props(['id' => 'foto', 'current' => null, 'initial' => '?', 'accept' => 'image/jpeg,image/png,image/webp', 'formats' => 'JPG, PNG, atau WEBP'])

<div class="photo-picker" data-photo-picker>
    <div class="photo-picker__preview">
        <img src="{{ $current ? \App\Support\DatasetFile::url($current) : '' }}" alt="Pratinjau foto profil" data-photo-preview @unless ($current) hidden @endunless>
        <span data-photo-initial @if ($current) hidden @endif>{{ mb_strtoupper(mb_substr($initial, 0, 1)) }}</span>
    </div>
    <label for="{{ $id }}" class="photo-picker__label">Pilih foto profil</label>
    <input id="{{ $id }}" name="foto" type="file" accept="{{ $accept }}" class="form-control" data-photo-file
        data-label="Foto" data-rules="file:jpg,jpeg,png,webp,gif,bmp|filesize:4096" aria-describedby="{{ $id }}-help {{ $id }}-error">
    <button type="button" class="photo-picker__button" data-photo-edit hidden>Atur / pangkas foto</button>
    <small id="{{ $id }}-help" class="photo-picker__help">{{ $formats }}, maksimal 4 MB. Foto baru tersimpan setelah formulir disimpan.</small>
    <div id="{{ $id }}-error" class="photo-picker__error" role="alert" data-photo-error></div>
    @error('foto')<div class="photo-picker__error">{{ $message }}</div>@enderror

    <dialog class="photo-cropper" data-photo-dialog aria-labelledby="{{ $id }}-crop-title" aria-describedby="{{ $id }}-crop-help">
        <div class="photo-cropper__header">
            <h2 id="{{ $id }}-crop-title" class="photo-cropper__title">Atur foto profil</h2>
            <button type="button" class="photo-picker__button photo-cropper__close" data-photo-cancel aria-label="Tutup pangkas foto">&times;</button>
        </div>
        <div class="photo-cropper__body">
            <p id="{{ $id }}-crop-help" class="photo-picker__help">Geser foto untuk mengatur posisi. Gunakan penggeser untuk memperbesar. Area lingkaran menunjukkan tampilan foto profil.</p>
            <div class="photo-cropper__stage">
                <canvas width="640" height="640" data-photo-canvas tabindex="0" role="img" aria-label="Area pangkas foto. Geser dengan mouse atau sentuhan, atau gunakan tombol panah untuk mengatur posisi."></canvas>
            </div>
            <label for="{{ $id }}-zoom" class="photo-picker__label">Perbesar foto</label>
            <input id="{{ $id }}-zoom" type="range" min="1" max="4" step="0.01" value="1" data-photo-zoom>
            <p class="photo-picker__error" role="alert" data-crop-error></p>
        </div>
        <div class="photo-cropper__actions">
            <button type="button" class="photo-picker__button" data-photo-reset>Atur ulang</button>
            <button type="button" class="photo-picker__button" data-photo-cancel>Batal</button>
            <button type="button" class="photo-picker__button photo-picker__button--primary" data-photo-apply>Gunakan foto</button>
        </div>
    </dialog>
</div>
