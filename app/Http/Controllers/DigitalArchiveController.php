<?php

namespace App\Http\Controllers;

use App\Http\Requests\DigitalArchiveRequest;
use App\Models\DigitalArchive;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DigitalArchiveController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('arquivo_digital.ler');

        $search = $request->input('search');
        $category = $request->input('category');
        $entityId = $request->input('entity_id');

        $archives = DigitalArchive::query()
            ->with(['entity:id,name', 'uploader:id,name'])
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($entityId, fn ($q) => $q->where('entity_id', $entityId))
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('original_filename', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('entity', fn ($eq) => $eq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $categories = DigitalArchive::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('finance/DigitalArchive', [
            'archives' => $archives,
            'categories' => $categories,
            'entities' => Entity::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => $request->only('search', 'category', 'entity_id'),
            'canManage' => Gate::allows('arquivo_digital.gerir'),
        ]);
    }

    public function store(DigitalArchiveRequest $request): RedirectResponse
    {
        Gate::authorize('arquivo_digital.gerir');

        $user = $request->user();
        assert($user instanceof User);

        $file = $request->file('document');
        $path = $file->store('digital-archive');

        DigitalArchive::create([
            'title' => (string) $request->validated('title'),
            'category' => (string) $request->validated('category'),
            'entity_id' => $request->validated('entity_id'),
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => (string) $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
            'uploaded_by' => $user->id,
            'notes' => $request->validated('notes'),
        ]);

        return back();
    }

    public function download(DigitalArchive $digitalArchive): StreamedResponse
    {
        Gate::authorize('arquivo_digital.ler');

        if (!Storage::exists($digitalArchive->file_path)) {
            abort(404);
        }

        return Storage::download($digitalArchive->file_path, $digitalArchive->original_filename);
    }

    public function destroy(DigitalArchive $digitalArchive): RedirectResponse
    {
        Gate::authorize('arquivo_digital.gerir');

        if (Storage::exists($digitalArchive->file_path)) {
            Storage::delete($digitalArchive->file_path);
        }

        $digitalArchive->delete();

        return back();
    }
}