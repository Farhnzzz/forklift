<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Warehouse Area - Forklift Tracking System</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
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
                    <a href="{{ route('forklift.tracking') }}" class="hover:text-blue-200 flex-container items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-white hover:bg-opacity-10">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        <span class="font-medium">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="bg-white bg-opacity-20 text-white flex-container items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-opacity-30 hover:scale-105">
                        <i class="fas fa-warehouse mr-2"></i>
                        <span class="font-medium">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="hover:text-blue-200 flex-container items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-white hover:bg-opacity-10">
                        <i class="fas fa-chart-bar mr-2"></i>
                        <span class="font-medium">Fleet Status</span>
                    </a>
                </div>
                
                <div class="icon-container px-4 py-2 rounded-xl">
                    <span class="mr-3 font-medium">Admin User</span>
                    <i class="fas fa-user-circle text-2xl"></i>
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
                            <a href="{{ route('warehouse.areas') }}" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white flex-container items-center px-4 py-2 rounded-xl transition-all duration-300 hover:scale-105 mr-6">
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
        
        <div class="form-card shadow-2xl rounded-2xl p-8">
            <form action="{{ route('warehouse.areas.store') }}" method="POST">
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
                                           placeholder="#HEXCODE"
                                           onchange="document.getElementById('color').value = this.value">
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
                                    <i class="fas fa-eye text-blue-500 mr-2 mt-1"></i>
                                    <span>Area color updates in real-time as you change it</span>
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
                                <span id="area-info" class="font-medium">Ready to draw area...</span>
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
                    <button type="submit" class="btn-primary text-white font-bold py-3 px-8 rounded-xl shadow-lg flex-container items-center">
                        <i class="fas fa-plus mr-2"></i>
                        Create Area
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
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
                // Clear existing layers (only allow one area at a time)
                drawnItems.clearLayers();
                
                const layer = event.layer;
                
                // Apply current color to the layer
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
                
                // Update area info
                updateAreaInfo(layer);
            });
            
            // Handle edited items
            map.on(L.Draw.Event.EDITED, function(event) {
                const layers = event.layers;
                
                layers.eachLayer(function(layer) {
                    // Update the hidden geojson input field
                    const geojson = JSON.stringify(layer.toGeoJSON().geometry);
                    document.getElementById('geojson').value = geojson;
                    
                    // Update area info
                    updateAreaInfo(layer);
                });
            });
            
            // Handle deleted items
            map.on(L.Draw.Event.DELETED, function(event) {
                document.getElementById('geojson').value = '';
                document.getElementById('area-info').textContent = 'Ready to draw area...';
            });
            
            // Sync color input and text field
            document.getElementById('color').addEventListener('input', function() {
                document.getElementById('color_text').value = this.value;
                updateLayerColor();
            });
            
            document.getElementById('color_text').addEventListener('input', function() {
                if (isValidHexColor(this.value)) {
                    document.getElementById('color').value = this.value;
                    updateLayerColor();
                }
            });
            
            // Update existing layer color
            function updateLayerColor() {
                drawnItems.eachLayer(function(layer) {
                    layer.setStyle({
                        fillColor: document.getElementById('color').value
                    });
                });
            }
            
            // Validate hex color
            function isValidHexColor(color) {
                return /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(color);
            }
            
            // Update area info display
            function updateAreaInfo(layer) {
                const area = L.GeometryUtil.geodesicArea(layer.getLatLngs()[0]);
                const areaText = area > 1000000 ? 
                    (area / 1000000).toFixed(2) + ' km²' : 
                    area.toFixed(0) + ' m²';
                
                document.getElementById('area-info').innerHTML = 
                    `<i class="fas fa-check-circle text-green-500 mr-1"></i>Area drawn: ${areaText}`;
            }
            
            // Load existing GeoJSON data if available (for validation errors)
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
            }
        });
    </script>
</body>
</html>