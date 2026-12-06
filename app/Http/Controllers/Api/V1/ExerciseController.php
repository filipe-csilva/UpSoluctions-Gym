<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExerciseRequest;
use App\Http\Requests\UpdateExerciseRequest;
use App\Models\ActivityLog;
use App\Models\Exercise;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExerciseController extends Controller
{
    public function show(Exercise $exercise): JsonResponse
    {
        return response()->json(['data' => $this->data($exercise)]);
    }

    public function store(StoreExerciseRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image_file')) {
            $data['image_path'] = $request->file('image_file')->store('exercises', 'public');
        }
        unset($data['image_file']);
        $exercise = Exercise::create($data);
        ActivityLog::record('created', $exercise, 'Exercício criado.');

        return response()->json(['data' => $this->data($exercise)], 201);
    }

    public function update(UpdateExerciseRequest $request, Exercise $exercise): JsonResponse
    {
        $data = $request->validated();
        if ($request->hasFile('image_file')) {
            if ($exercise->image_path) {
                Storage::disk('public')->delete($exercise->image_path);
            }
            $data['image_path'] = $request->file('image_file')->store('exercises', 'public');
        }
        unset($data['image_file']);
        $exercise->update($data);
        ActivityLog::record('updated', $exercise, 'Exercício atualizado.');

        return response()->json(['data' => $this->data($exercise->fresh())]);
    }

    public function destroy(Request $request, Exercise $exercise): JsonResponse
    {
        abort_unless($request->user()->can('manage-exercises'), 403);
        $exercise->update(['active' => false]);
        ActivityLog::record('updated', $exercise, 'Exercício inativado.');

        return response()->json(['message' => 'Exercício inativado com sucesso.']);
    }

    /** @return array<string, mixed> */
    private function data(Exercise $exercise): array
    {
        return [...$exercise->only(['id', 'name', 'description', 'muscle_group', 'equipment', 'instructions', 'image_path', 'video_url', 'active']), 'image_url' => $exercise->image_path ? Storage::url($exercise->image_path) : null];
    }
}
