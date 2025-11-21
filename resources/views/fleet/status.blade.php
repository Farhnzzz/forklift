<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fleet Status - Forklift Tracking System</title>
    
    <!-- Vite CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Gradient background for navigation */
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
        .status-card {
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .status-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
        }
        
        .fleet-card {
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .fleet-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        /* Enhanced status badges */
        .status-badge {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
            position: relative;
        }
        
        .status-badge.active {
            animation: pulse-green 2s infinite;
        }
        
        @keyframes pulse-green {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(16, 185, 129, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }
        
        /* Tooltip for status explanation */
        .status-info {
            position: relative;
            display: inline-block;
            cursor: help;
        }
        
        .status-info .tooltip-text {
            visibility: hidden;
            width: 200px;
            background-color: rgba(0, 0, 0, 0.9);
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 11px;
            line-height: 1.4;
        }
        
        .status-info:hover .tooltip-text {
            visibility: visible;
            opacity: 1;
        }
        
        /* Icon containers */
        .icon-container {
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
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
        
        /* Enhanced progress bars */
        .progress-bar {
            background: linear-gradient(90deg, #10b981 0%, #34d399 100%);
            border-radius: 9999px;
            transition: all 0.3s ease;
        }
        
        .progress-bar-yellow {
            background: linear-gradient(90deg, #f59e0b 0%, #fbbf24 100%);
        }
        
        .progress-bar-red {
            background: linear-gradient(90deg, #ef4444 0%, #f87171 100%);
        }
        
        .progress-bg {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 9999px;
        }
        
        /* Table row hover effects */
        .table-row {
            transition: all 0.2s ease;
        }
        
        .table-row:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.05) 0%, rgba(147, 197, 253, 0.05) 100%);
            transform: translateX(4px);
        }
        
        /* Enhanced stats cards */
        .stats-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        /* Chart container */
        .chart-container {
            position: relative;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        /* Activity timeline */
        .activity-item {
            position: relative;
            padding-left: 2rem;
        }
        
        .activity-item::before {
            content: '';
            position: absolute;
            left: 0.75rem;
            top: 2rem;
            width: 2px;
            height: calc(100% - 1rem);
            background: linear-gradient(180deg, #3b82f6 0%, rgba(59, 130, 246, 0.1) 100%);
        }
        
        .activity-item:last-child::before {
            display: none;
        }
        
        /* Custom scrollbar */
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

        /* Custom status indicator classes to avoid Tailwind conflicts */
        .status-active {
            background-color: #10b981 !important;
        }
        
        .status-idle {
            background-color: #f59e0b !important;
        }
        
        .status-offline {
            background-color: #ef4444 !important;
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
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="icon-container p-3 rounded-xl mr-4 floating">
                        <i class="fas fa-truck-loading text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">FTS</h1>
                        <p class="text-blue-100 text-sm font-medium">Forklift Tracking System</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-8">
                    <a href="{{ route('forklift.tracking') }}" class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        <span class="font-medium">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-warehouse mr-2"></i>
                        <span class="font-medium">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="bg-gradient-to-br from-blue-400 text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:from-blue-500 hover:scale-105 shadow-md">
                        <i class="fas fa-chart-bar mr-2"></i>
                        <span class="font-medium">Forklift Status</span>
                    </a>
                </div>
                
                <div class="flex items-center space-x-4">
                    <button class="mobile-menu-btn lg:hidden" onclick="toggleMobileMenu()">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <div class="icon-container px-4 py-2 rounded-xl">
                        <span class="mr-3 font-medium">Admin User</span>
                        <i class="fas fa-user-circle text-2xl"></i>
                    </div>
                    
                    <!-- Mobile Menu -->
                    <div id="mobile-menu" class="mobile-menu">
                        <a href="{{ route('forklift.tracking') }}" class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-3"></i>
                            <span>GPS Tracking</span>
                        </a>
                        <a href="{{ route('warehouse.areas') }}" class="flex items-center">
                            <i class="fas fa-warehouse mr-3"></i>
                            <span>Warehouse Areas</span>
                        </a>
                        <a href="{{ route('fleet.status') }}" class="flex items-center active">
                            <i class="fas fa-chart-bar mr-3"></i>
                            <span>Forklift Status</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto p-6 max-w-8xl">
        <!-- Enhanced Page Header -->
        <div class="mb-8 header-gradient rounded-2xl p-6 text-white relative">
            <div class="relative z-10">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 class="text-4xl font-bold mb-2 bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">
                            Forklift Status Dashboard
                        </h1>
                        <p class="text-lg text-blue-100">
                            Comprehensive overview of forklift operations and real-time statistics
                        </p>
                    </div>
                    <div class="mt-6 lg:mt-0">
                        <div class="flex items-center space-x-6">
                            <div class="stats-card px-4 py-3 rounded-xl">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar mr-2 text-blue-200"></i>
                                    <span class="font-medium">{{ date('F j, Y') }}</span>
                                </div>
                            </div>
                            <div class="stats-card px-4 py-3 rounded-xl">
                                <div class="flex items-center">
                                    <i class="fas fa-clock mr-2 text-blue-200"></i>
                                    <span id="current-time" class="font-medium">{{ date('H:i:s') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Enhanced Status Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
            <div class="status-card bg-gradient-to-br from-blue-500 to-blue-600 text-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-blue-100 font-medium text-sm">Total Forklifts</p>
                        <p class="text-4xl font-bold">{{ $stats['total'] }}</p>
                    </div>
                    <div class="icon-container p-4 rounded-xl">
                        <i class="fas fa-truck-loading text-2xl"></i>
                    </div>
                </div>
                <div class="text-blue-100 text-sm font-medium">
                    {{ $stats['total'] > 0 
                        ? ($stats['active'] + $stats['idle']) . ' of ' . $stats['total'] . ' units available' 
                        : 'No forklifts available' 
                    }}
                </div>
            </div>
            
            <div class="status-card bg-gradient-to-br from-emerald-500 to-emerald-600 text-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-emerald-100 font-medium text-sm">Active Units</p>
                        <p class="text-4xl font-bold">{{ $stats['active'] }}</p>
                    </div>
                    <div class="icon-container p-4 rounded-xl">
                        <i class="fas fa-play-circle text-2xl"></i>
                    </div>
                </div>
                <div class="text-green-100 text-sm font-medium status-info">
                    {{ $stats['active'] }} forklifts currently in operation
                    <span class="tooltip-text">Speed ≥ 0.5 km/h and data within 10 minutes</span>
                </div>
            </div>
            
            <div class="status-card bg-gradient-to-br from-amber-500 to-amber-600 text-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-amber-100 font-medium text-sm">Idle Units</p>
                        <p class="text-4xl font-bold">{{ $stats['idle'] }}</p>
                    </div>
                    <div class="icon-container p-4 rounded-xl">
                        <i class="fas fa-pause-circle text-2xl"></i>
                    </div>
                </div>
                <div class="text-yellow-100 text-sm font-medium status-info">
                    {{ $stats['idle'] }} forklifts are currently idle
                    <span class="tooltip-text">Speed < 0.5 km/h and data within 10 minutes</span>
                </div>
            </div>
            
            <div class="status-card bg-gradient-to-br from-rose-500 to-rose-600 text-white rounded-2xl shadow-xl p-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <p class="text-rose-100 font-medium text-sm">Offline Units</p>
                        <p class="text-4xl font-bold">{{ $stats['offline'] }}</p>
                    </div>
                    <div class="icon-container p-4 rounded-xl">
                        <i class="fas fa-stop-circle text-2xl"></i>
                    </div>
                </div>
                <div class="text-red-100 text-sm font-medium status-info">
                    {{ $stats['offline'] }} forklifts are offline
                    <span class="tooltip-text">No GPS data received in the last 10 minutes</span>
                </div>
            </div>
        </div>

        <!-- Enhanced Main Dashboard Content -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
            <!-- Enhanced Fleet List -->
            <div class="xl:col-span-2">
                <div class="fleet-card bg-white bg-opacity-90 rounded-2xl shadow-2xl overflow-hidden backdrop-filter backdrop-blur-sm border border-white border-opacity-20">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-6 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="bg-blue-100 p-3 rounded-xl mr-4">
                                    <i class="fas fa-truck-loading text-blue-600 text-xl"></i>
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-900">Forklift Overview</h2>
                                    <p class="text-gray-600">Real-time status of all forklift units</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-id-badge mr-2"></i>
                                            Unit ID
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-calendar mr-2"></i>
                                            Date
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-user mr-2"></i>
                                            Operator
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-signal mr-2"></i>
                                            Status
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-map-marker-alt mr-2"></i>
                                            Current Area
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-tachometer-alt mr-2"></i>
                                            Speed
                                        </div>
                                    </th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">
                                        <div class="flex items-center">
                                            <i class="fas fa-clock mr-2"></i>
                                            Last Active
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($forklifts as $forklift)
                                <tr class="table-row">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-2 h-8 rounded-full mr-3 
                                                @if($forklift->status == 'active') status-active
                                                @elseif($forklift->status == 'idle') status-idle
                                                @else status-offline @endif">
                                            </div>
                                            <span class="text-sm font-bold text-gray-900">{{ $forklift->unit_id }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $forklift->last_active_at ? $forklift->last_active_at->format('M j, Y') : today()->format('M j, Y') }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $forklift->operator ?? 'Unassigned' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            @if($forklift->status == 'active')
                                                <span class="status-badge status-active active"></span>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Active</span>
                                            @elseif($forklift->status == 'idle')
                                                <span class="status-badge status-idle"></span>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Idle</span>
                                            @else
                                                <span class="status-badge status-offline"></span>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Offline</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $forklift->currentArea->name ?? 'Unknown' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="text-sm font-bold text-gray-900 mr-2">{{ number_format($forklift->current_speed ?? 0, 1) }}</div>
                                            <div class="text-xs text-gray-500">km/h</div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $forklift->latestLocation ? $forklift->latestLocation->gps_timestamp->diffForHumans() : ($forklift->last_active_at ? $forklift->last_active_at->diffForHumans() : 'Never') }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <div class="bg-gray-100 p-4 rounded-full mb-4">
                                                <i class="fas fa-truck text-3xl text-gray-400"></i>
                                            </div>
                                            <h3 class="text-lg font-medium text-gray-900 mb-1">No forklifts available</h3>
                                            <p class="text-gray-500">Add forklifts to the system to see them here</p>
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Enhanced Fleet Distribution Chart -->
                <div class="fleet-card bg-white bg-opacity-90 rounded-2xl shadow-2xl mt-8 backdrop-filter backdrop-blur-sm border border-white border-opacity-20">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-6 border-b border-gray-200">
                        <div class="flex items-center">
                            <div class="bg-purple-100 p-3 rounded-xl mr-4">
                                <i class="fas fa-chart-pie text-purple-600 text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-2xl font-bold text-gray-900">Fleet Distribution by Area</h2>
                                <p class="text-gray-600">Distribution based on latest GPS location per forklift</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6">
                        @if(count($areaDistribution) > 0)
                        <div class="chart-container h-80">
                            <canvas id="areaDistributionChart"></canvas>
                        </div>
                        @else
                        <div class="h-80 flex items-center justify-center">
                            <div class="text-center">
                                <div class="bg-gray-100 p-4 rounded-full w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                                    <i class="fas fa-map-marked-alt text-2xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-500 font-medium">No location data available</p>
                                <p class="text-gray-400 text-sm mt-2">Forklifts need to send GPS data with area information</p>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            
            <!-- Enhanced Right Sidebar -->
            <div class="xl:col-span-1 space-y-8">
                <!-- Enhanced Operational Hours -->
                <div class="fleet-card bg-gradient-to-br from-emerald-500 to-emerald-600 text-white rounded-2xl shadow-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="icon-container p-3 rounded-xl mr-4">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold">Today's Operations</h2>
                    </div>
                    
                    <div class="space-y-6">
                        <div>
                            <div class="flex justify-between items-center mb-3">
                                <span class="text-emerald-100 font-medium">Active Time</span>
                                <span class="text-2xl font-bold">{{ $stats['today_operations']['active_time'] }}h</span>
                            </div>
                            <div class="w-full progress-bg rounded-full h-3">
                                <div class="progress-bar-yellow h-3 rounded-full" style="width: {{ min(100, max(0, $stats['total'] > 0 ? round(($stats['today_operations']['active_time'] / max($stats['total'] * 12, 1)) * 100, 1) : 0)) }}%"></div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="flex justify-between items-center mb-3">
                                <span class="text-emerald-100 font-medium">Idle Time</span>
                                <span class="text-2xl font-bold">{{ $stats['today_operations']['idle_time'] }}h</span>
                            </div>
                            <div class="w-full progress-bg rounded-full h-3">
                                <div class="progress-bar-yellow h-3 rounded-full" style="width: {{ min(100, max(0, $stats['total'] > 0 ? round(($stats['today_operations']['idle_time'] / max($stats['total'] * 12, 1)) * 100, 1) : 0)) }}%"></div>
                            </div>
                        </div>
                        
                        <div class="pt-4 border-t border-white border-opacity-30">
                            <div class="grid grid-cols-2 gap-4 text-center">
                                <div>
                                    <div class="text-2xl font-bold">{{ $stats['today_operations']['avg_per_unit'] }}h</div>
                                    <div class="text-emerald-100 text-sm">Avg per Unit</div>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
                                    <div class="text-emerald-100 text-sm">Total Fleet</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Enhanced Recent Activities -->
                <div class="fleet-card bg-white bg-opacity-90 rounded-2xl shadow-2xl backdrop-filter backdrop-blur-sm border border-white border-opacity-20">
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-6 border-b border-gray-200">
                        <div class="flex items-center">
                            <div class="bg-blue-100 p-3 rounded-xl mr-4">
                                <i class="fas fa-history text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">Recent Activities</h2>
                                <p class="text-gray-600 text-sm">Live activity feed</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 custom-scrollbar max-h-80 overflow-y-auto">
                        <ul class="space-y-4">
                            @forelse($recentActivities as $activity)
                            <li class="activity-item">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                        <i class="fas fa-{{ $activity->is_stopped ? 'pause' : 'play' }} text-white text-xs"></i>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <p class="text-sm font-medium text-gray-900">
                                            <span class="font-bold text-blue-600">{{ $activity->forklift->unit_id }}</span> 
                                            {{ $activity->is_stopped ? 'stopped in' : 'entered' }}
                                            <span class="font-semibold text-gray-700">{{ $activity->area->name ?? 'Unknown Area' }}</span>
                                        </p>
                                        <p class="text-xs text-gray-500 mt-1">{{ $activity->gps_timestamp->diffForHumans() }}</p>
                                    </div>
                                </div>
                            </li>
                            @empty
                            <li class="text-center py-8">
                                <div class="bg-gray-100 p-4 rounded-full w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                                    <i class="fas fa-history text-2xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-500 font-medium">No recent activities</p>
                                <p class="text-gray-400 text-sm">Activity will appear here when forklifts move</p>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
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
        
        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString();
            document.getElementById('current-time').textContent = timeString;
        }
        
        // Enhanced Area Distribution Chart
        function initAreaDistributionChart() {
            @if(count($areaDistribution) > 0)
            const ctx = document.getElementById('areaDistributionChart');
            if (!ctx) return; // Exit if canvas doesn't exist
            
            const context = ctx.getContext('2d');
            
            const areaData = {
                labels: [
                    @foreach($areaDistribution as $area)
                    '{{ $area['name'] }}',
                    @endforeach
                ],
                datasets: [{
                    data: [
                        @foreach($areaDistribution as $area)
                        {{ $area['count'] }},
                        @endforeach
                    ],
                    backgroundColor: [
                        @foreach($areaDistribution as $area)
                        '{{ $area['color'] }}',
                        @endforeach
                    ],
                    borderWidth: 3,
                    borderColor: '#fff',
                    hoverBorderWidth: 4,
                    hoverOffset: 15
                }]
            };
            
            new Chart(context, {
                type: 'doughnut',
                data: areaData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20,
                                usePointStyle: true,
                                font: {
                                    size: 12,
                                    weight: 'bold'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#fff',
                            borderWidth: 1,
                            cornerRadius: 10,
                            displayColors: true,
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return label + ': ' + value + ' (' + percentage + '%)';
                                }
                            }
                        }
                    },
                    elements: {
                        arc: {
                            borderRadius: 5
                        }
                    },
                    animation: {
                        animateScale: true,
                        animateRotate: true
                    }
                }
            });
            @endif
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            updateTime();
            setInterval(updateTime, 1000);
            
            // Initialize charts with delay for better loading experience
            setTimeout(() => {
                initAreaDistributionChart();
            }, 500);
        });
    </script>
</body>
</html>