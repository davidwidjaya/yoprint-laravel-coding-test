<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV Upload Dashboard</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    @stack('head')
</head>

<body class="bg-gray-100 min-h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-white shadow-md">
        <div class="max-w-6xl mx-auto px-4 py-4 flex justify-center items-center">
            <h1 class="text-xl font-semibold text-gray-800">CSV Dashboard</h1>
        </div>
    </header>

    <!-- Content -->
    <main class="flex-1 max-w-6xl mx-auto px-4 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t mt-6">
        <div class="max-w-6xl mx-auto px-4 py-4 text-center text-gray-500 text-sm">
            CSV Dashboard
        </div>
    </footer>

    @yield('scripts')
</body>

</html>