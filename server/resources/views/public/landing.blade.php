@extends('layouts.public')
@php($app = $content->app_name ?: 'Noty')
@section('content')
<section class="mx-auto max-w-6xl px-6 pb-20 pt-20 sm:pt-28"><div class="max-w-3xl">
    <p class="mb-5 text-sm font-medium uppercase tracking-[0.18em] text-amber-700 dark:text-amber-300">Offline-first notes</p>
    <h1 class="text-5xl font-semibold tracking-tight sm:text-7xl">{{ $content->tagline ?: 'Private notes that work everywhere.' }}</h1>
    <p class="mt-6 max-w-2xl text-lg leading-8 text-stone-600 dark:text-stone-300">{{ $content->hero_text }}</p>
    <div class="mt-8 flex flex-wrap items-center gap-4"><a href="{{ $primary ? '/download/'.$primary->platform.'/'.$primary->version : '/download' }}" class="rounded-xl bg-stone-900 px-5 py-3 font-medium text-stone-50 transition hover:scale-[1.02] hover:bg-stone-700 active:scale-[0.98] dark:bg-stone-100 dark:text-stone-900">{{ $primary ? 'Download for '.str_replace('_',' ', $detected) : 'See all downloads' }}</a><span class="text-sm text-stone-500">{{ $primary ? 'Latest '.$primary->version : 'Linux · Android' }}</span></div>
</div></section>
<section class="mx-auto grid max-w-6xl gap-4 px-6 pb-20 md:grid-cols-3" aria-label="Features">
@foreach(($content->feature_cards ?: []) as $feature)<article class="rounded-2xl border border-stone-200 bg-white p-6 dark:border-stone-800 dark:bg-stone-900"><div class="mb-8 text-2xl text-amber-700 dark:text-amber-300">{{ $feature['icon'] ?? '•' }}</div><h2 class="text-xl font-semibold">{{ $feature['title'] ?? '' }}</h2><p class="mt-3 leading-7 text-stone-600 dark:text-stone-300">{{ $feature['text'] ?? '' }}</p></article>@endforeach
</section>
<section class="bg-stone-900 py-20 text-stone-50 dark:border-y dark:border-stone-800 dark:bg-stone-900"><div class="mx-auto grid max-w-6xl gap-10 px-6 md:grid-cols-2 md:items-center"><div><p class="text-sm uppercase tracking-[0.18em] text-amber-300">Your data, your rhythm</p><h2 class="mt-4 text-4xl font-semibold tracking-tight">Works offline. Sync only when you choose.</h2></div><p class="text-lg leading-8 text-stone-300">Noty stores your working vault locally. When you enable sync, encrypted content travels through a temporary relay. The server keeps metadata and sync history, while encrypted file contents are removed after devices acknowledge them or the retention window expires.</p></div></section>
<section class="mx-auto max-w-6xl px-6 py-20"><h2 class="text-3xl font-semibold">Questions, answered</h2><div class="mt-8 divide-y divide-stone-200 dark:divide-stone-800">@foreach(($content->faq_items ?: []) as $faq)<details class="py-5"><summary class="cursor-pointer font-medium">{{ $faq['question'] ?? '' }}</summary><p class="mt-3 max-w-3xl leading-7 text-stone-600 dark:text-stone-300">{{ $faq['answer'] ?? '' }}</p></details>@endforeach</div></section>
@endsection
