<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV Upload Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3b82f6', // blue
                        secondary: '#f59e0b' // amber
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-100 min-h-screen flex flex-col">

    {{-- Header --}}
    <header class="bg-white shadow">
        <div class="container mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-2xl font-bold text-gray-800">CSV Dashboard</h1>
            <nav class="space-x-4">
                <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-primary font-medium">Home</a>
            </nav>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 container mx-auto px-6 py-6">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-white shadow mt-6">
        <div class="container mx-auto px-6 py-4 text-center text-gray-500">
            &copy; {{ date('Y') }} CSV Upload Dashboard
        </div>
    </footer>

    @stack('scripts')
</body>

</html>
