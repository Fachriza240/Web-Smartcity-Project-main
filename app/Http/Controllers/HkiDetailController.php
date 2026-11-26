<?php

namespace App\Http\Controllers;

use App\Models\Hki;

class HkiDetailController extends Controller
{
    public function __invoke(Hki $hki)
    {
        abort_unless($hki->status === Hki::STATUS_PUBLISH, 404);
        return view('hki.show', compact('hki'));
    }
}
