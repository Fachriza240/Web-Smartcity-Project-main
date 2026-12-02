<?php

namespace App\Http\Controllers;

use App\Services\PublicFileService;
use App\Support\DosenCatalog;
use Illuminate\Http\Request;

class DosenCatalogController extends Controller
{
    public function index(Request $request, string $entity)
    {
        [$model, , $label, $titleField] = DosenCatalog::definition($entity);
        $records = $model::where('submitted_by', $request->user()->id)->latest()->paginate(15);
        return view('halaman-dosen.katalog.index', compact('entity', 'label', 'titleField', 'records'));
    }

    public function create(string $entity)
    {
        [$model] = DosenCatalog::definition($entity);
        return $this->form($entity, new $model);
    }

    public function edit(Request $request, string $entity, int $id)
    {
        return $this->form($entity, $this->owned($request, $entity, $id));
    }

    private function form(string $entity, $record)
    {
        [, , $label, $titleField, $fields, $uploads] = DosenCatalog::definition($entity);
        return view('halaman-dosen.katalog.form', compact('entity', 'label', 'titleField', 'fields', 'uploads', 'record'));
    }

    public function store(Request $request, string $entity)
    {
        [$model] = DosenCatalog::definition($entity);
        $record = new $model;
        $record->forceFill(['submitted_by'=>$request->user()->id, 'requires_admin_approval'=>true]);
        return $this->save($request, $entity, $record);
    }

    public function update(Request $request, string $entity, int $id)
    {
        return $this->save($request, $entity, $this->owned($request, $entity, $id));
    }

    private function save(Request $request, string $entity, $record)
    {
        [, $validator, , , , $mapping] = DosenCatalog::definition($entity);
        $request->merge(['status'=>'Draft']);
        $data = app($validator)->validatedData($request, $record);
        $uploads = [];
        foreach ($mapping as $attribute => [$field, $directory]) {
            unset($data[$field]);
            $uploads[$attribute] = [$request->file($field), $directory];
        }
        app(PublicFileService::class)->save($record, $data, $uploads);
        return redirect()->route('dosen.katalog.index', $entity)
            ->with('success', 'Data disimpan sebagai Draft dan menunggu persetujuan admin.');
    }

    public function destroy(Request $request, string $entity, int $id)
    {
        [, , , , , $uploads] = DosenCatalog::definition($entity);
        app(PublicFileService::class)->delete($this->owned($request, $entity, $id), array_keys($uploads));
        return redirect()->route('dosen.katalog.index', $entity)->with('success', 'Data berhasil dihapus.');
    }

    private function owned(Request $request, string $entity, int $id)
    {
        [$model] = DosenCatalog::definition($entity);
        return $model::where('submitted_by', $request->user()->id)->findOrFail($id);
    }
}
