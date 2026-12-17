<?php

namespace App\Http\Controllers;

use App\Support\LocalizedRoutes;
use App\Support\MediaPhotos;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TravelGuideController extends Controller
{
    public function adminIndex(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'lang' => ['nullable', 'string', 'in:en,id'],
            'perPage' => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);
        $search = trim($filters['q'] ?? '');
        $language = $filters['lang'] ?? '';
        $perPage = (int) ($filters['perPage'] ?? 25);
        $groups = DB::table('travel_guides')->select('code');
        if ($search !== '') {
            $groups->where(function ($query) use ($search) {
                $query->where('code', 'like', '%'.$search.'%')
                    ->orWhere('title', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%');
            });
        }
        if ($language !== '') {
            $groups->where('lang', $language);
        }
        $groups->groupBy('code')->orderBy('code');
        $pagination = (clone $groups)->paginate($perPage)->withQueryString();
        $pageGroups = (clone $groups)->forPage($pagination->currentPage(), $perPage);
        $query = DB::table('travel_guides')
            ->joinSub($pageGroups, 'guide_groups', function ($join) {
                $join->on('travel_guides.code', '=', 'guide_groups.code')
                    ->orWhere(function ($query) {
                        $query->whereNull('travel_guides.code')->whereNull('guide_groups.code');
                    });
            })->select('travel_guides.*', 'guide_groups.code as group_code');
        if ($language !== '') {
            $query->where('travel_guides.lang', $language);
        }
        $guides = $query->orderBy('guide_groups.code')->orderBy('travel_guides.lang')->orderBy('travel_guides.id')
            ->get()->groupBy(fn ($guide) => json_encode($guide->group_code));

        return view('admin.pages.travel-guide', compact('guides', 'pagination', 'search', 'language', 'perPage'));
    }

    public function create()
    {
        $existingGuides = $this->existingGuides();

        return view('admin.pages.travel-guide_add', compact('existingGuides'));
    }

    public function edit(int $id)
    {
        $guide = DB::table('travel_guides')->where('id', $id)->first();
        abort_unless($guide, 404);
        $guide->tags_list = $this->decodeTags($guide->tags);
        $existingGuides = $this->existingGuides();

        return view('admin.pages.travel-guide_add', compact('guide', 'existingGuides'));
    }

    public function store(Request $request)
    {
        $id = $request->validate([
            'id' => ['nullable', 'integer', Rule::exists('travel_guides', 'id')],
        ])['id'] ?? null;
        $previous = $id ? DB::table('travel_guides')->where('id', $id)->first() : null;
        abort_if($id && !$previous, 404);
        $slug = $request->input('slug');
        if ((!is_string($slug) || trim($slug) === '') && is_string($request->input('title'))) {
            $slug = $request->input('title');
        }
        if (is_string($slug)) {
            $request->merge(['slug' => Str::slug($slug)]);
        }
        $rawTags = $request->input('tags', '');
        if (is_string($rawTags)) {
            $request->merge(['tags' => array_values(array_unique(array_filter(
                array_map('trim', explode(',', $rawTags)),
                fn ($tag) => $tag !== ''
            )))]);
        }

        $data = $request->validate([
            'code' => [$id ? 'required' : 'nullable', 'string', 'max:100', ...(!$id ? [Rule::exists('travel_guides', 'code')] : [])],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required', 'string', 'max:255',
                Rule::unique('travel_guides', 'slug')->where('lang', $request->input('lang'))->ignore($id),
            ],
            'lang' => ['required', 'string', Rule::in(LocalizedRoutes::LOCALES)],
            'content' => ['required', 'string'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['required', 'string', 'max:255', 'distinct', 'regex:/^[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)$/i'],
        ]);
        $photos = array_values($data['photos'] ?? []);
        foreach ($photos as $index => $photo) {
            if (!MediaPhotos::exists('travel-guide', $photo)) {
                throw ValidationException::withMessages(["photos.$index" => 'The selected photo is no longer available. Upload it again.']);
            }
        }

        $code = $previous->code ?? ($data['code'] ?? null);
        if ($code && (!$previous || $data['lang'] !== $previous->lang)) {
            $duplicate = DB::table('travel_guides')->where('code', $code)->where('lang', $data['lang'])
                ->when($id, fn ($query) => $query->where('id', '!=', $id))->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['code' => 'This article already has a translation in the selected language.']);
            }
        }

        if (!$code) {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $code = 'GUIDE-'.Str::upper(Str::random(16));
                if (!DB::table('travel_guides')->where('code', $code)->exists()) {
                    break;
                }
            }
            if (DB::table('travel_guides')->where('code', $code)->exists()) {
                throw ValidationException::withMessages(['code' => 'Could not generate an article code. Please try again.']);
            }
        }

        $attributes = [
            'code' => $code,
            'title' => $data['title'],
            'slug' => Str::slug($data['slug']),
            'lang' => $data['lang'],
            'content' => $data['content'],
            'tags' => json_encode(array_values($data['tags'] ?? []), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'meta_title' => $data['meta_title'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'meta_keywords' => $data['meta_keywords'] ?? '',
            'photos' => $photos ? implode(';', $photos).';' : '',
            'updated_at' => now(),
        ];
        $previousPhotos = $previous
            ? array_values(array_filter(explode(';', $previous->photos ?? ''), 'strlen'))
            : [];

        try {
            if ($previous) {
                DB::table('travel_guides')->where('id', $id)->update($attributes);
            } else {
                DB::table('travel_guides')->insert($attributes + ['created_at' => now()]);
            }
        } catch (UniqueConstraintViolationException $exception) {
            $codeConflict = DB::table('travel_guides')->where('code', $code)->where('lang', $data['lang'])
                ->when($id, fn ($query) => $query->where('id', '!=', $id))->exists();
            if ($codeConflict) {
                throw ValidationException::withMessages(['code' => 'This article already has a translation in the selected language.']);
            }
            throw ValidationException::withMessages(['slug' => 'An article already uses this slug in the selected language.']);
        }

        $this->removeUnusedPhotos(array_diff($previousPhotos, $photos));

        return redirect()->route('pages.travel-guide')->with('success', 'Article saved successfully.');
    }

    public function storePhoto(Request $request)
    {
        $file = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ])['file'];
        $name = MediaPhotos::upload('travel-guide', $file);

        return response()->json(['name' => $name]);
    }

    public function deletePhoto(Request $request)
    {
        $name = $request->validate([
            'filetodelete' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9-]+\.(?:jpg|jpeg|png|webp)$/i'],
        ])['filetodelete'];
        $referenced = DB::table('travel_guides')->get(['photos'])->contains(function ($guide) use ($name) {
            return in_array($name, array_filter(explode(';', $guide->photos ?? ''), 'strlen'), true);
        });
        abort_if($referenced, 409, 'This photo is attached to a saved article.');

        abort_unless(MediaPhotos::exists('travel-guide', $name), 404);
        MediaPhotos::delete('travel-guide', $name);

        return response()->json(['deleted' => true]);
    }

    public function destroy(int $id)
    {
        $guide = DB::table('travel_guides')->where('id', $id)->first();
        abort_unless($guide, 404);
        DB::table('travel_guides')->where('id', $id)->delete();
        $this->removeUnusedPhotos(array_filter(explode(';', $guide->photos ?? ''), 'strlen'));

        return redirect()->route('pages.travel-guide')->with('success', 'Article deleted successfully.');
    }

    public function index(Request $request)
    {
        $activeTag = $request->validate([
            'tag' => ['nullable', 'string', 'max:40'],
        ])['tag'] ?? null;
        $query = DB::table('travel_guides')->where('lang', app()->getLocale());
        if ($activeTag !== null) {
            $query->whereJsonContains('tags', $activeTag);
        }
        $guides = $query->orderByDesc('created_at')->paginate(12);
        $guides->getCollection()->transform(function ($guide) {
            $guide->reading_time_minutes = $this->readingTimeMinutes($guide->content);
            $guide->tags_list = $this->decodeTags($guide->tags);

            return $guide;
        });
        $availableTags = DB::table('travel_guides')->where('lang', app()->getLocale())->get(['tags'])
            ->flatMap(fn ($guide) => $this->decodeTags($guide->tags))->unique()->sort()->values();

        return view('pages.travel-guides', compact('guides', 'availableTags', 'activeTag'));
    }

    public function show(string $slug)
    {
        DB::table('travel_guides')->where('slug', $slug)
            ->where('lang', app()->getLocale())->increment('read_count');
        $guide = DB::table('travel_guides')->where('slug', $slug)
            ->where('lang', app()->getLocale())->first();
        abort_unless($guide, 404);
        $guide->reading_time_minutes = $this->readingTimeMinutes($guide->content);
        $guide->tags_list = $this->decodeTags($guide->tags);
        $translations = DB::table('travel_guides')->where('code', $guide->code)->get(['lang', 'slug']);

        return view('pages.travel-guide-detail', compact('guide', 'translations'));
    }

    private function readingTimeMinutes(string $content): int
    {
        $text = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $wordCount = preg_match_all('/[\p{L}\p{N}]+/u', $text);
        if ($wordCount === false) {
            throw new \RuntimeException('Unable to calculate the travel guide reading time.');
        }

        return max(1, (int) ceil($wordCount / 200));
    }

    private function decodeTags(?string $tags): array
    {
        if ($tags === null || $tags === '') {
            return [];
        }

        $decoded = json_decode($tags, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    private function existingGuides()
    {
        return DB::table('travel_guides')->orderBy('title')->get(['code', 'title', 'lang'])
            ->filter(fn ($guide) => is_string($guide->code) && $guide->code !== '')
            ->groupBy('code');
    }

    private function removeUnusedPhotos(array $photos): void
    {
        foreach ($photos as $photo) {
            $stillReferenced = DB::table('travel_guides')->get(['photos'])->contains(function ($guide) use ($photo) {
                return in_array($photo, array_filter(explode(';', $guide->photos ?? ''), 'strlen'), true);
            });
            if (!$stillReferenced && MediaPhotos::exists('travel-guide', $photo)) {
                MediaPhotos::delete('travel-guide', $photo);
            }
        }
    }
}
