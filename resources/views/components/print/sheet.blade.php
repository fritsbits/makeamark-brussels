@props(['title', 'kicker', 'name', 'button', 'compact' => false])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="print-page">
    <main @class(['print-sheet', 'print-sheet--compact' => $compact])>
        <div class="print-sheet__toolbar">
            <flux:button variant="primary" icon="printer" x-data x-on:click="window.print()">{{ $button }}</flux:button>
        </div>
        <p class="print-sheet__kicker">{{ $kicker }}</p>
        <flux:heading level="1" class="print-sheet__title">{{ $name }}</flux:heading>

        {{ $slot }}
    </main>
    @livewireScripts
    @fluxScripts
</body>
</html>
