@props(['user', 'editable' => false])
@if ($editable)
    <fieldset class="border rounded p-3 my-3">
        <legend class="float-none w-auto px-2 fs-6">Profil Akademik dan Keanggotaan</legend>
        <div class="row g-3">
            @foreach (\App\Support\DosenProfile::FIELDS as $field => [$label, $column])
                <div class="col-12 col-md-6" data-field>
                    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                    @if (str_ends_with($field, '_url'))
                        <input type="url" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $user->$field) }}" maxlength="2000">
                    @else
                        <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="5000">{{ old($field, $user->$field) }}</textarea>
                    @endif
                    @error($field)<div class="text-danger">{{ $message }}</div>@enderror
                </div>
            @endforeach
        </div>
    </fieldset>
@else
    <section class="sc-panel">
        <h2 class="sc-panel__title">Profil Akademik dan Keanggotaan</h2>
        <dl>
            @foreach (\App\Support\DosenProfile::FIELDS as $field => [$label, $column])
                @if ($user->$field)
                    <dt>{{ $label }}</dt>
                    <dd class="text-break" style="white-space: pre-wrap">{{ $user->$field }}</dd>
                @endif
            @endforeach
        </dl>
    </section>
@endif
