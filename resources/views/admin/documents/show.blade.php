{{-- An invoice or receipt in the product's own layout (DocumentRenderer), ready to print. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ config('app.name', 'Anysio') }}</title>
        @vite(['resources/css/app.css'])
        <style>@media print { @page { margin: 12mm; } }</style>
    </head>
    <body class="bg-gray-100 font-sans antialiased print:bg-white">
        <div class="sticky top-0 z-10 border-b border-gray-200 bg-white print:hidden">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
                <p class="text-sm font-semibold text-gray-900">{{ $title }}</p>
                <div class="flex gap-2">
                    <x-form.secondary-button type="button" onclick="window.close()">Close</x-form.secondary-button>
                    <x-form.primary-button type="button" onclick="window.print()">Print</x-form.primary-button>
                </div>
            </div>
        </div>
        <main class="mx-auto my-6 max-w-4xl bg-white p-6 shadow-sm print:m-0 print:max-w-none print:p-0 print:shadow-none">
            {{-- Layout written by the product's platform admin; values inside it are escaped by DocumentRenderer. --}}
            {!! $html !!}
        </main>
    </body>
</html>
