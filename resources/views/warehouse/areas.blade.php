<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warehouse Areas - Forklift Tracking System</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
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
            transition: all 0.2s ease;
        }
        .table-row:hover {
            background-color: #f8fafc;
            transform: translateX(2px);
        }
        
        /* Action button styles */
        .action-btn {
            padding: 0.5rem;
            border-radius: 0.375rem;
            transition: all 0.2s ease;
        }
        .action-btn:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Navigation Bar -->
    <nav class="nav-gradient text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="bg-white bg-opacity-20 p-3 rounded-lg mr-4">
                        <i class="fas fa-truck-loading text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold">FTS</h1>
                        <p class="text-blue-100 text-sm">Forklift Tracking System</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-8">
                    <a href="{{ route('forklift.tracking') }}" class="hover:text-blue-200 flex items-center px-3 py-2 rounded-lg transition-all duration-200 hover:bg-white hover:bg-opacity-10">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        <span class="font-medium">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="bg-white bg-opacity-20 text-white flex items-center px-3 py-2 rounded-lg">
                        <i class="fas fa-warehouse mr-2"></i>
                        <span class="font-medium">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="hover:text-blue-200 flex items-center px-3 py-2 rounded-lg transition-all duration-200 hover:bg-white hover:bg-opacity-10">
                        <i class="fas fa-chart-bar mr-2"></i>
                        <span class="font-medium">Fleet Status</span>
                    </a>
                </div>
                
                <div class="flex items-center bg-white bg-opacity-10 px-4 py-2 rounded-lg">
                    <span class="mr-3 font-medium">Admin User</span>
                    <i class="fas fa-user-circle text-2xl"></i>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-7xl">
        <!-- Header Section -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
            <div>
                <h1 class="text-4xl font-bold text-gray-900 mb-2">Warehouse Areas</h1>
                <p class="text-gray-600">Manage and monitor your warehouse zones and areas</p>
            </div>
            <a href="{{ route('warehouse.areas.create') }}" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-bold py-3 px-6 rounded-lg btn-hover flex items-center">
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
                    <div class="bg-blue-50 px-3 py-1 rounded-full">
                        <span class="text-blue-700 text-sm font-medium">Satellite View</span>
                    </div>
                </div>
            </div>
            <div class="map-container">
                <div id="map" style="height: 500px;"></div>
            </div>
        </div>

        <!-- Table Section -->
        <div class="bg-white card-shadow rounded-xl overflow-hidden">
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-6 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="bg-gray-100 p-2 rounded-lg mr-3">
                            <i class="fas fa-list text-gray-600"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Areas Management</h2>
                            <p class="text-gray-600 text-sm">Complete list of warehouse areas with actions</p>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-3 py-1 rounded-full">
                        <span class="text-gray-700 text-sm font-medium">{{ count($areas ?? []) }} Areas</span>
                    </div>
                </div>
            </div>
            
            <div class="overflow-x-auto custom-scrollbar">
                <table class="min-w-full bg-white">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-tag mr-2"></i>
                                    Name
                                </div>
                            </th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-category mr-2"></i>
                                    Type
                                </div>
                            </th>
                            <th class="py-4 px-6 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                <div class="flex items-center">
                                    <i class="fas fa-palette mr-2"></i>
                                    Color
                                </div>
                            </th>
                            <th class="py-4 px-6 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">
                                <div class="flex items-center justify-center">
                                    <i class="fas fa-cog mr-2"></i>
                                    Actions
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($areas as $area)
                        <tr class="table-row">
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-2 h-8 rounded-full mr-3" style="background-color: {{ $area->color }}"></div>
                                    <span class="font-semibold text-gray-900">{{ $area->name }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    {{ ucfirst($area->type) }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center">
                                    <div class="w-6 h-6 rounded-lg mr-3 border-2 border-gray-200" style="background-color: {{ $area->color }}"></div>
                                    <span class="text-gray-700 font-mono text-sm">{{ $area->color }}</span>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center justify-center space-x-3">
                                    <a href="{{ route('warehouse.areas.edit', $area) }}" class="action-btn text-blue-600 hover:text-blue-900 hover:bg-blue-50">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form class="inline-block" method="POST" action="{{ route('warehouse.areas.destroy', $area) }}" 
                                          onsubmit="return confirm('Are you sure you want to delete this area?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-btn text-red-600 hover:text-red-900 hover:bg-red-50">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="bg-gray-100 p-4 rounded-full mb-4">
                                        <i class="fas fa-warehouse text-3xl text-gray-400"></i>
                                    </div>
                                    <h3 class="text-lg font-medium text-gray-900 mb-1">No warehouse areas defined yet</h3>
                                    <p class="text-gray-500">Create your first area to get started</p>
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
    <script>
        // Initialize map
        const map = L.map('map', {
            zoomControl: true,
            attributionControl: false // Remove attribution control
        }).setView([-7.6275, 112.8167], 16);

        // Add tile layer
        L.tileLayer('https://{s}.google.com/vt/lyrs=s,h&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3']
        }).addTo(map);

        // Custom zoom control
        L.control.zoom({
            position: 'topright'
        }).addTo(map);

        // Fetch and display warehouse areas
        async function loadWarehouseAreas() {
            try {
                const response = await fetch('/warehouse-areas');
                const data = await response.json();
                
                if (data.type === 'FeatureCollection') {
                    const polygonGroup = new L.featureGroup();
                    
                    data.features.forEach(feature => {
                        const area = feature.properties;
                        const coordinates = feature.geometry.coordinates;
                        
                        if (feature.geometry.type === 'Polygon') {
                            // Convert coordinates for Leaflet (swap lat/lng)
                            const leafletCoords = coordinates[0].map(coord => [coord[1], coord[0]]);
                            
                            // Create polygon with enhanced styling
                            const polygon = L.polygon(leafletCoords, {
                                color: area.color,
                                fillColor: area.color,
                                fillOpacity: 0.25,
                                weight: 3,
                                opacity: 0.8,
                                dashArray: '5, 5'
                            }).addTo(map);
                            
                            polygonGroup.addLayer(polygon);
                            
                            // Enhanced popup with better styling
                            polygon.bindPopup(`
                                <div class="p-3 min-w-48">
                                    <div class="flex items-center mb-2">
                                        <div class="w-4 h-4 rounded-full mr-2" style="background-color: ${area.color}"></div>
                                        <h3 class="font-bold text-lg text-gray-800">${area.name}</h3>
                                    </div>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex items-center">
                                            <i class="fas fa-tag w-4 text-gray-500 mr-2"></i>
                                            <span class="text-gray-600">Type: <span class="font-medium">${area.type}</span></span>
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
                            
                            // Hover effects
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
                    
                    // Fit map to show all areas if any exist
                    if (data.features.length > 0) {
                        map.fitBounds(polygonGroup.getBounds(), { 
                            padding: [30, 30],
                            maxZoom: 18
                        });
                    }
                }
            } catch (error) {
                console.error('Error loading warehouse areas:', error);
                // Show user-friendly error message
                const errorDiv = document.createElement('div');
                errorDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4';
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle mr-2"></i>Failed to load warehouse areas. Please refresh the page.';
                document.querySelector('.container').insertBefore(errorDiv, document.querySelector('.container').firstChild.nextSibling);
            }
        }

        // Load areas when page loads
        document.addEventListener('DOMContentLoaded', loadWarehouseAreas);
        
        // Add loading indicator
        const mapElement = document.getElementById('map');
        mapElement.style.position = 'relative';
        
        // Show loading state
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
        
        // Remove loading state after map loads
        map.whenReady(() => {
            setTimeout(() => {
                loadingDiv.remove();
            }, 1000);
        });
    </script>
</body>
</html>