<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouse Areas - Forklift Tracking System</title>
    
    <!-- Vite CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.1/dist/sweetalert2.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        .icon-container {
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        /* Remove Leaflet attribution */
        .leaflet-control-attribution {
            display: none !important;
        }
        
        /* Custom scrollbar for table */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        
        /* Enhanced card shadows */
        .card-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        
        /* Gradient background for navigation */
        .nav-gradient {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            position: relative;
            overflow: visible;
        }
        
        /* Hover animation for buttons */
        .btn-hover {
            transition: all 0.3s ease;
            transform: translateY(0);
        }
        .btn-hover:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        /* Map container enhancement */
        .map-container {
            border-radius: 0.75rem;
            overflow: hidden;
            position: relative;
        }
        
        /* Table row hover effect */
        .table-row {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .table-row:hover {
            background: linear-gradient(to right, #eff6ff, #dbeafe) !important;
            transform: translateX(4px);
            box-shadow: -4px 0 0 0 #3b82f6;
        }
        
        /* Action button styles */
        .action-btn {
            padding: 0.625rem;
            border-radius: 0.5rem;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .action-btn:hover {
            transform: scale(1.15);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        /* Custom Map Controls Styling */
        .custom-map-control {
            background: rgba(255, 255, 255, 0.8);
            border: none;
            border-radius: 10px;
            box-shadow: 
                0 4px 16px rgba(0, 0, 0, 0.15),
                0 2px 8px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            transition: all 0.3s ease;
            backdrop-filter: blur(12px);
        }

        .custom-map-control:hover {
            background: rgba(255, 255, 255, 0.95);
            transform: scale(1.1);
            box-shadow: 
                0 6px 20px rgba(0, 0, 0, 0.2),
                0 3px 10px rgba(0, 0, 0, 0.15);
        }

        .custom-map-control i {
            font-size: 16px;
            color: #374151;
        }

        .custom-map-control.active {
            background: rgba(59, 130, 246, 0.9);
            color: white;
            box-shadow: 
                0 6px 20px rgba(59, 130, 246, 0.3),
                0 3px 10px rgba(59, 130, 246, 0.2);
        }

        .custom-map-control.active i {
            color: white;
        }

        /* Layer Control Styling */
        .layer-control-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
            max-width: 200px;
            display: none;
            position: absolute;
            top: 10px;
            left: 50px;
            z-index: 1000;
        }

        .layer-control-container.show {
            display: block;
        }

        .layer-option {
            display: flex;
            align-items: center;
            padding: 8px;
            margin: 4px 0;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .layer-option:hover {
            background: rgba(59, 130, 246, 0.1);
        }

        .layer-option.active {
            background: rgba(59, 130, 246, 0.15);
            font-weight: 600;
        }

        .layer-option input[type="radio"] {
            margin-right: 8px;
        }

        /* Areas Selection Dropdown Styling */
        .areas-control-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
            max-width: 250px;
            max-height: 300px;
            overflow-y: auto;
            display: none;
            position: absolute;
            top: 10px;
            right: 50px;
            z-index: 1000;
        }

        .areas-control-container.show {
            display: block;
        }

        .area-option {
            display: flex;
            align-items: center;
            padding: 10px;
            margin: 4px 0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
        }

        .area-option:hover {
            background: rgba(59, 130, 246, 0.1);
            transform: translateX(2px);
        }

        .area-option.all-areas {
            background: rgba(99, 102, 241, 0.1);
            border-left-color: #6366f1;
            font-weight: 600;
        }

        .area-option.all-areas:hover {
            background: rgba(99, 102, 241, 0.2);
        }

        .area-color-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 10px;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            flex-shrink: 0;
        }

        .area-name {
            flex: 1;
            font-size: 13px;
            color: #374151;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Custom scrollbar for areas dropdown */
        .areas-control-container::-webkit-scrollbar {
            width: 8px;
        }
        .areas-control-container::-webkit-scrollbar-track {
            background: linear-gradient(180deg, rgba(241, 245, 249, 0.8) 0%, rgba(241, 245, 249, 0.4) 100%);
            border-radius: 12px;
            margin: 4px;
        }
        .areas-control-container::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow:
                0 2px 4px rgba(59, 130, 246, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }
        .areas-control-container::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, #2563eb 0%, #1e40af 100%);
            box-shadow:
                0 4px 8px rgba(59, 130, 246, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }
        .areas-control-container::-webkit-scrollbar-thumb:active {
            background: linear-gradient(180deg, #1d4ed8 0%, #1e3a8a 100%);
            box-shadow:
                0 2px 6px rgba(59, 130, 246, 0.5),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        /* Fullscreen styles */
        .map-fullscreen {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 9999 !important;
            border-radius: 0 !important;
        }

        .map-fullscreen #map {
            height: 100vh !important;
            border-radius: 0 !important;
        }

        /* Location pulse animation */
        .location-pulse {
            background: #3B82F6;
            border-radius: 50%;
            height: 20px;
            width: 20px;
            position: relative;
        }

        .location-pulse::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #3B82F6;
            animation: pulse-location 2s infinite;
        }

        @keyframes pulse-location {
            0% {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
            100% {
                transform: translate(-50%, -50%) scale(2.5);
                opacity: 0;
            }
        }

        /* SweetAlert custom styles */
        .swal2-popup {
            font-family: inherit !important;
        }

        .swal2-confirm {
            background-color: #ef4444 !important;
            border-color: #ef4444 !important;
        }

        .swal2-cancel {
            background-color: #6b7280 !important;
            border-color: #6b7280 !important;
        }

        /* Mobile responsiveness for header */
        @media (max-width: 768px) {
            nav .container {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
            
            nav .flex.items-center .icon-container {
                padding: 0.5rem !important;
                margin-right: 0.75rem !important;
            }
            
            nav .flex.items-center .icon-container i {
                font-size: 1rem !important;
            }
            
            nav h1 {
                font-size: 1.25rem !important;
            }
            
            nav p {
                font-size: 0.75rem !important;
            }
            
            nav .flex.items-center.space-x-8 {
                display: none !important;
            }
            
            nav .hidden.lg\\:flex.icon-container {
                display: flex !important;
                padding: 0.5rem !important;
            }
            
            nav .hidden.lg\\:flex.icon-container span {
                display: none !important;
            }
            
            nav .hidden.lg\\:flex.icon-container i {
                font-size: 1rem !important;
            }
            
            /* Mobile menu button */
            .mobile-menu-btn {
                display: block !important;
                background: rgba(255, 255, 255, 0.2);
                border: none;
                border-radius: 0.5rem;
                padding: 0.5rem;
                color: white;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            
            .mobile-menu-btn:hover {
                background: rgba(255, 255, 255, 0.3);
                transform: scale(1.1);
            }
            
            /* Mobile menu dropdown */
            .mobile-menu {
                display: none;
                position: absolute;
                top: 100%;
                right: 1rem;
                background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%);
                border-radius: 0.75rem;
                padding: 1rem;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
                z-index: 9999;
                min-width: 220px;
                max-width: 280px;
                margin-top: 0.5rem;
            }
            
            .mobile-menu.show {
                display: block;
            }
            
            .mobile-menu a {
                display: block;
                padding: 0.75rem 1rem;
                margin-bottom: 0.5rem;
                border-radius: 0.5rem;
                transition: all 0.3s ease;
                text-decoration: none;
                color: white;
            }
            
            .mobile-menu a:hover {
                background: rgba(255, 255, 255, 0.1);
                transform: translateX(4px);
            }
            
            .mobile-menu a.active {
                background: rgba(59, 130, 246, 0.8);
                font-weight: 600;
            }
        }
        
        @media (min-width: 769px) {
            .mobile-menu-btn {
                display: none !important;
            }
            .mobile-menu {
                display: none !important;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Navigation Bar -->
    <nav class="nav-gradient text-white shadow-lg relative">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="icon-container p-2 lg:p-3 rounded-xl mr-3 lg:mr-4 floating">
                        <i class="fas fa-truck-loading text-lg lg:text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">FTS</h1>
                        <p class="text-blue-100 text-sm">Forklift Tracking System</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-8">
                    <a href="{{ route('forklift.tracking') }}" class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        <span class="font-medium">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="bg-gradient-to-br from-blue-400 text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:from-blue-500 hover:scale-105 shadow-md">
                        <i class="fas fa-warehouse mr-2"></i>
                        <span class="font-medium">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-chart-bar mr-2"></i>
                        <span class="font-medium">Forklift Status</span>
                    </a>
                </div>
                
                <div class="flex items-center space-x-4 relative">
                    <button class="mobile-menu-btn lg:hidden" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="hidden lg:flex icon-container px-3 py-2 rounded-xl">
                        <span class="hidden lg:inline mr-3 font-medium">Admin User</span>
                        <i class="fas fa-user-circle text-xl lg:text-2xl"></i>
                    </div>
                </div>
                
                <!-- Mobile Menu -->
                <div id="mobile-menu" class="mobile-menu">
                    <a href="{{ route('forklift.tracking') }}" class="flex items-center">
                        <i class="fas fa-map-marker-alt mr-3"></i>
                        <span>GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="flex items-center active">
                        <i class="fas fa-warehouse mr-3"></i>
                        <span>Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="flex items-center">
                        <i class="fas fa-chart-bar mr-3"></i>
                        <span>Forklift Status</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-7xl">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-2">Warehouse Areas</h1>
                <p class="text-gray-600 text-sm sm:text-base">Manage and monitor your warehouse zones and areas</p>
            </div>
            <a href="{{ route('warehouse.areas.create') }}" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-2 px-4 sm:py-3 sm:px-6 rounded-lg btn-hover flex items-center text-sm sm:text-base">
                <i class="fas fa-plus mr-2"></i> 
                <span>Create Area</span>
            </a>
        </div>
        
        @if(session('success'))
        <div class="bg-gradient-to-r from-green-50 to-emerald-50 border-l-4 border-green-500 text-green-700 p-4 mb-8 rounded-r-lg card-shadow" role="alert">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                <p class="font-medium">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        <!-- Map Section -->
        <div class="bg-white card-shadow rounded-xl overflow-hidden mb-8">
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="bg-blue-100 p-2 rounded-lg mr-3">
                            <i class="fas fa-map text-blue-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Warehouse Areas Map</h2>
                            <p class="text-gray-600 text-sm">Interactive view of all defined warehouse zones</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="map-container">
                <div id="map" style="height: 500px;"></div>
            </div>
        </div>

        <!-- Table Section -->
        <div class="bg-white card-shadow rounded-xl overflow-hidden">
            <div class="bg-gradient-to-r from-blue-50 via-indigo-50 to-blue-50 p-6 border-b border-blue-100">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="bg-gray-300 bg-opacity-10 p-3 rounded-xl mr-4">
                            <i class="fas fa-list text-black-600 text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800 mb-1">Areas Management</h2>
                            <p class="text-gray-600 text-sm">Complete list of warehouse areas with actions</p>
                        </div>
                    </div>
                    <div class="bg-blue-500 px-4 py-2 rounded-full shadow-sm">
                        <span class="text-white text-sm font-bold">{{ count($areas ?? []) }} Areas</span>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto custom-scrollbar">
                <table class="min-w-full bg-white">
                    <thead>
                        <tr class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-200">
                            <th class="py-4 px-8 text-left text-xs font-extrabold text-gray-700 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-tag mr-3 text-blue-500"></i>
                                    <span>Name</span>
                                </div>
                            </th>
                            <th class="py-4 px-8 text-left text-xs font-extrabold text-gray-700 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-shapes mr-3 text-purple-500"></i>
                                    <span>Type</span>
                                </div>
                            </th>
                            <th class="py-4 px-8 text-left text-xs font-extrabold text-gray-700 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-palette mr-3 text-pink-500"></i>
                                    <span>Color</span>
                                </div>
                            </th>
                            <th class="py-4 px-8 text-center text-xs font-extrabold text-gray-700 uppercase tracking-wider">
                                <div class="flex items-center justify-center">
                                    <i class="fas fa-cog mr-3 text-gray-500"></i>
                                    <span>Actions</span>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($areas as $area)
                        <tr class="table-row border-b border-gray-100 hover:bg-blue-50">
                            <td class="py-5 px-8">
                                <div class="flex items-center">
                                    <div class="w-3 h-10 rounded-lg mr-4 shadow-sm" style="background-color: {{ $area->color }}"></div>
                                    <span class="font-bold text-gray-900 text-base">{{ $area->name }}</span>
                                </div>
                            </td>
                            <td class="py-5 px-8">
                                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold bg-gradient-to-r from-blue-100 to-blue-200 text-blue-800 shadow-sm">
                                    @switch($area->type)
                                        @case('storage')
                                            <i class="fas fa-warehouse mr-2"></i>
                                            @break
                                        @case('loading')
                                            <i class="fas fa-truck mr-2"></i>
                                            @break
                                        @case('production')
                                            <i class="fas fa-cog mr-2"></i>
                                            @break
                                        @case('assembly')
                                            <i class="fas fa-tools mr-2"></i>
                                            @break
                                        @case('quality')
                                            <i class="fas fa-check-circle mr-2"></i>
                                            @break
                                        @case('packaging')
                                            <i class="fas fa-box mr-2"></i>
                                            @break
                                        @case('maintenance')
                                            <i class="fas fa-wrench mr-2"></i>
                                            @break
                                        @case('office')
                                            <i class="fas fa-building mr-2"></i>
                                            @break
                                        @default
                                            <i class="fas fa-cube mr-2"></i>
                                    @endswitch
                                    {{ ucfirst($area->type) }}
                                </span>
                            </td>
                            <td class="py-5 px-8">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 rounded-lg mr-3 border-2 border-gray-300 shadow-sm" style="background-color: {{ $area->color }}"></div>
                                    <span class="text-gray-700 font-mono text-sm font-semibold bg-gray-100 px-3 py-1 rounded-md">{{ $area->color }}</span>
                                </div>
                            </td>
                            <td class="py-5 px-8">
                                <div class="flex items-center justify-center space-x-3">
                                    <a href="{{ route('warehouse.areas.edit', $area) }}" 
                                       class="action-btn text-blue-600 hover:text-blue-800 hover:bg-blue-100 p-2.5 rounded-lg transition-all">
                                        <i class="fas fa-edit text-base"></i>
                                    </a>
                                    <form class="inline-block" method="POST" action="{{ route('warehouse.areas.destroy', $area) }}" 
                                          id="delete-form-{{ $area->id }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button" 
                                                onclick="confirmDelete('{{ $area->name }}', {{ $area->id }})"
                                                class="action-btn text-red-600 hover:text-red-800 hover:bg-red-100 p-2.5 rounded-lg transition-all">
                                            <i class="fas fa-trash text-base"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-16 px-8 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="bg-gradient-to-br from-blue-100 to-indigo-100 p-6 rounded-full mb-4 shadow-lg">
                                        <i class="fas fa-warehouse text-4xl text-blue-500"></i>
                                    </div>
                                    <h3 class="text-xl font-bold text-gray-900 mb-2">No warehouse areas defined yet</h3>
                                    <p class="text-gray-500 mb-4">Create your first area to get started</p>
                                    <a href="{{ route('warehouse.areas.create') }}" 
                                       class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-2 px-6 rounded-lg transition-all shadow-md hover:shadow-lg">
                                        <i class="fas fa-plus mr-2"></i>
                                        Create Area
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.1/dist/sweetalert2.all.min.js"></script>
        <script>
        // Mobile menu toggle function
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('show');
            
            // Close menu when clicking outside
            setTimeout(() => {
                document.addEventListener('click', function closeMobileMenu(e) {
                    if (!mobileMenu.contains(e.target) && !e.target.closest('.mobile-menu-btn')) {
                        mobileMenu.classList.remove('show');
                        document.removeEventListener('click', closeMobileMenu);
                    }
                });
            }, 100);
        }
        
        // Global variables
        let map;
        let isFullscreen = false;
        let userLocationMarker = null;
        let currentMapLayer = 'satellite'; // Default to satellite view
        let baseLayers = {};
        let warehousePolygonGroup = null; // Store warehouse areas for centering
        let warehouseAreasData = {}; // Store individual area polygons
        
        // SweetAlert delete confirmation function
        function confirmDelete(areaName, areaId) {
            Swal.fire({
                title: 'Delete Warehouse Area?',
                html: `Are you sure you want to delete <strong>"${areaName}"</strong>?<br><br>This action cannot be undone and will permanently remove the warehouse area from the system.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, Delete Area',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'rounded-xl shadow-2xl',
                    confirmButton: 'rounded-lg font-semibold px-6 py-2.5 ml-2',
                    cancelButton: 'rounded-lg font-semibold px-6 py-2.5 mr-2'
                },
                buttonsStyling: true,
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading state
                    Swal.fire({
                        title: 'Deleting Area...',
                        html: 'Please wait while we remove the warehouse area.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit the form
                    document.getElementById(`delete-form-${areaId}`).submit();
                }
            });
        }
        
        function initializeBaseLayers() {
            baseLayers = {
                satellite: L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: 'Google Satellite'
                }),
                streets: L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: 'Google Streets'
                }),
                hybrid: L.tileLayer('https://{s}.google.com/vt/lyrs=y,m&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: 'Google Hybrid'
                }),
                terrain: L.tileLayer('https://{s}.google.com/vt/lyrs=p&x={x}&y={y}&z={z}', {
                    maxZoom: 20,
                    subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                    attribution: 'Google Terrain'
                }),
                osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: 'OpenStreetMap'
                })
            };
        }

        function addCustomControls() {
            // Layer Control - moved to top-left, above zoom controls
            const layerControl = L.control({ position: 'topleft' });
            layerControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button class="custom-map-control" onclick="toggleLayerControl()" title="Change Map Layer">
                        <i class="fas fa-layer-group"></i>
                    </button>
                    <div id="layer-control-container" class="layer-control-container">
                        <h3 style="margin: 0 0 10px 0; font-size: 14px; font-weight: bold; color: #374151;">Map Layers</h3>
                        <div class="layer-option active" onclick="changeMapLayer('satellite')">
                            <input type="radio" name="mapLayer" value="satellite" checked>
                            <span>Satellite</span>
                        </div>
                        <div class="layer-option" onclick="changeMapLayer('streets')">
                            <input type="radio" name="mapLayer" value="streets">
                            <span>Streets</span>
                        </div>
                        <div class="layer-option" onclick="changeMapLayer('hybrid')">
                            <input type="radio" name="mapLayer" value="hybrid">
                            <span>Hybrid</span>
                        </div>
                        <div class="layer-option" onclick="changeMapLayer('terrain')">
                            <input type="radio" name="mapLayer" value="terrain">
                            <span>Terrain</span>
                        </div>
                        <div class="layer-option" onclick="changeMapLayer('osm')">
                            <input type="radio" name="mapLayer" value="osm">
                            <span>OpenStreetMap</span>
                        </div>
                    </div>
                `;
                return div;
            };
            layerControl.addTo(map);

            // Zoom Controls
            const zoomControl = L.control({ position: 'topleft' });
            zoomControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button class="custom-map-control" onclick="map.zoomIn()" title="Zoom In" style="margin-bottom: 8px;">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button class="custom-map-control" onclick="map.zoomOut()" title="Zoom Out">
                        <i class="fas fa-minus"></i>
                    </button>
                `;
                return div;
            };
            zoomControl.addTo(map);

            // Fullscreen Control - moved to top-left, below zoom controls
            const fullscreenControl = L.control({ position: 'topleft' });
            fullscreenControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button id="fullscreen-btn" class="custom-map-control" onclick="toggleFullscreen()" title="Toggle Fullscreen">
                        <i class="fas fa-expand"></i>
                    </button>
                `;
                return div;
            };
            fullscreenControl.addTo(map);

            // Location Control - stays on top-right
            const locationControl = L.control({ position: 'topright' });
            locationControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button class="custom-map-control" onclick="getCurrentLocation()" title="My Location">
                        <i class="fas fa-crosshairs"></i>
                    </button>
                `;
                return div;
            };
            locationControl.addTo(map);

            // Center on Warehouse Areas Control with Dropdown - stays on top-right
            const centerControl = L.control({ position: 'topright' });
            centerControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button class="custom-map-control" onclick="toggleAreasControl()" title="Select Area to Center">
                        <i class="fas fa-warehouse"></i>
                    </button>
                    <div id="areas-control-container" class="areas-control-container">
                        <h3 style="margin: 0 0 10px 0; font-size: 14px; font-weight: bold; color: #374151;">
                            <i class="fas fa-warehouse mr-2"></i>Select Area
                        </h3>
                        <div class="area-option all-areas" onclick="centerOnWarehouseAreas('all')">
                            <i class="fas fa-globe area-color-indicator" style="border: none; color: #6366f1;"></i>
                            <span class="area-name">All Areas</span>
                        </div>
                        <div id="areas-list">
                            <!-- Areas will be populated here -->
                        </div>
                    </div>
                `;
                return div;
            };
            centerControl.addTo(map);

            // Prevent map events on control clicks
            setTimeout(() => {
                const controls = document.querySelectorAll('.leaflet-control-custom');
                controls.forEach(control => {
                    L.DomEvent.disableClickPropagation(control);
                });
            }, 100);
        }

        function toggleLayerControl() {
            const container = document.getElementById('layer-control-container');
            container.classList.toggle('show');
            
            // Close areas control if open
            const areasContainer = document.getElementById('areas-control-container');
            if (areasContainer && areasContainer.classList.contains('show')) {
                areasContainer.classList.remove('show');
            }
            
            setTimeout(() => {
                document.addEventListener('click', function closeLayerControl(e) {
                    if (!container.contains(e.target) && !e.target.closest('.custom-map-control')) {
                        container.classList.remove('show');
                        document.removeEventListener('click', closeLayerControl);
                    }
                });
            }, 100);
        }

        function toggleAreasControl() {
            const container = document.getElementById('areas-control-container');
            container.classList.toggle('show');
            
            // Close layer control if open
            const layerContainer = document.getElementById('layer-control-container');
            if (layerContainer && layerContainer.classList.contains('show')) {
                layerContainer.classList.remove('show');
            }
            
            // Close when clicking outside
            setTimeout(() => {
                document.addEventListener('click', function closeAreasControl(e) {
                    if (!container.contains(e.target) && !e.target.closest('.custom-map-control')) {
                        container.classList.remove('show');
                        document.removeEventListener('click', closeAreasControl);
                    }
                });
            }, 100);
        }

        function changeMapLayer(layerType) {
            Object.values(baseLayers).forEach(layer => {
                if (map.hasLayer(layer)) {
                    map.removeLayer(layer);
                }
            });

            baseLayers[layerType].addTo(map);
            currentMapLayer = layerType;

            document.querySelectorAll('.layer-option').forEach(option => {
                option.classList.remove('active');
                option.querySelector('input').checked = false;
            });

            const selectedOption = document.querySelector(`input[value="${layerType}"]`).closest('.layer-option');
            selectedOption.classList.add('active');
            selectedOption.querySelector('input').checked = true;

            document.getElementById('layer-control-container').classList.remove('show');
        }

        function getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by this browser.');
                return;
            }

            const locationBtn = document.querySelector('.custom-map-control i.fa-crosshairs');
            locationBtn.className = 'fas fa-spinner fa-spin';

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    if (userLocationMarker) {
                        map.removeLayer(userLocationMarker);
                    }

                    userLocationMarker = L.marker([lat, lng], {
                        icon: L.divIcon({
                            className: 'location-marker',
                            html: `
                                <div class="location-pulse">
                                    <i class="fas fa-dot-circle" style="color: white; font-size: 10px; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);"></i>
                                </div>
                            `,
                            iconSize: [20, 20],
                            iconAnchor: [10, 10]
                        })
                    }).addTo(map);

                    map.setView([lat, lng], 18);

                    userLocationMarker.bindPopup(`
                        <div class="text-center p-2">
                            <h4 class="font-bold text-blue-600 mb-2">
                                <i class="fas fa-map-marker-alt mr-1"></i>
                                Your Location
                            </h4>
                            <p class="text-sm text-gray-600">
                                Lat: ${lat.toFixed(6)}<br>
                                Lng: ${lng.toFixed(6)}
                            </p>
                        </div>
                    `).openPopup();

                    locationBtn.className = 'fas fa-crosshairs';
                },
                function(error) {
                    let errorMessage = 'Unable to retrieve your location.';
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage = 'Location access denied by user.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage = 'Location information is unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMessage = 'Location request timed out.';
                            break;
                    }
                    alert(errorMessage);
                    locationBtn.className = 'fas fa-crosshairs';
                }
            );
        }

        function toggleFullscreen() {
            const mapContainer = document.querySelector('.bg-white.card-shadow.rounded-xl.overflow-hidden.mb-8');
            const fullscreenBtn = document.getElementById('fullscreen-btn');
            const icon = fullscreenBtn.querySelector('i');

            if (!isFullscreen) {
                mapContainer.classList.add('map-fullscreen');
                icon.className = 'fas fa-compress';
                fullscreenBtn.title = 'Exit Fullscreen';
                isFullscreen = true;
                
                document.addEventListener('keydown', handleEscapeKey);
            } else {
                exitFullscreen();
            }

            setTimeout(() => {
                map.invalidateSize();
            }, 300);
        }

        function exitFullscreen() {
            const mapContainer = document.querySelector('.bg-white.card-shadow.rounded-xl.overflow-hidden.mb-8');
            const fullscreenBtn = document.getElementById('fullscreen-btn');
            const icon = fullscreenBtn.querySelector('i');

            mapContainer.classList.remove('map-fullscreen');
            icon.className = 'fas fa-expand';
            fullscreenBtn.title = 'Toggle Fullscreen';
            isFullscreen = false;

            document.removeEventListener('keydown', handleEscapeKey);
            
            setTimeout(() => {
                map.invalidateSize();
            }, 300);
        }

        function handleEscapeKey(event) {
            if (event.key === 'Escape' && isFullscreen) {
                exitFullscreen();
            }
        }

        // Center map on warehouse areas
        function centerOnWarehouseAreas(areaName = 'all') {
            // Close the dropdown
            const areasContainer = document.getElementById('areas-control-container');
            if (areasContainer) {
                areasContainer.classList.remove('show');
            }

            if (areaName === 'all') {
                // Center on all areas
                if (warehousePolygonGroup && warehousePolygonGroup.getLayers().length > 0) {
                    map.fitBounds(warehousePolygonGroup.getBounds(), { 
                        padding: [50, 50],
                        maxZoom: 18,
                        animate: true,
                        duration: 0.5
                    });
                } else {
                    console.log('No warehouse areas to center on');
                }
            } else {
                // Center on specific area
                if (warehouseAreasData[areaName]) {
                    const polygon = warehouseAreasData[areaName];
                    map.fitBounds(polygon.getBounds(), { 
                        padding: [80, 80],
                        maxZoom: 19,
                        animate: true,
                        duration: 0.5
                    });
                    
                    // Highlight the selected area temporarily
                    const originalStyle = {
                        fillOpacity: polygon.options.fillOpacity,
                        weight: polygon.options.weight
                    };
                    
                    polygon.setStyle({
                        fillOpacity: 0.5,
                        weight: 5
                    });
                    
                    // Open popup
                    polygon.openPopup();
                    
                    // Reset style after 2 seconds
                    setTimeout(() => {
                        polygon.setStyle(originalStyle);
                    }, 2000);
                } else {
                    console.log(`Area "${areaName}" not found`);
                }
            }
        }

        // Get appropriate icon for area type
        function getAreaTypeIcon(areaType) {
            const iconMap = {
                'storage': 'fas fa-warehouse',
                'loading': 'fas fa-truck',
                'production': 'fas fa-cog',
                'assembly': 'fas fa-tools',
                'quality': 'fas fa-check-circle',
                'packaging': 'fas fa-box',
                'maintenance': 'fas fa-wrench',
                'office': 'fas fa-building'
            };
            
            return iconMap[areaType] || 'fas fa-cube';
        }

        // Fetch and display warehouse areas
        async function loadWarehouseAreas() {
            try {
                console.log('Loading warehouse areas...');
                const response = await fetch('/warehouse-areas');
                console.log('Fetch response:', response);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                console.log('Warehouse areas data:', data);
                
                if (data.type === 'FeatureCollection') {
                    warehousePolygonGroup = new L.featureGroup(); // Store in global variable
                    const areasList = document.getElementById('areas-list');
                    
                    // Clear existing list
                    if (areasList) {
                        areasList.innerHTML = '';
                    }
                    
                    console.log(`Processing ${data.features.length} warehouse areas`);
                    
                    data.features.forEach(feature => {
                        const area = feature.properties;
                        const coordinates = feature.geometry.coordinates;
                        
                        if (feature.geometry.type === 'Polygon') {
                            const leafletCoords = coordinates[0].map(coord => [coord[1], coord[0]]);
                            
                            const polygon = L.polygon(leafletCoords, {
                                color: area.color,
                                fillColor: area.color,
                                fillOpacity: 0.25,
                                weight: 3,
                                opacity: 0.8,
                                dashArray: '5, 5'
                            }).addTo(map);
                            
                            warehousePolygonGroup.addLayer(polygon);
                            
                            // Store polygon by area name for individual centering
                            warehouseAreasData[area.name] = polygon;
                            
                            // Add to dropdown list
                            if (areasList) {
                                const areaOption = document.createElement('div');
                                areaOption.className = 'area-option';
                                areaOption.onclick = () => centerOnWarehouseAreas(area.name);
                                areaOption.innerHTML = `
                                    <div class="area-color-indicator" style="background-color: ${area.color}"></div>
                                    <span class="area-name">${area.name}</span>
                                `;
                                areasList.appendChild(areaOption);
                            }
                            
                            polygon.bindPopup(`
                                <div class="p-3 min-w-48">
                                    <div class="flex items-center mb-2">
                                        <div class="w-4 h-4 rounded-full mr-2" style="background-color: ${area.color}"></div>
                                        <h3 class="font-bold text-lg text-gray-800">${area.name}</h3>
                                </div>
                                <div class="space-y-2 text-sm">
                                    <div class="flex items-center">
                                        <i class="${getAreaTypeIcon(area.type)} w-4 text-gray-500 mr-2"></i>
                                        <span class="text-gray-600">Type: <span class="font-medium">${area.type.charAt(0).toUpperCase() + area.type.slice(1)}</span></span>
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-palette w-4 text-gray-500 mr-2"></i>
                                        <span class="text-gray-600">Color: <span class="font-mono font-medium">${area.color}</span></span>
                                    </div>
                                </div>
                            </div>
                            `, {
                                maxWidth: 250,
                                className: 'custom-popup'
                            });
                            
                            polygon.on('mouseover', function(e) {
                                this.setStyle({
                                    fillOpacity: 0.4,
                                    weight: 4
                                });
                            });
                            
                            polygon.on('mouseout', function(e) {
                                this.setStyle({
                                    fillOpacity: 0.25,
                                    weight: 3
                                });
                            });
                        }
                    });
                    
                    if (data.features.length > 0) {
                        map.fitBounds(warehousePolygonGroup.getBounds(), { 
                            padding: [30, 30],
                            maxZoom: 18
                        });
                        console.log('Map fitted to warehouse areas bounds');
                    } else {
                        console.log('No warehouse areas found');
                    }
                } else {
                    console.warn('Invalid GeoJSON format received');
                }
            } catch (error) {
                console.error('Error loading warehouse areas:', error);
                const errorDiv = document.createElement('div');
                errorDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4';
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Failed to load warehouse areas. Please refresh the page.';
                document.querySelector('.container').insertBefore(errorDiv, document.querySelector('.container').firstChild.nextSibling);
            }
        }        // Initialize everything when page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM loaded, initializing map...');
            
            try {
                // Initialize map
                map = L.map('map', {
                    zoomControl: false,
                    attributionControl: false
                }).setView([-7.6275, 112.8167], 16);
                
                console.log('Map object created:', map);
                
                initializeBaseLayers();
                console.log('Base layers initialized');
                
                baseLayers.satellite.addTo(map); // Default to satellite view
                console.log('OSM layer added to map');
                
                addCustomControls();
                console.log('Custom controls added');
                
                loadWarehouseAreas();
                console.log('Warehouse areas loading initiated');
                
                // Add loading indicator
                const mapElement = document.getElementById('map');
                mapElement.style.position = 'relative';
                
                const loadingDiv = document.createElement('div');
                loadingDiv.innerHTML = `
                    <div class="absolute inset-0 bg-gray-100 flex items-center justify-center z-10">
                        <div class="text-center">
                            <i class="fas fa-spinner fa-spin text-3xl text-blue-600 mb-2"></i>
                            <p class="text-gray-600">Loading map...</p>
                        </div>
                    </div>
                `;
                mapElement.appendChild(loadingDiv);
                
                map.whenReady(() => {
                    console.log('Map is ready!');
                    setTimeout(() => {
                        loadingDiv.remove();
                        console.log('Loading indicator removed');
                    }, 1000);
                });
                
            } catch (error) {
                console.error('Error initializing map:', error);
                alert('Error initializing map: ' + error.message);
            }
        });
    </script>
</body>
</html>