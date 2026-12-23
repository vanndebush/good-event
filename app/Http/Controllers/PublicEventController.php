<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function home(): View
    {
        return view('welcome', ['events' => $this->events()->take(6)]);
    }

    public function index(Request $request): View
    {
        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        $category = $request->query('category');
        $category = is_string($category) ? $category : '';

        $events = $this->events();
        $categories = $events->pluck('category')->unique()->keyBy(fn (string $name): string => Str::slug($name));

        $filtered = $events->filter(function (array $event) use ($search, $category): bool {
            return ($category === '' || Str::slug($event['category']) === $category)
                && ($search === '' || Str::contains(
                    implode(' ', [$event['title'], $event['category'], $event['location']]),
                    $search,
                    ignoreCase: true,
                ));
        });

        return view('events.index', [
            'events' => $filtered,
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
        ]);
    }

    public function show(string $slug): View
    {
        $event = $this->events()->firstWhere('slug', $slug);
        abort_if($event === null, 404);

        return view('events.show', ['event' => $event]);
    }

    private function events(): Collection
    {
        return collect(json_decode(file_get_contents(resource_path('events.json')), true, flags: JSON_THROW_ON_ERROR))
            ->sortBy('date');
    }
}
