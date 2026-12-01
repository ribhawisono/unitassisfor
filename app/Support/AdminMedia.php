<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AdminMedia
{
    public static function save(Model $record, array $data, Request $request, array $fields, string $directory, ?callable $authorize = null): void
    {
        $uploads = [];
        try {
            foreach ($fields as $field) {
                unset($data[$field]);
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store($directory, 'public');
                    if (! $path) {
                        throw ValidationException::withMessages([$field => 'File gagal disimpan. Silakan coba lagi.']);
                    }
                    $uploads[$field] = $path;
                    $data[$field] = $record instanceof Event ? 'storage/'.$path : $path;
                }
            }

            // Lock the current row so simultaneous replacements clean up the correct predecessor.
            $previous = DB::transaction(function () use ($record, $data, $uploads, $authorize) {
                $row = $record->exists ? $record->newQuery()->lockForUpdate()->findOrFail($record->getKey()) : $record->newInstance();
                if ($authorize !== null) {
                    $authorize($row);
                }
                $previous = array_intersect_key($row->getRawOriginal(), $uploads);
                $row->fill($data);
                if (! $row->exists && $row instanceof Article) {
                    PublicSlug::unique($row->title, Article::query(), 'blog', 'artikel', $row);
                } elseif (! $row->exists && $row instanceof Event) {
                    PublicSlug::unique($row->title, Event::withTrashed(), 'events', 'event', $row);
                } elseif (! $row->save()) {
                    throw new RuntimeException('Penyimpanan dibatalkan.');
                }
                return $previous;
            }, 5);
        } catch (Throwable $error) {
            foreach ($uploads as $path) {
                ArticleMedia::remove('public', $path);
            }
            throw $error;
        }

        self::clean($previous);
    }

    public static function destroy(Model $record, array $fields, ?callable $authorize = null): void
    {
        $previous = DB::transaction(function () use ($record, $fields, $authorize) {
            $row = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            if ($authorize !== null) {
                $authorize($row);
            }
            $paths = array_intersect_key($row->getRawOriginal(), array_flip($fields));
            if (! $row->delete()) {
                throw new RuntimeException('Penghapusan dibatalkan.');
            }
            return $paths;
        }, 5);
        self::clean($previous);
    }

    private static function clean(array $paths): void
    {
        foreach (array_filter($paths) as $raw) {
            $path = preg_replace('~^/?storage/~', '', $raw);
            // Only directories managed by these upload forms belong to the public disk.
            $directory = explode('/', $path)[0];
            $used = match ($directory) {
                'articles', 'submissions' => ArticleMedia::publicPhotoInUse($path),
                'members' => Member::where('photo_primary', $path)->orWhere('photo_secondary', $path)->exists(),
                'informasi' => Information::where('image_path', $path)->exists(),
                // Legacy galleries contain both URL strings and objects. A filename match
                // conservatively retains shared media, including on soft-deleted events.
                'events' => Event::withTrashed()->whereIn('cover_image', [$path, 'storage/'.$path, '/storage/'.$path])
                    ->orWhere('gallery', 'like', '%'.basename($path).'%')->exists(),
                default => true,
            };
            if (! $used) {
                ArticleMedia::remove('public', $path);
            }
        }
    }
}
