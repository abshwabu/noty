@extends('layouts.public')
@section('content')<article class="prose prose-stone mx-auto max-w-3xl px-6 py-16 dark:prose-invert"><p class="text-sm uppercase tracking-[0.18em] text-amber-700 dark:text-amber-300">Noty</p><h1>{{ $title }}</h1><div class="whitespace-pre-line leading-8">{{ $markdown }}</div></article>@endsection
