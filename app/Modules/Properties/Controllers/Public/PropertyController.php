<?php

namespace App\Modules\Properties\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Locations\Models\Province;
use App\Modules\Locations\Models\Sector;
use App\Modules\Properties\Models\Amenity;
use App\Modules\Properties\Models\Property;
use App\Modules\Properties\Services\PropertySearchService;
use App\Modules\PropertyTypes\Models\PropertyType;
use App\Modules\Reports\Services\ViewTracker;
use App\Support\Locale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PropertyController extends Controller
{
    public function __construct(
        private PropertySearchService $search,
        private ViewTracker $views,
    ) {}

    public function suggestions(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:160',
            'operacion' => 'nullable|string|max:40',
            'tipo' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'ciudad' => 'nullable|string|max:100',
            'sector' => 'nullable|string|max:100',
            'moneda' => 'nullable|string|max:3',
            'amenidades' => 'nullable|array|max:30',
            'amenidades.*' => 'string|max:100',
        ]);
        $filters = $this->search->filtersFromRequest($request);
        $filters = array_filter($filters, fn ($v, $k) => is_string($v) || $k === 'amenidades', ARRAY_FILTER_USE_BOTH);
        $results = $this->search->query($filters)->limit(4)->get();
        $alternative = null;
        if ($results->isEmpty() && ($alternative = $this->search->alternatives($filters))) {
            $results = $alternative['query']->limit(4)->get();
        }

        return response()->json($results->filter(fn ($property) => filled($property->slug))->map(fn ($property) => [
            'notice' => $alternative['notice'] ?? null,
            'title' => $property->title,
            'location' => $property->locationLabel(),
            'price' => $property->formattedPrice(),
            'image' => $property->mainImage?->thumbnailUrl(),
            'url' => lroute('properties.show', ['slug' => $property->slug], $property->translated()?->locale),
        ])->values())->header('X-Robots-Tag', 'noindex');
    }

    public function index(Request $request): View
    {
        $filtros = $this->search->filtersFromRequest($request);
        $properties = $this->search->search($filtros);
        $notice = null;
        if ($properties->total() === 0 && ($alternative = $this->search->alternatives($filtros))) {
            $properties = $alternative['query']->paginate(PropertySearchService::PER_PAGE)->withQueryString();
            if ($properties->total()) {
                $notice = $alternative['notice'];
            }
        }

        $data = [
            'properties' => $properties,
            'alternativeNotice' => $notice,
            'filters' => $filtros,
            'hasFilters' => $this->search->hasActiveFilters($filtros),
            'activeFilterCount' => $this->search->activeFilterCount($filtros),
            'types' => PropertyType::active()->get(),
            'provinces' => Province::active()->get(),
            'sectors' => Sector::query()
                ->active()
                ->with('city.province')
                ->get(),
            'cities' => \App\Modules\Locations\Models\City::active()
                ->with('province')
                ->get(),
            'amenities' => Amenity::active()->get()->groupBy('category'),
            'sorts' => PropertySearchService::SORTS,
        ];

        // En AJAX se devuelve solo el bloque de resultados: la pagina entera se
        // descarga y se parsea con DOMParser, y ese peso es lo que hace lento
        // aplicar y limpiar filtros.
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return view('public.properties.partials.results', $data);
        }

        return view('public.properties.index', $data);
    }

    private const RENAMED = [
        'villa-vacacional-matua' => 'villa-vacacional-matua-la-cuaba-pedro-brand',
        'apartamento-de-2-niveles-listo-para-extrenar' => 'apartamento-de-2-niveles-listo-para-estrenar',
    ];

    public function legacyPage(int $page): RedirectResponse
    {
        abort_unless($page > 0 && $page <= ceil(Property::published()->count() / PropertySearchService::PER_PAGE), 404);

        return redirect()->route('es.properties.index', $page === 1 ? [] : ['page' => $page], 301);
    }

    public function legacy(string $slug): RedirectResponse
    {
        $target = self::RENAMED[$slug] ?? $slug;
        $property = Property::published()
            ->whereHas('translations', fn ($q) => $q->where('locale', 'es')->where('slug', $target))
            ->firstOrFail();

        return redirect()->route('es.properties.show', ['slug' => $property->translatedSlug('es')], 301);
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $property = Property::query()
            ->whereHas('translations', fn ($q) => $q->where('slug', $slug)->where('locale', Locale::current()))
            ->with(['translations', 'type', 'province', 'city', 'sector', 'agent', 'amenities', 'images'])
            ->first();

        if (! $property) {
            $target = self::RENAMED[$slug] ?? $slug;
            $other = Property::published()->with('translations')
                ->whereHas('translations', fn ($q) => $q->where('slug', $target))->firstOrFail();
            $translation = $other->translated(Locale::current());

            return redirect()->route($translation->locale.'.properties.show', ['slug' => $translation->slug], 301);
        }

        // Las fichas no publicadas solo se ven con el enlace firmado de la
        // vista previa del panel. Ver PropertyController@preview del admin.
        if (! $property->isPublished() && ! $request->hasValidSignature()) {
            throw new NotFoundHttpException;
        }

        $request->attributes->set('localizedProperty', $property);
        $this->registerView($request, $property);

        return view('public.properties.show', [
            'property' => $property,
            'similar' => $this->search->similar($property),
            'isPreview' => ! $property->isPublished(),
        ]);
    }

    /**
     * Cuenta la visita, deduplicando por sesion.
     *
     * Dos contadores con propositos distintos:
     *  - 'views_count' en la propia propiedad: el total historico, que se usa
     *    para ordenar el listado por «mas vistas» sin tener que agregar nada.
     *  - 'property_views': el mismo dato repartido por dia, que es lo que
     *    permite responder «que interesa mas ESTE mes».
     *
     * Se cuenta a lo sumo una vez por sesion y propiedad: sin eso, quien
     * refresca cinco veces la ficha valdria lo mismo que cinco interesados.
     *
     * NO se guarda IP ni identificador de visitante. Ver la migracion de
     * property_views para el porque.
     */
    private function registerView(Request $request, Property $property): void
    {
        if (! $property->isPublished()) {
            return;
        }

        $clave = "viewed_property_{$property->id}";

        if ($request->session()->has($clave)) {
            return;
        }

        $request->session()->put($clave, true);

        // Una visita no es una edición del contenido ni cambia el lastmod del sitemap.
        Property::withoutTimestamps(fn () => $property->incrementQuietly('views_count'));

        // La analitica nunca puede tumbar la ficha que el visitante vino a
        // ver: si la escritura falla, se anota y se sigue.
        try {
            $this->views->record($property);
        } catch (\Throwable $e) {
            Log::warning('No se pudo registrar la visita diaria', [
                'property_id' => $property->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
