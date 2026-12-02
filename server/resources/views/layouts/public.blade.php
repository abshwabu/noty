<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Noty — private notes, offline by default' }}</title>
    <meta name="description" content="{{ $description ?? 'A calm, local-first notes app. Work offline and sync only when you choose.' }}">
    <meta property="og:title" content="{{ $title ?? 'Noty' }}"><meta property="og:description" content="{{ $description ?? 'Private notes that work everywhere.' }}"><meta property="og:image" content="{{ url('/images/noty-og.svg') }}">
    <link rel="canonical" href="{{ url()->current() }}"><link rel="icon" href="/favicon.ico">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="bg-stone-50 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
<header class="border-b border-stone-200/80 dark:border-stone-800"><div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
    <a href="/" class="text-xl font-semibold tracking-tight">noty<span class="text-amber-700 dark:text-amber-300">.</span></a>
    <nav class="flex items-center gap-5 text-sm text-stone-600 dark:text-stone-300" aria-label="Primary"><a href="/download" class="hover:text-stone-950 dark:hover:text-white">Downloads</a><a href="/changelog" class="hidden sm:inline hover:text-stone-950 dark:hover:text-white">Changelog</a><a href="/privacy" class="hidden sm:inline hover:text-stone-950 dark:hover:text-white">Privacy</a></nav>
</div></header>
<main>@yield('content')</main>
<footer class="border-t border-stone-200/80 py-10 dark:border-stone-800"><div class="mx-auto flex max-w-6xl flex-col gap-4 px-6 text-sm text-stone-500 sm:flex-row sm:items-center sm:justify-between"><p>Noty is offline-first. Sync is always your choice.</p><div class="flex gap-4"><a href="/privacy">Privacy</a><a href="/terms">Terms</a><a href="/download">Downloads</a></div></div></footer>
@stack('scripts')
</body></html>
