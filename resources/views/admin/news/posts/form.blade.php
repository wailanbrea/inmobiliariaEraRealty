@extends('admin.layouts.app')
@section('title', $post->exists ? __('admin/news.edit') : __('admin/news.new'))
@section('content')
@php $action = $post->exists ? route('admin.news.posts.update', $post) : route('admin.news.posts.store'); @endphp
<a href="{{ route('admin.news.posts.index') }}" class="mb-md inline-flex min-h-11 items-center text-secondary">{{ __('admin/news.actions.back') }}</a>
@if(session('success'))<div role="status" class="mb-md rounded-lg bg-tertiary-fixed p-sm">{{ session('success') }}</div>@endif
@if($errors->any())<div role="alert" class="mb-md rounded-lg bg-error-container p-sm text-on-error-container">{{ $errors->first() }}</div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ $action }}" class="space-y-md">@csrf @if($post->exists) @method('PUT') @endif
    <section class="grid gap-sm rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow md:grid-cols-2 lg:grid-cols-4">
        <label class="grid gap-1"><span>{{ __('admin/news.fields.category') }}</span><select name="category_id" class="min-h-11 rounded-lg border px-xs"><option value="">-</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $post->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label class="grid gap-1"><span>{{ __('admin/news.fields.status') }}</span><select name="status" class="min-h-11 rounded-lg border px-xs">@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(old('status', $post->status?->value ?? 'draft') === $status->value)>{{ $status->value }}</option>@endforeach</select></label>
        <label class="grid gap-1"><span>{{ __('admin/news.fields.published_at') }}</span><input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="min-h-11 rounded-lg border px-xs"></label>
        <label class="flex items-center gap-xs pt-md"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))> {{ __('admin/news.fields.featured') }}</label>
        <div class="grid gap-xs md:col-span-2 lg:col-span-4" style="min-width:0">
            <label for="cover" class="text-label-md font-semibold">{{ __('admin/news.fields.image') }}</label>
            <style>
                .news-cover { position:relative; display:flex; flex-direction:column; align-items:center;
                    justify-content:center; gap:10px; text-align:center; padding:24px 14px; min-width:0;
                    background:linear-gradient(120deg,#f5f8fc,#ecf9fa); border:2px dashed #79b5c2;
                    border-radius:16px; color:#26324f; }
                .news-cover:is(:hover,:focus-within,.dragging) { border-color:#117f95; background:#e1f5f7 }
                .news-cover:focus-within { outline:3px solid #334062; outline-offset:3px }
                .news-cover input { position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer }
                .news-cover input::file-selector-button { cursor:pointer }
                .news-cover-icon { padding:12px; border-radius:50%; color:#117f95; background:#d9f3f7; font-size:32px }
                .news-cover-action { display:inline-flex; align-items:center; gap:8px; padding:11px 22px;
                    background:linear-gradient(115deg,#26324f,#117f95); color:white; border-radius:999px; font-weight:600 }
                .news-cover:has(#cover-preview:not([hidden])) .news-cover-icon { display:none }
                #cover-preview { max-width:100%; max-height:260px; object-fit:contain; border-radius:10px }
                #cover-status { max-width:100%; overflow-wrap:anywhere; font-weight:600 }
            </style>
            <div class="news-cover">
                <span aria-hidden="true" class="material-symbols-outlined news-cover-icon">add_photo_alternate</span>
                <img id="cover-preview" alt="Vista previa de la portada"
                     @if($post->featured_image) src="{{ Storage::disk('public')->url($post->featured_image) }}" @else hidden @endif>
                <p id="cover-status" role="status">{{ $post->featured_image ? 'Portada actual' : 'Arrastra tu imagen aquí o pulsa para elegirla' }}</p>
                <span class="news-cover-action" aria-hidden="true">
                    <span class="material-symbols-outlined">cloud_upload</span>
                    <span id="cover-action">{{ $post->featured_image ? 'Cambiar imagen' : 'Subir imagen' }}</span>
                </span>
                <p id="cover-help" class="text-caption">JPG, PNG o WebP · Hasta 8 MB y 25 megapíxeles<br>Se optimiza a WebP al guardar.</p>
                <input id="cover" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp"
                       aria-describedby="cover-status cover-help">
            </div>
            <button type="button" id="cover-reset" class="text-label-md text-secondary" hidden>
                {{ $post->featured_image ? 'Conservar portada actual' : 'Quitar selección' }}
            </button>
        </div>
        <script>
            (() => {
                const input = document.getElementById('cover');
                const preview = document.getElementById('cover-preview');
                const original = preview.getAttribute('src');
                const status = document.getElementById('cover-status');
                const action = document.getElementById('cover-action');
                const reset = document.getElementById('cover-reset');
                const initial = status.textContent;
                input.addEventListener('dragenter', () => input.parentElement.classList.add('dragging'));
                for (const event of ['dragleave', 'drop']) {
                    input.addEventListener(event, () => input.parentElement.classList.remove('dragging'));
                }
                reset.addEventListener('click', () => {
                    input.value = '';
                    input.dispatchEvent(new Event('change'));
                    input.focus();
                });
                let url;
                input.addEventListener('change', () => {
                    if (url) URL.revokeObjectURL(url);
                    const file = input.files[0];
                    const error = file && file.size > 8388608 ? 'La portada supera los 8 MB.' :
                        file && !['image/jpeg','image/png','image/webp'].includes(file.type) ? 'Selecciona un archivo JPG, PNG o WebP.' : '';
                    status.textContent = error || file?.name || initial;
                    action.textContent = file || original ? 'Cambiar imagen' : 'Subir imagen';
                    reset.hidden = !file;
                    input.setCustomValidity(error);
                    if (error) input.reportValidity();
                    url = file && !error ? URL.createObjectURL(file) : null;
                    preview.hidden = !(url || original);
                    if (preview.hidden) preview.removeAttribute('src');
                    else preview.src = url || original;
                });
            })();
        </script>
    </section>
    <div class="rounded-lg bg-surface-container-low p-sm">
        <label class="flex items-center gap-xs font-semibold">
            <input type="checkbox" id="auto-news" checked autocomplete="off">
            Generar la versión en inglés al guardar
        </label>
        <p>Escribe la noticia en español una sola vez. Al editar se traducirán los campos que cambies en español. Desmarca esta opción si prefieres mantener el inglés manualmente.</p>
        <p class="text-caption">La primera vez se descargará el traductor (unos 17 MB). El texto se traduce en tu dispositivo.</p>
        <noscript>Activa JavaScript para traducir automáticamente o introduce la versión inglesa manualmente.</noscript>
    </div>
    @foreach(['es' => 'Español', 'en' => 'Inglés'] as $locale => $label)
        @php $translation = $post->translations->firstWhere('locale', $locale); @endphp
        @if($locale === 'en')
            <div class="space-y-sm">
                <button type="button" id="translate-news" class="rounded-lg border border-outline-variant p-sm text-secondary">Traducir y revisar antes de guardar</button>
                <p id="translation-status" role="status" class="text-body-md"></p>
                <details id="english-news" @if($errors->any()) open @endif>
                    <summary class="cursor-pointer p-sm text-label-md">Ver o editar la versión en inglés (opcional)</summary>
        @endif
        <section class="space-y-sm rounded-xl border border-outline-variant/40 bg-surface-container-lowest p-md ambient-shadow">
            <h2 class="text-title-lg">{{ $label }}</h2>
            <div class="grid gap-sm md:grid-cols-2" style="align-items:start">
                <label class="grid gap-1"><span>{{ __('admin/news.fields.title') }} {{ strtoupper($locale) }}</span><input name="title_{{ $locale }}" value="{{ old('title_'.$locale, $translation?->title) }}" @required($locale === 'es') class="min-h-11 rounded-lg border px-xs"></label>
                <label class="grid gap-1">
                    <span>{{ __('admin/news.fields.slug') }} (opcional)</span>
                    <input name="slug_{{ $locale }}" value="{{ old('slug_'.$locale, $translation?->slug) }}" placeholder="Ejemplo: consejos-para-comprar" class="min-h-11 rounded-lg border px-xs">
                    <small class="text-caption text-on-surface-variant">{{ $translation?->slug ? 'Si lo dejas vacío, se conserva el enlace actual.' : 'Déjalo vacío y se generará automáticamente a partir del título.' }}</small>
                </label>
            </div>
            <label class="grid gap-1">
                <span>{{ __('admin/news.fields.excerpt') }} (opcional)</span>
                <small class="text-caption text-on-surface-variant">Cuenta en una o dos frases qué aprenderá el lector. Este resumen aparece debajo del título en la lista de noticias. Máximo 500 caracteres.</small>
                <textarea name="excerpt_{{ $locale }}" rows="3" maxlength="500" class="rounded-lg border px-xs py-xs">{{ old('excerpt_'.$locale, $translation?->excerpt) }}</textarea>
                <small class="text-caption text-on-surface-variant">Ejemplo: {{ $locale === 'es' ? '¿Vas a comprar tu primera vivienda? Conoce los documentos que necesitas y los gastos que debes prever antes de firmar.' : 'Buying your first home? Find out which documents you need and what costs to expect before you sign.' }}</small>
            </label>
            <label class="grid gap-1"><span>{{ __('admin/news.fields.content') }}</span><textarea name="content_{{ $locale }}" rows="14" @required($locale === 'es') class="rounded-lg border px-xs py-xs font-mono text-body-md">{{ old('content_'.$locale, $translation?->content) }}</textarea></label>
            <div class="grid gap-sm md:grid-cols-2"><label class="grid gap-1"><span>{{ __('admin/news.fields.seo_title') }}</span><input name="meta_title_{{ $locale }}" value="{{ old('meta_title_'.$locale, $translation?->meta_title) }}" class="min-h-11 rounded-lg border px-xs"></label><label class="grid gap-1"><span>{{ __('admin/news.fields.seo_description') }}</span><input name="meta_description_{{ $locale }}" value="{{ old('meta_description_'.$locale, $translation?->meta_description) }}" class="min-h-11 rounded-lg border px-xs"></label></div>
        </section>
        @if($locale === 'en')
                </details>
            </div>
        @endif
    @endforeach
    <button type="submit" class="w-full rounded-lg bg-primary-container px-md py-sm font-semibold text-on-primary">{{ __('admin/news.actions.save') }}</button>
</form>
<script src="{{ asset('news-translation.js') }}" defer></script>
@if($post->exists)<form method="POST" action="{{ route('admin.news.posts.destroy', $post) }}" class="mt-md">@csrf @method('DELETE')<button class="rounded-lg border border-error px-md py-sm text-error">{{ __('admin/news.actions.delete') }}</button></form>@endif
@endsection
