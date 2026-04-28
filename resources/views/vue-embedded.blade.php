<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Vue Embedded</title>

        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    </head>
    <body class="min-h-screen bg-slate-100 p-6 md:p-10">
        <main class="mx-auto max-w-3xl">
            <h1 class="mb-6 text-2xl font-bold text-slate-900">Laravel + Vue (Embedded)</h1>

            <div data-vue-embedded data-title="Vue embedded in Blade"></div>
        </main>
    </body>
</html>
