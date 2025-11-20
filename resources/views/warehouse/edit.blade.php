<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Warehouse Area - Forklift Tracking System</title>
    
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

        /* Fix conflicting classes */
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
                            <a href="{{ route('warehouse.areas') }}"
                            class="bg-gradient-to-r from-gray-500 to-gray-600 text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:opacity-90 hover:scale-105 shadow-md">
                                <i class="fas fa-arrow-left mr-2"></i>
                                <span class="font-medium">Back to Areas</span>
                            </a>
                        </div>
                        <h1 class="text-4xl font-bold mb-2 bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">
                            Edit Warehouse Area
                        </h1>
                        <p class="text-lg text-blue-100">
                            Modify existing warehouse area boundaries and properties
                        </p>
                    </div>
                    <div class="icon-container p-4 rounded-xl floating">
                        <i class="fas fa-edit text-3xl"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="form-card shadow-2xl rounded-2xl p-8">
            <form action="{{ route('warehouse.areas.update', $area) }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Left Column - Form Fields -->
                    <div class="space-y-6">
                        <!-- Area Name -->
                        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-200">
                            <label for="name" class="form-section text-sm font-bold text-gray-700 mb-3 flex-container items-center">
                                <i class="fas fa-tag text-blue-600 mr-2"></i>
                                Area Name
                            </label>
                            <input type="text" id="name" name="name" value="{{ old('name', $area->name) }}"
                                   class="enhanced-input w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-lg font-medium" 
                                   placeholder="Enter area name..."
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
                                   class="enhanced-input w-full px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 text-lg font-medium" 
                                   required>
                                <option value="storage" {{ old('type', $area->type) == 'storage' ? 'selected' : '' }}>🏪 Storage</option>
                                <option value="loading" {{ old('type', $area->type) == 'loading' ? 'selected' : '' }}>🚛 Loading Dock</option>
                                <option value="production" {{ old('type', $area->type) == 'production' ? 'selected' : '' }}>🏭 Production</option>
                                <option value="assembly" {{ old('type', $area->type) == 'assembly' ? 'selected' : '' }}>🔧 Assembly</option>
                                <option value="quality" {{ old('type', $area->type) == 'quality' ? 'selected' : '' }}>✅ Quality Control</option>
                                <option value="packaging" {{ old('type', $area->type) == 'packaging' ? 'selected' : '' }}>📦 Packaging</option>
                                <option value="maintenance" {{ old('type', $area->type) == 'maintenance' ? 'selected' : '' }}>🔨 Maintenance</option>
                                <option value="office" {{ old('type', $area->type) == 'office' ? 'selected' : '' }}>🏢 Office</option>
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
                                Area Color
                            </label>
                            <div class="input-group space-x-4">
                                <div class="relative">
                                    <input type="color" id="color" name="color" value="{{ old('color', $area->color) }}" 
                                           class="w-16 h-16 border-2 border-gray-300 rounded-xl cursor-pointer shadow-lg hover:shadow-xl transition-all duration-300">
                                    <div class="absolute -top-1 -right-1 w-6 h-6 bg-purple-500 rounded-full flex-container items-center justify-center">
                                        <i class="fas fa-droplet text-white text-xs"></i>
                                    </div>
                                </div>
                                <input type="text" id="color_text" value="{{ old('color', $area->color) }}" 
                                       class="enhanced-input flex-1 px-4 py-3 border rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 font-mono text-lg"
                                       placeholder="#HEXCODE"
                                       onchange="document.getElementById('color').value = this.value">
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
                                    <i class="fas fa-info text-white"></i>
                                </div>
                                <h3 class="text-lg font-bold text-blue-800">Editing Instructions</h3>
                            </div>
                            <ul class="space-y-2 text-sm text-blue-700">
                                <li class="flex-container items-start">
                                    <i class="fas fa-edit text-blue-500 mr-2 mt-1"></i>
                                    <span>Use the <strong>edit tool</strong> on the map to modify the existing area shape</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-trash text-blue-500 mr-2 mt-1"></i>
                                    <span>Delete the existing area and draw a new one if major changes are needed</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-mouse-pointer text-blue-500 mr-2 mt-1"></i>
                                    <span>Drag vertices to precisely adjust the area boundaries</span>
                                </li>
                                <li class="flex-container items-start">
                                    <i class="fas fa-save text-blue-500 mr-2 mt-1"></i>
                                    <span>Click <strong>Update Area</strong> to save your changes</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Right Column - Map -->
                    <div class="form-section">
                        <div class="map-container">
                            <div class="flex-container items-center justify-between mb-4">
                                <label class="text-sm font-bold text-gray-700 flex-container items-center">
                                    <i class="fas fa-map text-blue-600 mr-2"></i>
                                    Interactive Area Editor
                                </label>
                                <div class="flex-container items-center space-x-2 text-xs text-gray-600">
                                    <div class="w-3 h-3 bg-green-500 rounded-full animate-pulse"></div>
                                    <span>Live editing enabled</span>
                                </div>
                            </div>
                            <div id="map" class="shadow-xl"></div>
                            <input type="hidden" id="geojson" name="geojson" value="{{ old('geojson', json_encode($area->geojson)) }}">
                            @error('geojson')
                                <p class="text-red-500 text-sm mt-3 flex-container items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="mt-8 button-group">
                    <a href="{{ route('warehouse.areas') }}" class="btn-secondary text-white font-bold py-3 px-8 rounded-xl shadow-lg flex-container items-center">
                        <i class="fas fa-times mr-2"></i>
                        Cancel
                    </a>
                    <button type="submit" class="btn-primary text-white font-bold py-3 px-8 rounded-xl shadow-lg flex-container items-center">
                        <i class="fas fa-save mr-2"></i>
                        Update Area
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
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize map centered on the warehouse location
            const map = L.map('map', {
                attributionControl: false // Remove attribution control
            }).setView([-7.6271, 112.8167], 19);
            
            // Add satellite imagery base layer
            L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
            }).addTo(map);
            
            // Initialize FeatureGroup to store editable layers
            const drawnItems = new L.FeatureGroup();
            map.addLayer(drawnItems);
            
            // Initialize draw control
            const drawControl = new L.Control.Draw({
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
            
            // Handle drawn items
            map.on(L.Draw.Event.CREATED, function(event) {
                // Clear existing layers
                drawnItems.clearLayers();
                
                const layer = event.layer;
                
                // Apply current color to the new layer
                layer.setStyle({
                    fillColor: document.getElementById('color').value,
                    color: '#333',
                    weight: 3,
                    opacity: 0.8,
                    fillOpacity: 0.4
                });
                
                drawnItems.addLayer(layer);
                
                // Update the hidden geojson input field
                const geojson = JSON.stringify(layer.toGeoJSON().geometry);
                document.getElementById('geojson').value = geojson;
            });
            
            // Handle edited items
            map.on(L.Draw.Event.EDITED, function(event) {
                const layers = event.layers;
                
                layers.eachLayer(function(layer) {
                    // Update the hidden geojson input field
                    const geojson = JSON.stringify(layer.toGeoJSON().geometry);
                    document.getElementById('geojson').value = geojson;
                });
            });
            
            // Handle deleted items
            map.on(L.Draw.Event.DELETED, function(event) {
                document.getElementById('geojson').value = '';
            });
            
            // Sync color input and text field
            document.getElementById('color').addEventListener('input', function() {
                document.getElementById('color_text').value = this.value;
                
                // Update existing layer color
                drawnItems.eachLayer(function(layer) {
                    layer.setStyle({
                        fillColor: document.getElementById('color').value
                    });
                });
            });
            
            document.getElementById('color_text').addEventListener('input', function() {
                document.getElementById('color').value = this.value;
                
                // Update existing layer color
                drawnItems.eachLayer(function(layer) {
                    layer.setStyle({
                        fillColor: this.value
                    });
                });
            });
            
            // Load existing GeoJSON data
            const existingGeojson = document.getElementById('geojson').value;
            if (existingGeojson) {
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
            }
        });
    </script>
</body>
</html>