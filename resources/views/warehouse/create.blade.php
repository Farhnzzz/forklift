<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Warehouse Area - Forklift Tracking System</title>
    
    <!-- Meta CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <!-- Vite CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS and JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Leaflet Draw Plugin -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
    
    <style>
        #map {
            height: 60vh;
            min-height: 500px;
            z-index: 1;
            border-radius: 0.75rem;
        }

        /* Remove Leaflet attribution */
        .leaflet-control-attribution {
            display: none !important;
        }

        /* Enhanced gradient backgrounds */
        .nav-gradient {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            position: relative;
            overflow: visible;
            z-index: 100;
        }

        .header-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }

        .header-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="25" cy="75" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="75" cy="25" r="1" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        /* Enhanced card styles */
        .form-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .form-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        /* Icon containers */
        .icon-container {
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        /* Enhanced input styles */
        .enhanced-input {
            transition: all 0.3s ease;
            border: 2px solid #e5e7eb;
        }

        .enhanced-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            transform: translateY(-1px);
        }

        /* Button styles */
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(59, 130, 246, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(107, 114, 128, 0.4);
        }

        /* Floating elements */
        .floating {
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
            100% {
                transform: translateY(0px);
            }
        }

        /* Map container enhancement */
        .map-container {
            border-radius: 1rem;
            overflow: hidden;
            position: relative;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            padding: 1rem;
        }

        /* Instructions card */
        .instructions-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #0ea5e9;
            border-radius: 1rem;
            padding: 1.5rem;
        }

        /* Color picker enhancement */
        .color-picker-container {
            background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(255,255,255,0.7) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 0.75rem;
            padding: 1rem;
        }

        /* Custom classes to avoid conflicts */
        .flex-container {
            display: flex !important;
        }

        .nav-items {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .form-section {
            display: block;
        }

        .input-group {
            display: flex;
            align-items: center;
        }

        .button-group {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        /* Progress steps */
        .step-indicator {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.875rem;
        }

        .step-line {
            height: 2px;
            background: linear-gradient(90deg, #10b981 0%, #6b7280 100%);
            flex: 1;
            margin: 0 1rem;
        }

        /* Enhanced select dropdown */
        .enhanced-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }

        /* Live preview indicator */
        .live-preview {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: .5;
            }
        }

        /* Warning overlay styles */
        .warning-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            display: none;
            backdrop-filter: blur(4px);
        }
        
        .warning-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            z-index: 10001;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%);
            }
        }
        
        /* Intersection highlight */
        .intersection-highlight {
            stroke: #ef4444 !important;
            stroke-width: 4 !important;
            stroke-dasharray: 10, 5 !important;
            fill: rgba(239, 68, 68, 0.3) !important;
            animation: warningPulse 1.5s ease-in-out infinite;
        }

        @keyframes warningPulse {
            0%, 100% {
                opacity: 0.7;
            }
            50% {
                opacity: 1;
            }
        }

        /* Status indicators */
        .status-indicator {
            transition: all 0.3s ease;
        }

        .status-checking {
            color: #f59e0b;
        }

        .status-clear {
            color: #10b981;
        }

        .status-warning {
            color: #ef4444;
        }

        /* Locate control styling */
        .leaflet-control-locate {
            margin-top: 10px !important;
        }

        .locate-btn:hover {
            background: #f9fafb !important;
            border-color: #4b5563 !important;
        }

        .locate-btn:active {
            transform: scale(0.95) !important;
        }

        .current-location-marker {
            animation: locationPulse 2s ease-in-out infinite;
        }

        @keyframes locationPulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.7;
            }
        }

        /* Mobile responsiveness for header */
        @media (max-width: 768px) {
            nav .container {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
            
            nav .flex-container.items-center .icon-container {
                padding: 0.5rem !important;
                margin-right: 0.75rem !important;
            }
            
            nav .flex-container.items-center .icon-container i {
                font-size: 1rem !important;
            }
            
            nav h1 {
                font-size: 1.25rem !important;
            }
            
            nav p {
                font-size: 0.75rem !important;
            }
            
            nav .nav-items {
                display: none !important;
            }
            
            nav .icon-container.px-4.py-2.rounded-xl {
                display: flex !important;
                padding: 0.5rem !important;
            }
            
            nav .icon-container.px-4.py-2.rounded-xl span {
                display: none !important;
            }
            
            nav .icon-container.px-4.py-2.rounded-xl i {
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
                position: fixed;
                top: 80px;
                right: 1rem;
                background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%);
                border-radius: 0.75rem;
                padding: 1rem;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
                z-index: 10001;
                min-width: 220px;
                max-width: 280px;
                border: 2px solid rgba(255, 255, 255, 0.1);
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
<body class="bg-gradient-to-br from-gray-50 via-blue-50 to-indigo-100 min-h-screen">
    <!-- Enhanced Navigation Bar -->
    <nav class="nav-gradient text-white shadow-2xl relative">
        <div class="absolute inset-0 bg-black opacity-10"></div>
        <div class="container mx-auto px-6 py-4 relative z-10">
            <div class="flex-container justify-between items-center">
                <div class="flex-container items-center">
                    <div class="icon-container p-3 rounded-xl mr-4 floating">
                        <i class="fas fa-truck-loading text-2xl"></i>
                    </div>
                    <div class="form-section">
                        <h1 class="text-2xl font-bold bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">FTS</h1>
                        <p class="text-blue-100 text-sm font-medium">Forklift Tracking System</p>
                    </div>
                </div>
                
                <div class="nav-items">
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
                
                <div class="flex-container items-center space-x-4">
                    <button class="mobile-menu-btn lg:hidden" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="icon-container px-4 py-2 rounded-xl">
                        <span class="mr-3 font-medium">Admin User</span>
                        <i class="fas fa-user-circle text-2xl"></i>
                    </div>
                    
                    <!-- Mobile Menu -->
                    <div id="mobile-menu" class="mobile-menu">
                        <a href="{{ route('forklift.tracking') }}" class="flex-container items-center">
                            <i class="fas fa-map-marker-alt mr-3"></i>
                            <span>GPS Tracking</span>
                        </a>
                        <a href="{{ route('warehouse.areas') }}" class="flex-container items-center active">
                            <i class="fas fa-warehouse mr-3"></i>
                            <span>Warehouse Areas</span>
                        </a>
                        <a href="{{ route('fleet.status') }}" class="flex-container items-center">
                            <i class="fas fa-chart-bar mr-3"></i>
                            <span>Forklift Status</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="p-6 max-w-7xl mx-auto">
        <!-- Enhanced Page Header -->
        <div class="mb-8 header-gradient rounded-2xl p-8 text-white relative">
            <div class="relative z-10">
                <div class="flex-container items-center justify-between">
                    <div class="form-section">
                        <div class="flex-container items-center mb-4">
                            <a href="{{ route('warehouse.areas') }}" class="bg-gradient-to-r from-gray-500 to-gray-600 text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:opacity-90 hover:scale-105 shadow-md">
                                <i class="fas fa-arrow-left mr-2"></i>
                                <span class="font-medium">Back to Areas</span>
                            </a>
                        </div>
                        <h1 class="text-4xl font-bold mb-2 bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">
                            Create New Area
                        </h1>
                        <p class="text-lg text-blue-100">
                            Define a new warehouse area with custom boundaries and properties
                        </p>
                    </div>
                    <div class="icon-container p-4 rounded-xl floating">
                        <i class="fas fa-plus-circle text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Steps -->
        <div class="mb-8 form-card rounded-2xl p-6 shadow-xl">
            <div class="flex-container items-center justify-center">
                <div class="flex-container items-center">
                    <div class="step-indicator">1</div>
                    <span class="ml-2 font-medium text-gray-700">Area Details</span>
                </div>
                <div class="step-line"></div>
                <div class="flex-container items-center">
                    <div class="step-indicator">2</div>
                    <span class="ml-2 font-medium text-gray-700">Map Drawing</span>
                </div>
                <div class="step-line"></div>
                <div class="flex-container items-center">
                    <div class="step-indicator">3</div>
                    <span class="ml-2 font-medium text-gray-700">Save Area</span>
                </div>
            </div>
        </div>

        <!-- Warning Overlay -->
        <div id="warning-overlay" class="warning-overlay">
            <div class="warning-modal">
                <div id="warning-content">
                    <!-- Warning content will be inserted here -->
                </div>
            </div>
        </div>
        
        <div class="form-card shadow-2xl rounded-2xl p-8">
            <form action="{{ route('warehouse.areas.store') }}" method="POST" id="area-form">
                @csrf
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Left Column - Form Fields -->
                    <div class="space-y-6">
                        <!-- Area Name -->
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                            <label for="name" class="form-section text-sm font-bold text-gray-700 mb-3 flex-container items-center">
                                <i class="fas fa-tag text-blue-600 mr-2"></i>
                                Area Name
                            </label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   class="enhanced-input w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg font-medium" 
                                   placeholder="Enter a unique area name..."
                                   required>
                            @error('name')
                                <p class="text-red-500 text-sm mt-2 flex-container items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        
                        <!-- Area Type -->
                        <div class="bg-gradient-to-br from-green-50 to-emerald-50 rounded-xl p-6 border border-green-200">
                            <label for="type" class="form-section text-sm font-bold text-gray-700 mb-3 flex-container items-center">
                                <i class="fas fa-layer-group text-green-600 mr-2"></i>
                                Area Type
                            </label>
                            <select id="type" name="type" 
                                   class="enhanced-input enhanced-select w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 text-lg font-medium appearance-none" 
                                   required>
                                <option value="" disabled selected>Select area type...</option>
                                <option value="storage" {{ old('type') == 'storage' ? 'selected' : '' }}>🏪 Storage Area</option>
                                <option value="loading" {{ old('type') == 'loading' ? 'selected' : '' }}>🚛 Loading Dock</option>
                                <option value="production" {{ old('type') == 'production' ? 'selected' : '' }}>🏭 Production Floor</option>
                                <option value="assembly" {{ old('type') == 'assembly' ? 'selected' : '' }}>🔧 Assembly Line</option>
                                <option value="quality" {{ old('type') == 'quality' ? 'selected' : '' }}>✅ Quality Control</option>
                                <option value="packaging" {{ old('type') == 'packaging' ? 'selected' : '' }}>📦 Packaging Area</option>
                                <option value="maintenance" {{ old('type') == 'maintenance' ? 'selected' : '' }}>🔨 Maintenance Zone</option>
                                <option value="office" {{ old('type') == 'office' ? 'selected' : '' }}>🏢 Office Space</option>
                            </select>
                            @error('type')
                                <p class="text-red-500 text-sm mt-2 flex-container items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        
                        <!-- Color Picker -->
                        <div class="color-picker-container">
                            <label for="color" class="form-section text-sm font-bold text-gray-700 mb-3 flex-container items-center">
                                <i class="fas fa-palette text-purple-600 mr-2"></i>
                                Area Color Theme
                            </label>
                            <div class="input-group space-x-4">
                                <div class="relative">
                                    <input type="color" id="color" name="color" value="{{ old('color', '#9C27B0') }}" 
                                           class="w-16 h-16 border-2 border-gray-300 rounded-xl cursor-pointer shadow-lg hover:shadow-xl transition-all duration-300">
                                    <div class="absolute -top-1 -right-1 w-6 h-6 bg-purple-500 rounded-full flex-container items-center justify-center">
                                        <i class="fas fa-droplet text-white text-xs"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <input type="text" id="color_text" value="{{ old('color', '#9C27B0') }}" 
                                           class="enhanced-input w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-mono text-lg"
                                           placeholder="#HEXCODE">
                                    <div class="mt-2 flex-container items-center text-xs text-gray-600">
                                        <div class="live-preview w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                                        <span>Live preview on map</span>
                                    </div>
                                </div>
                            </div>
                            @error('color')
                                <p class="text-red-500 text-sm mt-2 flex-container items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                        
                        <!-- Instructions -->
                        <div class="instructions-card">
                            <div class="flex-container items-center mb-4">
                                <div class="bg-blue-500 p-2 rounded-lg mr-3">
                                    <i class="fas fa-lightbulb text-white"></i>
                                </div>
                                <h3 class="text-lg font-bold text-blue-800">Drawing Instructions</h3>
                            </div>
                            <ul class="space-y-2 text-sm text-blue-700">
                                <li class="flex-container items-start">
                                    <i class="fas fa-crosshairs text-blue-500 mr-2 mt-1"></i>
                                    <span>Use the <strong>locate button</strong> (crosshairs icon) to center the map on your current location</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-pencil-alt text-blue-500 mr-2 mt-1"></i>
                                    <span>Use the <strong>polygon tool</strong> on the map to draw your area boundaries</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-mouse-pointer text-blue-500 mr-2 mt-1"></i>
                                    <span>Click on map points to create vertices, double-click to finish</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-edit text-blue-500 mr-2 mt-1"></i>
                                    <span>Use the <strong>edit tool</strong> to modify vertices after drawing</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-shield-alt text-blue-500 mr-2 mt-1"></i>
                                    <span>System will automatically check for area overlaps</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-save text-blue-500 mr-2 mt-1"></i>
                                    <span>Complete all fields and click <strong>Create Area</strong> to save</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Right Column - Map -->
                    <div class="form-section">
                        <div class="map-container">
                            <div class="flex-container items-center justify-between mb-4">
                                <label class="text-sm font-bold text-gray-700 flex-container items-center">
                                    <i class="fas fa-map-marked-alt text-blue-600 mr-2"></i>
                                    Interactive Area Designer
                                </label>
                                <div class="flex-container items-center space-x-4 text-xs text-gray-600">
                                    <div class="flex-container items-center">
                                        <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse mr-2"></div>
                                        <span>Drawing enabled</span>
                                    </div>
                                    <div class="flex-container items-center">
                                        <div class="w-3 h-3 bg-blue-500 rounded-full mr-2"></div>
                                        <span>Satellite view</span>
                                    </div>
                                    <div id="intersection-status" class="flex-container items-center" style="display: none;">
                                        <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                                        <span>Intersection detected</span>
                                    </div>
                                </div>
                            </div>
                            <div id="map" class="shadow-xl"></div>
                            <input type="hidden" id="geojson" name="geojson" value="{{ old('geojson') }}">
                            @error('geojson')
                                <p class="text-red-500 text-sm mt-3 flex-container items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $message }}
                                </p>
                            @enderror
                            <div class="mt-3 text-xs text-gray-600 flex-container items-center justify-between">
                                <span>📍 Warehouse coordinates: -7.6271, 112.8167</span>
                                <span id="area-info" class="font-medium status-indicator">Ready to draw area...</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="mt-8 button-group">
                    <a href="{{ route('warehouse.areas') }}" class="btn-secondary text-white font-bold py-3 px-8 rounded-xl shadow-lg flex-container items-center">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </a>
                    <button type="submit" id="submit-btn" class="btn-primary text-white font-bold py-3 px-8 rounded-xl shadow-lg flex-container items-center">
                        <i class="fas fa-plus mr-2"></i>
                        Create Area
                    </button>
                </div>
            </form>
        </div>
    </div>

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
        
        let map;
        let drawnItems;
        let drawControl;
        let existingAreasLayer = new L.LayerGroup();
        let hasIntersection = false;
        let isChecking = false;
        
        document.addEventListener('DOMContentLoaded', function() {
            initializeMap();
            loadExistingAreas();
            setupEventListeners();
        });
        
        function initializeMap() {
            // Initialize map centered on the warehouse location
            map = L.map('map', {
                attributionControl: false
            }).setView([-7.6271, 112.8167], 19);
            
            // Add satellite imagery base layer
            L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
            }).addTo(map);
            
            // Add existing areas layer
            map.addLayer(existingAreasLayer);
            
            // Initialize FeatureGroup to store editable layers
            drawnItems = new L.FeatureGroup();
            map.addLayer(drawnItems);
            
            // Initialize draw control
            drawControl = new L.Control.Draw({
                edit: {
                    featureGroup: drawnItems,
                    poly: {
                        allowIntersection: false
                    }
                },
                draw: {
                    polygon: {
                        allowIntersection: false,
                        showArea: true,
                        shapeOptions: {
                            color: '#3b82f6',
                            weight: 3,
                            opacity: 0.8,
                            fillOpacity: 0.4
                        }
                    },
                    polyline: false,
                    circle: false,
                    rectangle: false,
                    marker: false,
                    circlemarker: false
                }
            });
            map.addControl(drawControl);
            
            // Add locate control
            addLocateControl();
            
            // Map event handlers
            map.on(L.Draw.Event.CREATED, handleDrawCreated);
            map.on(L.Draw.Event.EDITED, handleDrawEdited);
            map.on(L.Draw.Event.DELETED, handleDrawDeleted);
        }
        
        function addLocateControl() {
            // Create custom locate control
            const LocateControl = L.Control.extend({
                options: {
                    position: 'topleft'
                },
                
                onAdd: function(map) {
                    const container = L.DomUtil.create('div', 'leaflet-control-locate');
                    
                    container.innerHTML = `
                        <button type="button" class="locate-btn" title="Get Current Location" style="
                            background: white;
                            border-radius: 2px;
                            width: 32px;
                            height: 32px;
                            cursor: pointer;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                            transition: all 0.2s ease;
                        ">
                            <i class="fas fa-crosshairs" style="color: #6b7280; font-size: 14px;"></i>
                        </button>
                    `;
                    
                    // Prevent map interactions when clicking the button
                    L.DomEvent.disableClickPropagation(container);
                    L.DomEvent.disableScrollPropagation(container);
                    
                    // Add click handler
                    const button = container.querySelector('.locate-btn');
                    button.addEventListener('click', () => {
                        getCurrentLocation();
                    });
                    
                    // Add hover effects
                    button.addEventListener('mouseenter', () => {
                        button.style.background = '#f9fafb';
                        button.style.borderColor = '#4b5563';
                        button.style.transform = 'scale(1.05)';
                    });
                    
                    button.addEventListener('mouseleave', () => {
                        button.style.background = 'white';
                        button.style.borderColor = '#6b7280';
                        button.style.transform = 'scale(1)';
                    });
                    
                    return container;
                }
            });
            
            // Add the control to the map
            map.addControl(new LocateControl());
        }
        
        function getCurrentLocation() {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by this browser.');
                return;
            }
            
            // Show loading state
            updateStatus('checking', 'Getting current location...');
            
            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    // Pan to current location
                    map.setView([lat, lng], 18);
                    
                    // Add a marker at current location
                    const currentLocationMarker = L.marker([lat, lng], {
                        icon: L.divIcon({
                            html: '<div style="background: #ef4444; border: 2px solid white; border-radius: 50%; width: 20px; height: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);"><div style="background: white; border-radius: 50%; width: 8px; height: 8px; margin: 2px;"></div></div>',
                            className: 'current-location-marker',
                            iconSize: [20, 20],
                            iconAnchor: [10, 10]
                        })
                    }).addTo(map);
                    
                    // Add popup to marker
                    currentLocationMarker.bindPopup(`
                        <div style="text-align: center;">
                            <strong>Your Current Location</strong><br>
                            <small>Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}</small>
                        </div>
                    `).openPopup();
                    
                    // Remove marker after 30 seconds
                    setTimeout(() => {
                        map.removeLayer(currentLocationMarker);
                    }, 30000);
                    
                    updateStatus('clear', `Location found: ${lat.toFixed(4)}, ${lng.toFixed(4)}`);
                },
                (error) => {
                    let errorMessage = 'Unable to get current location.';
                    
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage = 'Location access denied. Please enable location permissions.';
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage = 'Location information is unavailable.';
                            break;
                        case error.TIMEOUT:
                            errorMessage = 'Location request timed out.';
                            break;
                    }
                    
                    alert(errorMessage);
                    updateStatus('warning', 'Location access failed');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 300000 // 5 minutes
                }
            );
        }
        
        function setupEventListeners() {
            // Color sync handlers
            document.getElementById('color').addEventListener('input', updateLayerColor);
            document.getElementById('color_text').addEventListener('input', updateLayerColorFromText);
            
            // Form submission handler
            document.getElementById('area-form').addEventListener('submit', handleFormSubmit);
        }
        
        async function loadExistingAreas() {
            try {
                const response = await fetch('{{ route("warehouse.areas.geojson") }}');
                const data = await response.json();
                
                if (data.type === 'FeatureCollection') {
                    data.features.forEach(feature => {
                        const area = feature.properties;
                        const layer = L.geoJSON(feature.geometry, {
                            style: {
                                color: area.color || '#666',
                                fillColor: area.color || '#666',
                                fillOpacity: 0.15,
                                weight: 2,
                                opacity: 0.6,
                                dashArray: '3, 3'
                            }
                        });
                        
                        layer.bindTooltip(`${area.name} (${area.type})`, {
                            permanent: false,
                            direction: 'center',
                            className: 'custom-tooltip'
                        });
                        
                        // Store area data for intersection checking
                        layer.areaData = area;
                        
                        existingAreasLayer.addLayer(layer);
                    });
                }
            } catch (error) {
                console.error('Error loading existing areas:', error);
            }
        }
        
        async function handleDrawCreated(event) {
            drawnItems.clearLayers();
            
            const layer = event.layer;
            const geojson = layer.toGeoJSON();
            
            // Apply current color
            layer.setStyle({
                fillColor: document.getElementById('color').value,
                color: '#333',
                weight: 3,
                opacity: 0.8,
                fillOpacity: 0.4
            });
            
            // Set status to checking
            updateStatus('checking', 'Checking for intersections...');
            
            try {
                const result = await checkAreaIntersection(geojson.geometry);
                
                if (result.intersects) {
                    hasIntersection = true;
                    updateStatus('warning', 'Intersection detected!');
                    showIntersectionWarning(result, layer);
                } else {
                    hasIntersection = false;
                    updateStatus('clear', 'Area is clear');
                    drawnItems.addLayer(layer);
                    updateGeojsonInput(layer);
                    updateAreaInfo(layer);
                }
            } catch (error) {
                console.error('Error checking intersection:', error);
                updateStatus('clear', 'Added (validation failed)');
                drawnItems.addLayer(layer);
                updateGeojsonInput(layer);
                updateAreaInfo(layer);
            }
        }
        
        async function handleDrawEdited(event) {
            const layers = event.layers;
            
            updateStatus('checking', 'Checking edited area...');
            
            layers.eachLayer(async function(layer) {
                const geojson = layer.toGeoJSON();
                
                try {
                    const result = await checkAreaIntersection(geojson.geometry);
                    
                    if (result.intersects) {
                        hasIntersection = true;
                        updateStatus('warning', 'Intersection detected!');
                        showIntersectionWarning(result, layer);
                    } else {
                        hasIntersection = false;
                        updateStatus('clear', 'Area is clear');
                        updateGeojsonInput(layer);
                        updateAreaInfo(layer);
                    }
                } catch (error) {
                    console.error('Error checking intersection:', error);
                    updateStatus('clear', 'Updated (validation failed)');
                    updateGeojsonInput(layer);
                    updateAreaInfo(layer);
                }
            });
        }
        
        function handleDrawDeleted(event) {
            document.getElementById('geojson').value = '';
            hasIntersection = false;
            updateStatus('clear', 'Ready to draw area...');
            hideIntersectionWarning();
        }
        
        async function checkAreaIntersection(geojson) {
            const response = await fetch('{{ route("warehouse.areas.check-intersection") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    geojson: JSON.stringify(geojson)
                })
            });
            
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            
            return response.json();
        }
        
        function showIntersectionWarning(result, layer) {
            document.getElementById('intersection-status').style.display = 'flex';
            
            // Highlight intersecting areas
            existingAreasLayer.eachLayer(function(existingLayer) {
                const existingArea = result.intersecting_areas.find(area => 
                    area.id == existingLayer.areaData?.id
                );
                
                if (existingArea) {
                    existingLayer.setStyle({
                        className: 'intersection-highlight',
                        color: '#ef4444',
                        fillColor: '#ef4444',
                        weight: 4,
                        dashArray: '10, 5',
                        fillOpacity: 0.3
                    });
                }
            });
            
            const warningContent = `
                <div class="text-center mb-4">
                    <div class="bg-red-100 p-4 rounded-full inline-flex items-center justify-center mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-red-800 mb-2">Area Intersection Detected</h3>
                    <p class="text-gray-600">This area overlaps with existing warehouse areas:</p>
                </div>
                
                <div class="bg-red-50 rounded-lg p-4 mb-4 max-h-48 overflow-y-auto">
                    <ul class="space-y-2">
                        ${result.overlap_details.map(overlap => `
                            <li class="flex items-center justify-between text-sm p-2 bg-white rounded border-l-4 border-red-400">
                                <div>
                                    <span class="font-medium text-red-800">${overlap.name}</span>
                                    <div class="text-xs text-gray-600">Area: ${parseFloat(overlap.existing_area || 0).toFixed(2)} m²</div>
                                </div>
                                <span class="bg-red-200 px-2 py-1 rounded text-red-800 font-bold">
                                    ${parseFloat(overlap.overlap_percentage || 0).toFixed(2)}%
                                </span>
                            </li>
                        `).join('')}
                    </ul>
                </div>
                
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-4">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-yellow-600 mr-2"></i>
                        <span class="text-sm text-yellow-800">
                            <strong>Warning:</strong> Overlapping areas may cause conflicts in forklift tracking.
                        </span>
                    </div>
                </div>
                
                <div class="flex space-x-3">
                    <button onclick="cancelIntersection()" class="flex-1 bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600 transition-colors font-medium">
                        <i class="fas fa-times mr-2"></i>Cancel & Redraw
                    </button>
                </div>
            `;
            
            document.getElementById('warning-content').innerHTML = warningContent;
            document.getElementById('warning-overlay').style.display = 'block';
            
            // Store layer temporarily
            window.tempLayer = layer;
        }
        
        function hideIntersectionWarning() {
            document.getElementById('intersection-status').style.display = 'none';
            document.getElementById('warning-overlay').style.display = 'none';
            
            // Remove highlight from existing areas
            existingAreasLayer.eachLayer(function(layer) {
                const area = layer.areaData;
                layer.setStyle({
                    color: area.color || '#666',
                    fillColor: area.color || '#666',
                    fillOpacity: 0.15,
                    weight: 2,
                    opacity: 0.6,
                    dashArray: '3, 3'
                });
            });
        }
        
        function cancelIntersection() {
            hideIntersectionWarning();
            hasIntersection = false;
            updateStatus('clear', 'Ready to draw area...');
            
            if (window.tempLayer) {
                window.tempLayer = null;
            }
        }
        
        function proceedWithIntersection() {
            hideIntersectionWarning();
            hasIntersection = false; // Allow submission
            
            if (window.tempLayer) {
                drawnItems.addLayer(window.tempLayer);
                updateGeojsonInput(window.tempLayer);
                updateAreaInfo(window.tempLayer);
                updateStatus('warning', 'Area has intersections');
                window.tempLayer = null;
            }
        }
        
        function updateLayerColor() {
            document.getElementById('color_text').value = document.getElementById('color').value;
            drawnItems.eachLayer(function(layer) {
                layer.setStyle({
                    fillColor: document.getElementById('color').value
                });
            });
        }
        
        function updateLayerColorFromText() {
            const colorValue = document.getElementById('color_text').value;
            if (isValidHexColor(colorValue)) {
                document.getElementById('color').value = colorValue;
                drawnItems.eachLayer(function(layer) {
                    layer.setStyle({
                        fillColor: colorValue
                    });
                });
            }
        }
        
        function updateGeojsonInput(layer) {
            const geojson = JSON.stringify(layer.toGeoJSON().geometry);
            document.getElementById('geojson').value = geojson;
        }
        
        function updateAreaInfo(layer) {
            try {
                const latlngs = layer.getLatLngs ? layer.getLatLngs()[0] : [];
                let area = 0;
                
                if (latlngs.length > 0) {
                    // Simple area calculation
                    area = Math.abs(latlngs.reduce((acc, point, i) => {
                        const nextPoint = latlngs[(i + 1) % latlngs.length];
                        return acc + (point.lng * nextPoint.lat - nextPoint.lng * point.lat);
                    }, 0)) * 6378137 * 6378137 * Math.PI / 180 / 2;
                }
                
                const areaText = area > 1000000 ? 
                    (area / 1000000).toFixed(2) + ' km²' : 
                    area.toFixed(0) + ' m²';
                
                updateStatus('clear', `Area drawn: ${areaText}`);
            } catch (error) {
                updateStatus('clear', 'Area drawn successfully');
            }
        }
        
        function updateStatus(type, message) {
            const statusElement = document.getElementById('area-info');
            statusElement.className = `font-medium status-indicator status-${type}`;
            
            const icon = type === 'checking' ? 'fa-spinner fa-spin' : 
                        type === 'warning' ? 'fa-exclamation-triangle' : 
                        'fa-check-circle';
            
            statusElement.innerHTML = `<i class="fas ${icon} mr-1"></i>${message}`;
        }
        
        function isValidHexColor(color) {
            return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(color);
        }
        
        function handleFormSubmit(event) {
            if (hasIntersection) {
                event.preventDefault();
                alert('Please resolve area intersections before submitting.');
                return false;
            }
            
            const geojsonValue = document.getElementById('geojson').value;
            if (!geojsonValue) {
                event.preventDefault();
                alert('Please draw an area on the map before submitting.');
                return false;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submit-btn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Area...';
            submitBtn.disabled = true;
            
            return true;
        }
        
        // Load existing GeoJSON data if available (for validation errors)
        const existingGeojson = document.getElementById('geojson').value;
        if (existingGeojson) {
            setTimeout(() => {
                try {
                    const geoJsonData = JSON.parse(existingGeojson);
                    const geoJsonLayer = L.geoJSON(geoJsonData, {
                        style: {
                            fillColor: document.getElementById('color').value,
                            color: '#333',
                            weight: 3,
                            opacity: 0.8,
                            fillOpacity: 0.4
                        },
                        onEachFeature: function(feature, layer) {
                            drawnItems.addLayer(layer);
                            updateAreaInfo(layer);
                        }
                    });
                    
                    // Fit map to bounds
                    if (geoJsonLayer.getBounds && geoJsonLayer.getBounds().isValid()) {
                        map.fitBounds(geoJsonLayer.getBounds(), {
                            padding: [20, 20]
                        });
                    }
                } catch (error) {
                    console.error("Error parsing GeoJSON:", error);
                }
            }, 500);
        }
    </script>
</body>
</html>