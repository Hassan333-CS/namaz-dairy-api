<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GalleryController extends Controller
{
    /**
     * GET /api/gallery
     * List all images for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $images = $request->user()
            ->galleryImages()
            ->orderBy('created_at', 'desc')
            ->get();

        $formatted = $images->map(fn($img) => $this->formatImage($img));

        return response()->json([
            'success' => true,
            'data'    => $formatted,
            'total'   => $formatted->count(),
        ], 200);
    }

    /**
     * POST /api/gallery
     * Upload a new image.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image'   => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048', // 2MB in kilobytes
            ],
            'caption' => 'nullable|string|max:255',
        ]);

        $file = $request->file('image');

        // Generate unique filename
        $extension = $file->getClientOriginalExtension();
        $filename  = Str::uuid() . '.' . strtolower($extension);

        // Store in storage/app/public/gallery/{user_id}/
        $userId  = $request->user()->id;
        $path    = $file->storeAs("public/gallery/{$userId}", $filename);

        // Build public URL
        $url = Storage::url($path);

        $image = $request->user()->galleryImages()->create([
            'filename'      => $filename,
            'original_name' => $file->getClientOriginalName(),
            'path'          => $path,
            'url'           => $url,
            'size'          => $file->getSize(),
            'mime_type'     => $file->getMimeType(),
            'caption'       => $request->caption,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Image uploaded successfully.',
            'data'    => $this->formatImage($image),
        ], 201);
    }

    /**
     * GET /api/gallery/{id}
     * Show a single image details.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $image = $request->user()->galleryImages()->find($id);

        if (! $image) {
            return response()->json([
                'success' => false,
                'message' => 'Image not found or access denied.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatImage($image),
        ], 200);
    }

    /**
     * DELETE /api/gallery/{id}
     * Delete an image (file + DB record).
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $image = $request->user()->galleryImages()->find($id);

        if (! $image) {
            return response()->json([
                'success' => false,
                'message' => 'Image not found or access denied.',
            ], 404);
        }

        // Delete file from storage
        if (Storage::exists($image->path)) {
            Storage::delete($image->path);
        }

        $image->delete();

        return response()->json([
            'success' => true,
            'message' => 'Image deleted successfully.',
        ], 200);
    }

    /**
     * Format image for JSON response.
     */
    private function formatImage(GalleryImage $image): array
    {
        return [
            'id'            => $image->id,
            'filename'      => $image->filename,
            'original_name' => $image->original_name,
            'url'           => url($image->url),
            'size'          => $image->size,
            'size_formatted'=> $image->formatted_size,
            'mime_type'     => $image->mime_type,
            'caption'       => $image->caption,
            'uploaded_at'   => $image->created_at,
        ];
    }
}
