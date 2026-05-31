<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\NamazDiary;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NamazDiaryController extends Controller
{
    /**
     * GET /api/diary
     * List all diary entries for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->namazDiaries();

        // Optional filters
        if ($request->has('month') && $request->has('year')) {
            $query->whereMonth('diary_date', $request->month)
                  ->whereYear('diary_date', $request->year);
        }

        $diaries = $query->orderBy('diary_date', 'desc')->get();

        $formatted = $diaries->map(function ($diary) {
            return $this->formatDiary($diary);
        });

        return response()->json([
            'success' => true,
            'data'    => $formatted,
            'total'   => $formatted->count(),
        ], 200);
    }

    /**
     * POST /api/diary
     * Create a new diary entry.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'diary_date' => 'required|date|date_format:Y-m-d',
            'fajr'       => 'boolean',
            'dhuhr'      => 'boolean',
            'asr'        => 'boolean',
            'maghrib'    => 'boolean',
            'isha'       => 'boolean',
            'notes'      => 'nullable|string|max:500',
        ]);

        // Enforce: one diary entry per date per user
        $exists = $request->user()->namazDiaries()
            ->where('diary_date', $validated['diary_date'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'A diary entry already exists for this date. Please update the existing entry.',
            ], 409);
        }

        $diary = $request->user()->namazDiaries()->create([
            'diary_date' => $validated['diary_date'],
            'fajr'       => $validated['fajr'] ?? false,
            'dhuhr'      => $validated['dhuhr'] ?? false,
            'asr'        => $validated['asr'] ?? false,
            'maghrib'    => $validated['maghrib'] ?? false,
            'isha'       => $validated['isha'] ?? false,
            'notes'      => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Diary entry created successfully.',
            'data'    => $this->formatDiary($diary),
        ], 201);
    }

    /**
     * GET /api/diary/{id}
     * Show a single diary entry.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $diary = $request->user()->namazDiaries()->find($id);

        if (! $diary) {
            return response()->json([
                'success' => false,
                'message' => 'Diary entry not found or access denied.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatDiary($diary),
        ], 200);
    }

    /**
     * PUT /api/diary/{id}
     * Update a diary entry.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $diary = $request->user()->namazDiaries()->find($id);

        if (! $diary) {
            return response()->json([
                'success' => false,
                'message' => 'Diary entry not found or access denied.',
            ], 404);
        }

        $validated = $request->validate([
            'fajr'    => 'boolean',
            'dhuhr'   => 'boolean',
            'asr'     => 'boolean',
            'maghrib' => 'boolean',
            'isha'    => 'boolean',
            'notes'   => 'nullable|string|max:500',
        ]);

        $diary->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Diary entry updated successfully.',
            'data'    => $this->formatDiary($diary->fresh()),
        ], 200);
    }

    /**
     * DELETE /api/diary/{id}
     * Delete a diary entry.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $diary = $request->user()->namazDiaries()->find($id);

        if (! $diary) {
            return response()->json([
                'success' => false,
                'message' => 'Diary entry not found or access denied.',
            ], 404);
        }

        $diary->delete();

        return response()->json([
            'success' => true,
            'message' => 'Diary entry deleted successfully.',
        ], 200);
    }

    /**
     * GET /api/diary/date/{date}
     * Get diary entry by specific date (Y-m-d).
     */
    public function getByDate(Request $request, string $date): JsonResponse
    {
        $diary = $request->user()->namazDiaries()
            ->whereDate('diary_date', $date)
            ->first();

        if (! $diary) {
            return response()->json([
                'success' => false,
                'message' => 'No diary entry found for this date.',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatDiary($diary),
        ], 200);
    }

    /**
     * Format diary entry for JSON response.
     */
    private function formatDiary(NamazDiary $diary): array
    {
        $prayers = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];
        $offered = collect($prayers)->filter(fn($p) => $diary->$p)->count();

        return [
            'id'              => $diary->id,
            'diary_date'      => $diary->diary_date->format('Y-m-d'),
            'prayers'         => [
                'fajr'    => $diary->fajr,
                'dhuhr'   => $diary->dhuhr,
                'asr'     => $diary->asr,
                'maghrib' => $diary->maghrib,
                'isha'    => $diary->isha,
            ],
            'prayers_offered' => $offered,
            'prayers_total'   => 5,
            'percentage'      => round(($offered / 5) * 100),
            'notes'           => $diary->notes,
            'created_at'      => $diary->created_at,
            'updated_at'      => $diary->updated_at,
        ];
    }
}
