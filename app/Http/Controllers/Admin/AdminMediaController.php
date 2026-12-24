<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\MediaAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminMediaController extends Controller
{
    public function index(Request $request)
    {
        if (MediaAsset::count() === 0) {
            $this->syncLocalFiles();
        }

        $type = strtolower(trim((string) $request->input('type', 'all')));
        $search = trim((string) $request->input('search', ''));
        $sort = (string) $request->input('sort', 'newest');

        $query = MediaAsset::query();

        if (in_array($type, ['image', 'video', 'audio'], true)) {
            $query->where('mime_type', 'like', $type . '/%');
        }

        if ($search !== '') {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $term . '%';
            $query->where(fn ($q) => $q->where('file_name', 'like', $like)->orWhere('file_path', 'like', $like));
        }

        match ($sort) {
            'largest' => $query->orderByDesc('file_size'),
            'name' => $query->orderBy('file_name'),
            default => $query->latest('id'),
        };

        $assets = $query->paginate(24)->withQueryString();

        $stats = [
            'total' => MediaAsset::count(),
            'images' => MediaAsset::where('mime_type', 'like', 'image/%')->count(),
            'videos' => MediaAsset::where('mime_type', 'like', 'video/%')->count(),
            'audio' => MediaAsset::where('mime_type', 'like', 'audio/%')->count(),
            'total_bytes' => (int) MediaAsset::sum('file_size'),
        ];

        return view('admin.media', compact('assets', 'stats', 'type', 'search', 'sort'));
    }

    public function json(Request $request): JsonResponse
    {
        if (MediaAsset::count() === 0) {
            $this->syncLocalFiles();
        }

        $type = strtolower(trim((string) $request->input('type', 'all')));
        $q = trim((string) $request->input('q', ''));

        $query = MediaAsset::query()->latest('id');

        if (in_array($type, ['image', 'video', 'audio'], true)) {
            $query->where('mime_type', 'like', $type . '/%');
        }

        if ($q !== '') {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $like = '%' . $term . '%';
            $query->where(fn ($sub) => $sub->where('file_name', 'like', $like)->orWhere('file_path', 'like', $like));
        }

        $items = $query->limit(60)->get()->map(fn (MediaAsset $asset) => [
            'id' => $asset->id,
            'title' => $asset->metadata['title'] ?? $asset->file_name,
            'file_name' => $asset->file_name,
            'url' => $asset->public_url,
            'media_kind' => $asset->media_kind,
            'mime_type' => $asset->mime_type,
            'formatted_size' => $asset->formatted_size,
            'storage_disk' => $asset->storage_disk,
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $created = [];

        if ($request->hasFile('files') || $request->hasFile('file')) {
            $request->validate([
                'files' => 'nullable|array|max:30',
                'files.*' => 'file|max:512000',
                'file' => 'nullable|file|max:512000',
                'title' => 'nullable|string|max:180',
                'tags' => 'nullable|string|max:255',
            ]);

            $imageExts = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif', 'svg'];
            $videoExts = ['mp4', 'webm', 'mov', 'm4v', 'mkv'];
            $audioExts = ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'];
            $allowedExts = array_merge($imageExts, $videoExts, $audioExts);

            $uploadedFiles = $request->file('files', []);
            if ($request->hasFile('file')) {
                $uploadedFiles[] = $request->file('file');
            }

            foreach ($uploadedFiles as $uploaded) {
                if (! $uploaded || ! $uploaded->isValid()) {
                    $errMsg = $uploaded ? $uploaded->getErrorMessage() : 'Invalid file upload.';
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 422);
                    }
                    return back()->with('error', $errMsg);
                }

                $originalName = $uploaded->getClientOriginalName();
                $ext = strtolower($uploaded->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
                if (! in_array($ext, $allowedExts, true)) {
                    $msg = "Unsupported file type (.{$ext}). Allowed: " . implode(', ', $allowedExts);
                    if ($request->expectsJson()) {
                        return response()->json(['success' => false, 'message' => $msg], 422);
                    }
                    return back()->with('error', $msg);
                }

                $mimeByExt = [
                    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'jfif' => 'image/jpeg', 'png' => 'image/png',
                    'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml',
                    'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
                    'm4v' => 'video/x-m4v', 'mkv' => 'video/x-matroska',
                    'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg',
                    'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'flac' => 'audio/flac',
                ];
                $mime = '';
                if (class_exists(\finfo::class)) {
                    try {
                        $mime = (string) $uploaded->getMimeType();
                    } catch (\Throwable) {
                        $mime = '';
                    }
                }
                if ($mime === '' || $mime === 'application/octet-stream') {
                    $mime = (string) ($uploaded->getClientMimeType() ?: ($mimeByExt[$ext] ?? 'application/octet-stream'));
                }
                if (in_array($ext, $videoExts, true)) {
                    $kind = 'video';
                    if ($mime === 'application/octet-stream') {
                        $mime = $mimeByExt[$ext] ?? 'video/mp4';
                    }
                } elseif (in_array($ext, $audioExts, true)) {
                    $kind = 'audio';
                    if ($mime === 'application/octet-stream') {
                        $mime = $mimeByExt[$ext] ?? 'audio/mpeg';
                    }
                } else {
                    $kind = str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'audio/') ? 'audio' : 'image');
                }

                $folder = match ($kind) {
                    'video' => 'media/videos',
                    'audio' => 'media/audio',
                    default => 'media/images',
                };

                $baseSlug = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'media';
                $storedName = $baseSlug . '-' . Str::lower(Str::random(6)) . '.' . $ext;
                $path = $folder . '/' . $storedName;
                $stream = fopen($uploaded->getRealPath(), 'rb');
                Storage::disk('public')->put($path, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }

                $resolution = null;
                if ($kind === 'image') {
                    $dims = @getimagesize($uploaded->getRealPath());
                    if (is_array($dims) && isset($dims[0], $dims[1])) {
                        $resolution = $dims[0] . 'x' . $dims[1];
                    }
                }

                $asset = MediaAsset::create([
                    'file_name' => $originalName,
                    'storage_disk' => 'public',
                    'file_path' => $path,
                    'mime_type' => $mime,
                    'file_size' => (int) $uploaded->getSize(),
                    'resolution' => $resolution,
                    'access_type' => 'public',
                    'metadata' => [
                        'title' => trim((string) $request->input('title')) ?: pathinfo($originalName, PATHINFO_FILENAME),
                        'media_kind' => $kind,
                        'tags' => trim((string) $request->input('tags')),
                        'uploaded_by' => auth()->id(),
                    ],
                ]);

                AdminAuditLog::record('admin_media_upload', 'media_assets', $asset->id, [
                    'file_name' => $originalName,
                    'kind' => $kind,
                ]);

                $created[] = $asset;
            }
        } elseif ($request->filled('external_url')) {
            $validated = $request->validate([
                'external_url' => ['required', 'string', 'max:800', 'regex:/^(https?:\/\/|\/?(images|audio|uploads|storage)\/)/i', 'not_regex:/\.\./'],
                'title' => 'required|string|max:180',
                'media_kind' => 'required|in:image,video,audio',
                'tags' => 'nullable|string|max:255',
            ]);

            $mime = match ($validated['media_kind']) {
                'video' => 'video/mp4',
                'audio' => 'audio/mpeg',
                default => 'image/jpeg',
            };

            $asset = MediaAsset::create([
                'file_name' => $validated['title'],
                'storage_disk' => 'external',
                'file_path' => trim($validated['external_url']),
                'mime_type' => $mime,
                'file_size' => 0,
                'access_type' => 'public',
                'metadata' => [
                    'title' => trim($validated['title']),
                    'media_kind' => $validated['media_kind'],
                    'tags' => trim((string) ($validated['tags'] ?? '')),
                    'uploaded_by' => auth()->id(),
                ],
            ]);

            AdminAuditLog::record('admin_media_external_add', 'media_assets', $asset->id, [
                'title' => $asset->file_name,
                'kind' => $validated['media_kind'],
            ]);

            $created[] = $asset;
        } else {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Please select a file or enter a valid media URL.'], 422);
            }
            return back()->with('error', 'Please select at least one file to upload or provide an external URL.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => count($created) . ' media item(s) added to Media Library.',
                'data' => collect($created)->map(fn (MediaAsset $a) => [
                    'id' => $a->id,
                    'title' => $a->metadata['title'] ?? $a->file_name,
                    'file_name' => $a->file_name,
                    'url' => $a->public_url,
                    'media_kind' => $a->media_kind,
                    'formatted_size' => $a->formatted_size,
                ])->values(),
            ], 201);
        }

        return redirect()->route('admin.media')->with('success', count($created) . ' media item(s) uploaded to Media Library.');
    }

    public function syncLocal()
    {
        $added = $this->syncLocalFiles();
        return redirect()->route('admin.media')->with('success', $added > 0
            ? "Synced {$added} local media file(s) into the Media Library."
            : 'All local media files are already synced.');
    }

    public function destroy(int $id)
    {
        $asset = MediaAsset::findOrFail($id);

        if ($asset->storage_disk === 'public' && $asset->file_path) {
            Storage::disk('public')->delete($asset->file_path);
        }

        $name = $asset->file_name;
        $asset->delete();

        AdminAuditLog::record('admin_media_delete', 'media_assets', $id, ['file_name' => $name]);

        return redirect()->route('admin.media')->with('success', "Deleted \"{$name}\" from Media Library.");
    }

    private function syncLocalFiles(): int
    {
        $dirs = [
            ['dir' => public_path('images/art'), 'prefix' => 'images/art/', 'kind' => 'image'],
            ['dir' => public_path('images/brand'), 'prefix' => 'images/brand/', 'kind' => 'image'],
            ['dir' => public_path('audio'), 'prefix' => 'audio/', 'kind' => 'audio'],
        ];

        $count = 0;
        foreach ($dirs as $entry) {
            if (! is_dir($entry['dir'])) {
                continue;
            }
            foreach (scandir($entry['dir']) ?: [] as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                $fullPath = $entry['dir'] . DIRECTORY_SEPARATOR . $file;
                if (! is_file($fullPath)) {
                    continue;
                }
                $relPath = $entry['prefix'] . $file;
                if (MediaAsset::where('file_path', $relPath)->exists()) {
                    continue;
                }

                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'png' => 'image/png',
                    'webp' => 'image/webp',
                    'svg' => 'image/svg+xml',
                    'wav' => 'audio/wav',
                    'mp3' => 'audio/mpeg',
                    'mp4' => 'video/mp4',
                    default => 'image/jpeg',
                };

                $resolution = null;
                if ($entry['kind'] === 'image') {
                    $dims = @getimagesize($fullPath);
                    if (is_array($dims) && isset($dims[0], $dims[1])) {
                        $resolution = $dims[0] . 'x' . $dims[1];
                    }
                }

                MediaAsset::create([
                    'file_name' => $file,
                    'storage_disk' => 'local_public',
                    'file_path' => $relPath,
                    'mime_type' => $mime,
                    'file_size' => (int) filesize($fullPath),
                    'resolution' => $resolution,
                    'access_type' => 'public',
                    'metadata' => [
                        'title' => ucwords(str_replace(['-', '_'], ' ', pathinfo($file, PATHINFO_FILENAME))),
                        'media_kind' => $entry['kind'],
                        'tags' => 'local,builtin',
                    ],
                ]);
                $count++;
            }
        }

        return $count;
    }
}
