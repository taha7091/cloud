<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brand Selection - ERP POS System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <!-- Brand Selection Modal -->
    <div id="brand-selection-modal" class="fixed inset-0 z-50 flex items-center justify-center">
        <!-- Backdrop with blur -->
        <div class="absolute inset-0 bg-black bg-opacity-50 backdrop-blur-sm"></div>

        <!-- Modal Content -->
        <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full mx-4">
            <div class="p-6">
                <div class="text-center mb-6">
                    <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-blue-100 mb-4">
                        <i class="fas fa-building text-blue-600 text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        Select Your Brand
                    </h2>
                    <p class="text-gray-600">
                        Choose the brand you want to work with
                    </p>
                </div>

                <form action="{{ route('brand.select') }}" method="POST">
                    @csrf

                    @if ($errors->any())
                        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="space-y-3 mb-6">
                        @foreach($brands as $brand)
                            <div class="brand-option">
                                <input
                                    type="radio"
                                    id="brand_{{ $brand->id }}"
                                    name="brand_id"
                                    value="{{ $brand->id }}"
                                    class="hidden peer"
                                    required
                                >
                                <label
                                    for="brand_{{ $brand->id }}"
                                    class="block w-full p-4 border border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 hover:bg-blue-50 peer-checked:border-blue-500 peer-checked:bg-blue-50 transition-colors"
                                >
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <h3 class="text-lg font-medium text-gray-900">{{ $brand->name }}</h3>
                                            <p class="text-sm text-gray-500">{{ $brand->company->name }}</p>
                                            <p class="text-xs text-gray-400 mt-1">
                                                {{ $brand->branches->count() }} branches
                                            </p>
                                        </div>
                                        <div class="text-blue-600">
                                            <i class="fas fa-chevron-right"></i>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <button
                        type="submit"
                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors font-medium"
                    >
                        Continue
                    </button>
                </form>
            </div>
        </div>
    </div>

    <style>
    .brand-option input[type="radio"]:checked + label {
        border-color: #3b82f6;
        background-color: #eff6ff;
    }

    /* Ensure modal is always on top */
    #brand-selection-modal {
        z-index: 9999;
    }
    </style>
</body>
</html>
