<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Forklift GPS Tracking</title>
    
    <!-- Vite CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Leaflet CSS and JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Date Range Picker -->
    <script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    
    <style>
        * {
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
            -moz-box-sizing: border-box;
        }
        
        html {
            overflow-x: hidden;
            -webkit-text-size-adjust: 100%;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        body {
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow-x: hidden;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        #map {
            height: 54vh;
            min-height: 200px;
            z-index: 1;
            border-radius: 0.75rem;
            width: 100%;
        }

        /* Remove Leaflet attribution */
        .leaflet-control-attribution {
            display: none !important;
        }

        .leaflet-control-layers {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
            border: none;
            backdrop-filter: blur(10px);
        }

        /* Enhanced gradient backgrounds */
        .nav-gradient {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        /* Enhanced card styles */
        .tracking-widget {
            -webkit-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            -webkit-transform: translateZ(0);
            transform: translateZ(0);
        }

        .tracking-widget:hover {
            -webkit-transform: translateY(-3px) translateZ(0);
            transform: translateY(-3px) translateZ(0);
            box-shadow: 0 12px 28px rgba(0,0,0,0.12);
        }

        /* Pulse animations */
        .status-active {
            animation: pulse-green 2s infinite;
        }

        .status-idle {
            animation: pulse-red 2s infinite;
        }

        .status-offline {
            /* No animation for offline */
        }

        @keyframes pulse-green {
            0% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(16, 185, 129, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        @keyframes pulse-red {
            0% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(239, 68, 68, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }

        @keyframes pulse-yellow {
            0% {
                box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(245, 158, 11, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(245, 158, 11, 0);
            }
        }

        .live-indicator {
            animation: blink 1.5s infinite;
        }

        @keyframes blink {
            0%, 50% { 
                opacity: 1; 
                transform: scale(1);
            }
            51%, 100% { 
                opacity: 0.3; 
                transform: scale(0.8);
            }
        }

        /* Enhanced speed indicator */
        .speed-bar {
            background: linear-gradient(90deg, #eab308 0%, #facc15 50%, #fde047 100%) !important;
            border-radius: 9999px !important;
            height: 100% !important;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(234, 179, 8, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.3);
            min-height: 6px !important;
        }

        /* Speed indicator turns red when at maximum speed (100% width) */
        .speed-bar[style*="width: 100%"] {
            background: linear-gradient(90deg, #dc2626 0%, #ef4444 50%, #f87171 100%) !important;
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.3) !important;
        }

        /* Enhanced stops indicator */
        .stops-bar {
            background: linear-gradient(90deg, #10b981 0%, #34d399 50%, #6ee7b7 100%) !important;
            border-radius: 9999px !important;
            height: 100% !important;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.5), inset 0 1px 2px rgba(255, 255, 255, 0.3);
            min-height: 6px !important;
        }

        /* Icon containers */
        .icon-container {
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        /* Map container enhancement */
        .map-container {
            border-radius: 1rem;
            overflow: hidden;
            position: relative;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
            height: 100%;
            min-height: 200px;
        }

        /* Mobile responsiveness for map container */
        @media (max-width: 768px) {
            .map-container {
                overflow: visible;
                height: 100% !important;
                min-height: 350px !important;
            }
        }

        /* Stats cards */
        .stats-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s ease;
            border-radius: 6px;
        }

        .stats-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.1);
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
                transform: translateY(-8px);
            }
            100% {
                transform: translateY(0px);
            }
        }

        /* Header effects */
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

        /* Active forklift highlight - status based */
        .active-forklift-marker-active {
            border: 3px solid #10b981 !important;
            box-shadow: 0 0 20px rgba(16, 185, 129, 0.6) !important;
            animation: pulse-green 2s infinite;
        }

        .active-forklift-marker-idle {
            border: 3px solid #f59e0b !important;
            box-shadow: 0 0 20px rgba(245, 158, 11, 0.6) !important;
            animation: pulse-yellow 2s infinite;
        }

        .active-forklift-marker-offline {
            border: 3px solid #ef4444 !important;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.6) !important;
            animation: pulse-red 2s infinite;
        }

        /* Enhanced Custom scrollbar for sidebar */
        .sidebar-container {
            max-height: calc(100vh - 200px);
            height: auto;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 8px;
            -webkit-overflow-scrolling: touch;
            position: relative;
            will-change: scroll-position;
        }
        
        @media (max-width: 1279px) {
            .sidebar-container {
                max-height: 500px;
            }
        }

        .sidebar-container::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }

        .sidebar-container::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.6) 0%, rgba(29, 78, 216, 0.8) 100%);
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .sidebar-container::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.8) 0%, rgba(29, 78, 216, 1) 100%);
        }

        /* Firefox scrollbar */
        .sidebar-container {
            scrollbar-width: thin;
            scrollbar-color: rgba(59, 130, 246, 0.6) rgba(255, 255, 255, 0.1);
        }

        /* Enhanced compact widgets - vertical stacking only */
        .compact-widget {
            height: 120px;
            margin-bottom: 6px;
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-orient: vertical;
            -webkit-box-direction: normal;
            -webkit-flex-direction: column;
            -ms-flex-direction: column;
            flex-direction: column;
            -webkit-box-pack: justify;
            -webkit-justify-content: space-between;
            -ms-flex-pack: justify;
            justify-content: space-between;
        }

        .compact-widget:last-child {
            margin-bottom: 0;
        }

        .widget-icon {
            width: 32px;
            height: 32px;
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-align: center;
            -webkit-align-items: center;
            -ms-flex-align: center;
            align-items: center;
            -webkit-box-pack: center;
            -webkit-justify-content: center;
            -ms-flex-pack: center;
            justify-content: center;
            border-radius: 8px;
            -webkit-flex-shrink: 0;
            -ms-flex-negative: 0;
            flex-shrink: 0;
        }

        /* Progress bars */
        .progress-bar {
            height: 3px;
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        /* Stats Bar in Header */
        .map-stats-bar-container {
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-align: center;
            -webkit-align-items: center;
            -ms-flex-align: center;
            align-items: center;
        }

        .map-stats-bar {
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            background: rgba(255, 255, 255, 0.92);
            -webkit-backdrop-filter: blur(24px) saturate(200%);
            backdrop-filter: blur(24px) saturate(200%);
            border-radius: 18px;
            box-shadow:
                0 16px 40px rgba(0, 0, 0, 0.15),
                0 6px 20px rgba(0, 0, 0, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.5);
            overflow: hidden;
            position: relative;
        }

        .map-stats-bar::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg,
                rgba(255, 255, 255, 0.1) 0%,
                rgba(255, 255, 255, 0.05) 50%,
                rgba(255, 255, 255, 0.1) 100%);
            border-radius: 16px;
            pointer-events: none;
        }

        .map-stats-item {
            -webkit-box-flex: 1;
            -webkit-flex: 1;
            -ms-flex: 1;
            flex: 1;
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-align: center;
            -webkit-align-items: center;
            -ms-flex-align: center;
            align-items: center;
            -webkit-box-pack: center;
            -webkit-justify-content: center;
            -ms-flex-pack: center;
            justify-content: center;
            padding: 12px 14px;
            background: linear-gradient(135deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0.1) 50%, rgba(255,255,255,0.2) 100%);
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            -webkit-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: default;
            -webkit-backdrop-filter: blur(8px);
            backdrop-filter: blur(8px);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5);
            position: relative;
            min-height: 60px;
        }

        .map-stats-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg,
                rgba(255, 255, 255, 0.05) 0%,
                rgba(255, 255, 255, 0.02) 50%,
                rgba(255, 255, 255, 0.05) 100%);
            border-radius: inherit;
            pointer-events: none;
        }

        .map-stats-item:last-child {
            border-right: none;
        }

        .map-stats-item:hover {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.25) 0%, rgba(59, 130, 246, 0.15) 50%, rgba(59, 130, 246, 0.25) 100%);
            -webkit-transform: translateY(-3px) scale(1.02) translateZ(0);
            transform: translateY(-3px) scale(1.02) translateZ(0);
            box-shadow:
                0 12px 30px rgba(59, 130, 246, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.6);
        }

        .map-stats-item .stat-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-align: center;
            -webkit-align-items: center;
            -ms-flex-align: center;
            align-items: center;
            -webkit-box-pack: center;
            -webkit-justify-content: center;
            -ms-flex-pack: center;
            justify-content: center;
            margin-right: 10px;
            -webkit-flex-shrink: 0;
            -ms-flex-negative: 0;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            -webkit-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .map-stats-item:hover .stat-icon {
            -webkit-transform: scale(1.1) rotate(5deg) translateZ(0);
            transform: scale(1.1) rotate(5deg) translateZ(0);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .map-stats-item .stat-content {
            display: -webkit-box;
            display: -webkit-flex;
            display: -ms-flexbox;
            display: flex;
            -webkit-box-orient: vertical;
            -webkit-box-direction: normal;
            -webkit-flex-direction: column;
            -ms-flex-direction: column;
            flex-direction: column;
            -webkit-box-align: center;
            -webkit-align-items: center;
            -ms-flex-align: center;
            align-items: center;
            gap: 1px;
            text-align: center;
        }

        .map-stats-item .stat-value {
            font-size: 18px;
            font-weight: 750;
            line-height: 1;
            margin-bottom: 0px;
        }

        .map-stats-item .stat-label {
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #6b7280;
            white-space: nowrap;
        }

        /* Responsive Stats Bar in Header */
        @media (max-width: 1024px) {
            .map-stats-bar-container {
                margin-left: 8px;
            }

            .map-stats-bar {
                flex-wrap: wrap;
            }

            .map-stats-item {
                flex: 1 1 auto;
                min-width: 100px;
            }
        }

        @media (max-width: 768px) {
            .map-stats-bar-container {
                margin-left: 0;
                margin-top: 8px;
                width: 100%;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                padding: 0 4px;
                box-sizing: border-box;
            }

            .map-stats-bar {
                -webkit-box-orient: horizontal;
                -webkit-box-direction: normal;
                -webkit-flex-direction: row;
                -ms-flex-direction: row;
                flex-direction: row;
                -webkit-flex-wrap: nowrap;
                -ms-flex-wrap: nowrap;
                flex-wrap: nowrap;
                border-radius: 10px;
                min-width: 100%;
                gap: 1px;
                padding: 0;
            }

            .map-stats-item {
                -webkit-box-flex: 0;
                -webkit-flex: 0 0 auto;
                -ms-flex: 0 0 auto;
                flex: 0 0 auto;
                border-right: 1px solid rgba(255, 255, 255, 0.2);
                padding: 6px 8px;
                -webkit-box-pack: center;
                -webkit-justify-content: center;
                -ms-flex-pack: center;
                justify-content: center;
                min-width: 80px;
                max-width: 90px;
                min-height: 45px;
                box-sizing: border-box;
            }

            .map-stats-item:nth-child(1),
            .map-stats-item:nth-child(2) {
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            }

            .map-stats-item:nth-child(3),
            .map-stats-item:nth-child(4) {
                border-bottom: none;
            }

            .map-stats-item .stat-icon {
                width: 20px;
                height: 20px;
                margin-right: 4px;
            }

            .map-stats-item .stat-value {
                font-size: 12px;
                font-weight: 700;
                line-height: 1.2;
            }

            .map-stats-item .stat-label {
                font-size: 6px;
                letter-spacing: 0.2px;
                line-height: 1.1;
            }
        }

        /* Segment Popup Styling */
        .segment-popup .leaflet-popup-content-wrapper {
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
        }
        
        .segment-popup .leaflet-popup-content {
            margin: 0;
            min-width: 200px;
            max-width: 350px;
            width: auto;
        }
        
        /* Mobile responsive for segment popup */
        @media (max-width: 768px) {
            .segment-popup .leaflet-popup-content {
                margin: 0;
                min-width: 120px;
                max-width: 200px;
                width: auto;
                font-size: 10px;
                line-height: 1.2;
            }
            
            .segment-popup .leaflet-popup-content h4 {
                font-size: 12px;
                margin-bottom: 4px;
            }
            
            .segment-popup .leaflet-popup-content .space-y-1 > div {
                margin-bottom: 1px;
            }
        }
        
        /* Isolated Point Popup Styling */
        .isolated-point-popup .leaflet-popup-content-wrapper {
            border-radius: 8px;
            box-shadow: 0 6px 24px rgba(255, 107, 107, 0.3);
            border: 2px solid #FF6B6B;
        }
        
        .isolated-point-popup .leaflet-popup-content {
            margin: 0;
            min-width: 180px;
            max-width: 300px;
            width: auto;
        }
        
        .isolated-point-popup .leaflet-popup-tip {
            border-top-color: #FF6B6B !important;
        }
        
        .segment-selector-container {
            position: absolute;
            bottom: 20px;
            right: 10px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 8px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            padding: 8px;
            min-width: 180px;
            max-width: 220px;
            z-index: 1000;
            border: 2px solid rgba(59, 130, 246, 0.3);
            animation: slideInRight 0.3s ease-out;
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        /* Segment Selector (Select Dropdown) Styling */
        .segment-selector {
            width: 100%;
            padding: 6px 8px;
            border: 2px solid #e5e7eb;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            color: #1f2937;
            background: white;
            cursor: pointer;
            transition: all 0.2s ease;
            outline: none;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%233b82f6' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 8px center;
            padding-right: 28px;
        }
        
        .segment-selector:hover {
            border-color: #3b82f6;
            background-color: #f9fafb;
        }
        
        .segment-selector:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .segment-selector option {
            padding: 10px;
            font-size: 14px;
        }
        
        .segment-selector option[value=""] {
            color: #9ca3af;
        }
        
        /* Day separator styling - bold and with background */
        .segment-selector option[value^="day-"]:not([value*="-segment-"]) {
            font-weight: bold !important;
            background-color: #e5e7eb !important;
            color: #1f2937 !important;
            padding-top: 12px !important;
            padding-bottom: 8px !important;
            border-top: 2px solid #9ca3af;
        }
        
        /* Segment options - indented and lighter */
        .segment-selector option[value*="-segment-"] {
            padding-left: 20px !important;
            color: #4b5563 !important;
            font-weight: normal !important;
        }
        
        /* Segment info text */
        .segment-info {
            padding: 6px 8px;
            background: #f3f4f6;
            border-radius: 4px;
            border-left: 2px solid #3b82f6;
        }
        
        /* Mobile responsive for segment selector */
        @media (max-width: 768px) {
            .segment-selector-container {
                left: auto;
                right: 10px;
                bottom: 10px;
                max-width: 180px;
                min-width: 150px;
                padding: 4px;
            }
            
            .segment-selector {
                font-size: 11px;
                padding: 4px 6px;
                padding-right: 24px;
                background-position: right 6px center;
                background-size: 10px 10px;
            }
            
            .segment-selector option {
                padding: 6px;
                font-size: 11px;
            }
            
            .segment-info {
                padding: 4px 6px;
                font-size: 10px;
            }
        }
        
        /* Adjust position to avoid map controls on desktop */
        @media (min-width: 769px) {
            .segment-selector-container {
                right: 10px; /* Closer to right edge */
                bottom: 20px;
                padding: 8px;
            }
        }

        /* Custom Map Controls Styling */
        .leaflet-control-custom {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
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

        /* Fullscreen styles */
        .map-fullscreen {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            z-index: 9999 !important;
            border-radius: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
        }

        .map-fullscreen #map {
            height: 100vh !important;
            width: 100vw !important;
            border-radius: 0 !important;
        }
        
        /* Hide ALL controls when fullscreen to maximize map area */
        .map-fullscreen .bg-gradient-to-r {
            display: none !important;
        }
        
        /* Ensure no elements overflow in fullscreen */
        .map-fullscreen * {
            max-width: 100vw;
            box-sizing: border-box;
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

        /* Forklift path polylines */
        .leaflet-interactive {
            cursor: pointer;
        }

        .leaflet-popup-content {
            margin: 8px 12px;
            line-height: 1.4;
            min-width: 150px;
            max-width: 400px;
            width: auto;
        }
        
        /* Mobile responsive for general popup content */
        @media (max-width: 768px) {
            .leaflet-popup-content {
                margin: 4px 6px;
                line-height: 1.2;
                min-width: 100px;
                max-width: 200px;
                font-size: 10px;
            }
        }

        .custom-popup .leaflet-popup-content-wrapper {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(10px);
        }

        .custom-popup .leaflet-popup-tip {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }

        /* Enhanced forklift path styling */
        .forklift-path-FL-001 {
            stroke-dasharray: none;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        /* Warehouse Filter Select Styling */
        #warehouse-filter {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 6px;
            padding: 2px 8px;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        #warehouse-filter:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        #warehouse-filter option {
            background: #1f2937;
            color: white;
            padding: 8px;
        }

        /* Mobile responsiveness */
        @media (max-width: 1279px) {
            #map {
                height: 60vh;
                min-height: 400px;
            }
            
            .sidebar-container {
                height: auto;
                max-height: 500px;
                -webkit-overflow-scrolling: touch;
            }
            
            /* Make grid single column on tablets */
            .grid.grid-cols-1.xl\\:grid-cols-5 {
                display: -webkit-box;
                display: -webkit-flex;
                display: -ms-flexbox;
                display: flex;
                -webkit-box-orient: vertical;
                -webkit-box-direction: normal;
                -webkit-flex-direction: column;
                -ms-flex-direction: column;
                flex-direction: column;
                gap: 1rem;
            }
        }

        @media (max-width: 768px) {
            #map {
                height: 50vh;
                min-height: 350px;
            }
            
            .compact-widget {
                height: 110px;
                margin-bottom: 6px;
            }
            
            .widget-icon {
                width: 28px;
                height: 28px;
            }
            
            .sidebar-container {
                max-height: 450px;
                -webkit-overflow-scrolling: touch;
            }
            
            /* Prevent content being cut off */
            .grid {
                overflow-x: hidden;
                overflow-y: visible;
            }
            
            /* Make main container scrollable */
            body > div.p-3 {
                overflow-y: auto !important;
                height: -webkit-calc(100vh - 80px) !important;
                height: calc(100vh - 80px) !important;
                -webkit-overflow-scrolling: touch !important;
            }
            
            /* Ensure map container has proper height */
            .xl\\:col-span-4 {
                height: -webkit-calc(100vh - 200px) !important;
                height: calc(100vh - 200px) !important;
                min-height: 400px !important;
                display: block !important;
            }
            
            .map-container {
                height: 100% !important;
                position: relative !important;
            }
            
            /* Raise speed indicator bar position in mobile */
            .tracking-widget.bg-gradient-to-br.from-green-500 .space-y-1 .bg-green-900 {
                margin-top: 0.25rem !important;
            }
        }

        @media (max-width: 480px) {
            #map {
                height: 45vh;
                min-height: 300px;
            }
            
            .sidebar-container {
                max-height: 400px;
                -webkit-overflow-scrolling: touch;
            }
            
            /* Reduce padding on small screens */
            body > div.p-3 {
                padding: 0.5rem !important;
            }
            
            /* Ensure map container has proper height on very small screens */
            .xl\\:col-span-4 {
                height: -webkit-calc(100vh - 180px) !important;
                height: calc(100vh - 180px) !important;
                min-height: 350px !important;
                display: block !important;
            }
        }

        /* Date Range Picker Custom Styling */
        .daterangepicker {
            background: #1f2937 !important;
            border: 1px solid #4b5563 !important;
            color: #f9fafb !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4) !important;
            font-family: inherit !important;
            z-index: 9999 !important;
        }

        /* Header styling */
        .daterangepicker .drp-calendar {
            background: #1f2937 !important;
        }

        .daterangepicker .calendar-table {
            background: transparent !important;
            border: none !important;
        }

        /* Month/Year headers */
        .daterangepicker th.month {
            background: #374151 !important;
            color: #f9fafb !important;
            font-weight: 600 !important;
            border-radius: 8px 8px 0 0 !important;
            padding: 8px !important;
        }

        /* Day headers */
        .daterangepicker .calendar-table th {
            background: #4b5563 !important;
            color: #d1d5db !important;
            font-weight: 500 !important;
            font-size: 12px !important;
            padding: 6px !important;
            border: none !important;
        }

        /* Calendar cells */
        .daterangepicker .calendar-table td {
            background: transparent !important;
            color: #f9fafb !important;
            border: none !important;
            padding: 0 !important;
            font-size: 13px !important;
        }

        .daterangepicker .calendar-table td.available {
            background: transparent !important;
            color: #f9fafb !important;
            border-radius: 6px !important;
            margin: 1px !important;
            transition: all 0.2s ease !important;
        }

        .daterangepicker .calendar-table td.available:hover {
            background: #374151 !important;
            color: #ffffff !important;
            transform: scale(1.05) !important;
        }

        /* Today's date */
        .daterangepicker .calendar-table td.today {
            background: #065f46 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        /* Selected dates */
        .daterangepicker .calendar-table td.active {
            background: #3b82f6 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        .daterangepicker .calendar-table td.active:hover {
            background: #2563eb !important;
            color: #ffffff !important;
        }

        /* Start and end date styling */
        .daterangepicker .calendar-table td.start-date {
            background: #3b82f6 !important;
            color: #ffffff !important;
            border-radius: 6px 0 0 6px !important;
        }

        .daterangepicker .calendar-table td.end-date {
            background: #3b82f6 !important;
            color: #ffffff !important;
            border-radius: 0 6px 6px 0 !important;
        }

        .daterangepicker .calendar-table td.start-date.end-date {
            border-radius: 6px !important;
        }

        /* In-range dates */
        .daterangepicker .calendar-table td.in-range {
            background: rgba(59, 130, 246, 0.2) !important;
            color: #f9fafb !important;
            border-radius: 0 !important;
        }

        /* Off/disabled dates */
        .daterangepicker .calendar-table td.off {
            background: transparent !important;
            color: #6b7280 !important;
        }

        /* Quick ranges sidebar */
        .daterangepicker .ranges {
            background: #374151 !important;
            border-right: 1px solid #4b5563 !important;
            border-radius: 12px 0 0 12px !important;
        }

        .daterangepicker .ranges ul {
            list-style: none !important;
            margin: 0 !important;
            padding: 8px !important;
        }

        .daterangepicker .ranges li {
            background: transparent !important;
            color: #d1d5db !important;
            font-weight: 500 !important;
            font-size: 13px !important;
            padding: 8px 12px !important;
            border-radius: 6px !important;
            margin: 2px 0 !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }

        .daterangepicker .ranges li:hover {
            background: #4b5563 !important;
            color: #ffffff !important;
            transform: translateX(2px) !important;
        }

        .daterangepicker .ranges li.active {
            background: #3b82f6 !important;
            color: #ffffff !important;
            font-weight: 600 !important;
        }

        /* Action buttons */
        .daterangepicker .drp-buttons {
            background: #374151 !important;
            border-top: 1px solid #4b5563 !important;
            border-radius: 0 0 12px 12px !important;
            padding: 12px !important;
            text-align: right !important;
        }

        .daterangepicker .drp-buttons .btn {
            background: #6b7280 !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 6px !important;
            padding: 6px 16px !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            margin-left: 8px !important;
            transition: all 0.2s ease !important;
            cursor: pointer !important;
        }

        .daterangepicker .drp-buttons .btn.applyBtn {
            background: #3b82f6 !important;
        }

        .daterangepicker .drp-buttons .btn:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2) !important;
        }

        .daterangepicker .drp-buttons .btn.applyBtn:hover {
            background: #2563eb !important;
        }

        /* Input field styling */
        #daterange-picker {
            cursor: pointer !important;
            min-width: 200px !important;
            text-align: center !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            transition: all 0.2s ease !important;
        }

        #daterange-picker:hover {
            background: rgba(255, 255, 255, 0.1) !important;
        }

        /* Navigation arrows */
        .daterangepicker .prev, 
        .daterangepicker .next {
            background: #4b5563 !important;
            color: #f9fafb !important;
            border: none !important;
            border-radius: 4px !important;
            padding: 4px 8px !important;
            font-size: 12px !important;
            transition: all 0.2s ease !important;
        }

        .daterangepicker .prev:hover, 
        .daterangepicker .next:hover {
            background: #6b7280 !important;
            transform: scale(1.1) !important;
        }

        /* Mobile-specific date picker adjustments */
        @media (max-width: 768px) {
            .daterangepicker {
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                z-index: 10000 !important;
                max-width: 70vw !important;
                max-height: 60vh !important;
                overflow-y: auto !important;
            }
            
            .daterangepicker .calendar-table {
                font-size: 14px !important;
            }
            
            .daterangepicker .drp-buttons {
                padding: 8px !important;
                display: flex !important;
                justify-content: space-between !important;
            }
            
            .daterangepicker .btn {
                padding: 4px 12px !important;
                font-size: 11px !important;
                margin-left: 0 !important;
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-blue-50 to-indigo-100 min-h-screen">
    <!-- Enhanced Navigation Bar -->
    <nav class="nav-gradient text-white shadow-2xl relative">
        <div class="absolute inset-0 bg-black opacity-10"></div>
        <div class="container mx-auto px-4 lg:px-6 py-2 lg:py-3 relative z-10">
            <div class="flex justify-between items-center">
                <div class="flex items-center">
                    <div class="icon-container p-1.5 lg:p-3 rounded-xl mr-2 lg:mr-4 floating">
                        <i class="fas fa-truck-loading text-sm lg:text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-base lg:text-2xl font-bold bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">FTS</h1>
                        <p class="text-blue-100 text-xs font-medium hidden lg:block">Forklift Tracking System</p>
                    </div>
                </div>
                
                <!-- Desktop Navigation -->
                <div class="hidden lg:flex items-center space-x-6">
                    <a href="{{ route('forklift.tracking') }}"
                    class="bg-gradient-to-br from-blue-400 text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:from-blue-500 hover:scale-105 shadow-md">
                        <i class="fas fa-map-marker-alt mr-2"></i>
                        <span class="font-medium">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}"
                    class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-warehouse mr-2"></i>
                        <span class="font-medium">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}"
                    class="text-white flex items-center px-4 py-2 rounded-xl transition-all duration-300 hover:bg-gradient-to-br hover:from-blue-500 hover:to-indigo-600">
                        <i class="fas fa-chart-bar mr-2"></i>
                        <span class="font-medium">Forklift Status</span>
                    </a>
                </div>
                
                <!-- Mobile Navigation -->
                <div class="lg:hidden flex items-center space-x-2">
                    <!-- Hamburger Menu Button -->
                    <button id="mobile-menu-btn" class="icon-container p-1.5 rounded-xl hover:bg-white hover:bg-opacity-10 transition-all duration-300">
                        <i class="fas fa-bars text-sm"></i>
                    </button>
                    
                    <!-- User Menu -->
                    <div class="icon-container px-2 py-1.5 rounded-xl">
                        <i class="fas fa-user-circle text-sm"></i>
                    </div>
                </div>
                
                <!-- Desktop User Menu -->
                <div class="hidden lg:flex icon-container px-3 py-2 rounded-xl">
                    <span class="hidden lg:inline mr-3 font-medium">Admin User</span>
                    <i class="fas fa-user-circle text-xl lg:text-2xl"></i>
                </div>
            </div>
            
            <!-- Mobile Menu Dropdown -->
            <div id="mobile-menu" class="lg:hidden hidden mt-2 bg-white bg-opacity-95 backdrop-filter backdrop-blur-lg rounded-xl shadow-xl border border-white border-opacity-20 overflow-hidden">
                <div class="py-1">
                    <a href="{{ route('forklift.tracking') }}" class="flex items-center px-3 py-2 text-gray-800 hover:bg-blue-50 transition-colors duration-200">
                        <i class="fas fa-map-marker-alt mr-2 text-blue-600 text-sm"></i>
                        <span class="font-medium text-sm">GPS Tracking</span>
                    </a>
                    <a href="{{ route('warehouse.areas') }}" class="flex items-center px-3 py-2 text-gray-800 hover:bg-blue-50 transition-colors duration-200">
                        <i class="fas fa-warehouse mr-2 text-blue-600 text-sm"></i>
                        <span class="font-medium text-sm">Warehouse Areas</span>
                    </a>
                    <a href="{{ route('fleet.status') }}" class="flex items-center px-3 py-2 text-gray-800 hover:bg-blue-50 transition-colors duration-200">
                        <i class="fas fa-chart-bar mr-2 text-blue-600 text-sm"></i>
                        <span class="font-medium text-sm">Fleet Status</span>
                    </a>
                    <div class="border-t border-gray-200 mt-1 pt-1 px-3">
                        <div class="flex items-center py-1.5 text-gray-600">
                            <i class="fas fa-user-circle mr-2 text-gray-500 text-sm"></i>
                            <span class="font-medium text-sm">Admin User</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="p-3 lg:p-4" style="height: -webkit-calc(100vh - 95px); height: calc(100vh - 95px); overflow-y: auto; overflow-x: hidden; -webkit-overflow-scrolling: touch;">
        <!-- Mobile responsiveness styles -->
        <style>
            @media (max-width: 768px) {
                .p-3.lg\:p-4 {
                    overflow-y: auto !important;
                    overflow-x: hidden;
                    -webkit-overflow-scrolling: touch;
                    height: -webkit-calc(100vh - 80px) !important;
                    height: calc(100vh - 80px) !important;
                }
                
                /* Force map container to be visible on mobile */
                .xl\:col-span-4 {
                    display: block !important;
                    height: -webkit-calc(100vh - 200px) !important;
                    height: calc(100vh - 200px) !important;
                    min-height: 400px !important;
                    position: relative !important;
                }
                
                .map-container {
                    height: 100% !important;
                    min-height: 400px !important;
                    position: relative !important;
                }
                
                #map {
                    height: 100% !important;
                    min-height: 400px !important;
                    width: 100% !important;
                }
            }
            
            /* Safari/Mac compatibility fixes */
            @media (min-width: 769px) and (max-width: 1440px) {
                .sidebar-container {
                    max-height: -webkit-calc(100vh - 220px);
                    max-height: calc(100vh - 220px);
                }
            }
        </style>
        <!-- Compact Page Header -->
        <div class="mb-2 lg:mb-4 header-gradient rounded-lg lg:rounded-xl p-2 lg:p-4 text-white relative">
            <div class="relative z-10">
                <div class="flex flex-col gap-2 lg:gap-2">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-1 lg:gap-2">
                        <div>
                            <h1 class="text-sm lg:text-2xl font-bold mb-0.5 lg:mb-1 bg-gradient-to-r from-white to-blue-100 bg-clip-text text-transparent">
                                Dashboard Monitoring
                            </h1>
                            <p class="text-sm text-blue-100 hidden lg:block">CV. Atlas Digital Cipta Teknologi</p>
                        </div>
                        <div class="flex flex-col sm:flex-row lg:flex-row items-start sm:items-center lg:items-center space-y-1 sm:space-y-0 sm:space-x-2 lg:space-x-4 gap-1 lg:gap-2">
                            <!-- Forklift Unit Selector -->
                            <div class="stats-card px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md w-full sm:w-auto">
                                <div class="flex items-center text-sm">
                                    <i class="fas fa-truck-loading mr-2 text-blue-200 text-base"></i>
                                    <select id="forklift-selector" class="bg-transparent text-white font-medium border-none outline-none cursor-pointer text-sm w-full sm:w-auto" onchange="changeForklift(this.value)">
                                        <option value="" class="bg-gray-800 text-white">Loading...</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Warehouse Filter Select -->
                            <div class="stats-card px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md w-full sm:w-auto">
                                <div class="flex items-center text-sm">
                                    <i class="fas fa-warehouse mr-2 text-blue-200 text-base"></i>
                                    <select id="warehouse-filter" class="bg-transparent text-white font-medium border-none outline-none cursor-pointer text-sm w-full sm:w-auto">
                                        <option value="all" class="bg-gray-800 text-white">All Warehouses</option>
                                        @foreach($warehouseAreas as $area)
                                            <option value="{{ $area->name }}" class="bg-gray-800 text-white">{{ $area->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Date Range Filter -->
                            <div class="stats-card px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md w-full sm:w-auto">
                                <div class="flex items-center text-sm">
                                    <i class="fas fa-calendar-alt mr-2 text-blue-200 text-base"></i>
                                    <input type="text" id="daterange-picker" class="bg-transparent text-white font-medium border-none outline-none text-sm cursor-pointer w-full sm:w-auto"
                                           value="{{ date('m/d/Y') }} - {{ date('m/d/Y') }}" title="Select Date Range" readonly>
                                </div>
                            </div>

                            <!-- Apply Filter Button -->
                            <div class="stats-card px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md hover:bg-opacity-80 cursor-pointer transition-all w-full sm:w-auto"
                                 onclick="applyDateFilter()" id="apply-filter-btn">
                                <div class="flex items-center justify-center text-sm">
                                    <i class="fas fa-search mr-2 text-blue-200 text-base"></i>
                                    <span class="font-medium">Apply Filter</span>
                                </div>
                            </div>

                            <!-- Reset to Live View Button (hidden by default) -->
                            <div class="px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md hover:bg-opacity-80 cursor-pointer transition-all bg-orange-500 bg-opacity-70 w-full sm:w-auto"
                                 onclick="resetFilter()" id="reset-filter-btn" style="display: none;">
                                <div class="flex items-center justify-center text-sm">
                                    <i class="fas fa-undo mr-2 text-white text-base"></i>
                                    <span class="font-medium text-white">Live View</span>
                                </div>
                            </div>

                            <div class="stats-card px-2 py-1.5 sm:px-3 sm:py-2 lg:px-4 lg:py-2.5 rounded-md w-full sm:w-auto">
                                <div class="flex items-center justify-center text-sm">
                                    <i class="fas fa-clock mr-2 text-blue-200 text-base"></i>
                                    <span id="current-time" class="font-medium">{{ date('H:i:s') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Dashboard Layout -->
        <div class="grid grid-cols-1 xl:grid-cols-5 gap-2 lg:gap-3">
            <!-- Vertical Sidebar - One by One Layout -->
            <div class="xl:col-span-1">
                <div class="sidebar-container space-y-2">
                    <!-- Active Forklift Widget -->
                    <div class="tracking-widget bg-white bg-opacity-90 rounded-lg shadow-lg p-2 compact-widget">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="widget-icon bg-blue-100 text-blue-600 mr-2">
                                    <i class="fas fa-truck-loading text-sm"></i>
                                </div>
                                <h3 class="text-sm font-bold text-gray-800">Forklift Unit</h3>
                            </div>
                            <div id="forklift-status-indicator" class="w-2 h-2 bg-red-500 rounded-full"></div>
                        </div>
                        <div class="space-y-1 flex-grow flex flex-col justify-center">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600 text-xs font-medium">ID</span>
                                <span id="active-forklift-id" class="text-xs font-bold text-blue-600 bg-blue-50 px-1 py-0.5 rounded">No Data</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600 text-xs font-medium">Operator</span>
                                <span id="active-forklift-operator" class="text-xs font-semibold text-gray-800">No Data</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600 text-xs font-medium">Area</span>
                                <span id="active-forklift-area" class="text-xs font-semibold text-green-600 bg-green-50 px-1 py-0.5 rounded">No Data</span>
                            </div>
                        </div>
                    </div>

                    <!-- Speed Monitor Widget -->
                    <div class="tracking-widget bg-gradient-to-br from-green-500 to-green-600 text-white rounded-lg shadow-lg p-2 compact-widget">
                        <div class="flex items-center">
                            <div class="widget-icon bg-green-400 bg-opacity-20 text-white mr-2">
                                <i class="fas fa-tachometer-alt text-sm"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold">Speed</h3>
                                <span id="speed-mode-indicator" class="text-xs opacity-80">Live</span>
                            </div>
                        </div>
                        <div class="space-y-1 flex-grow flex flex-col justify-center">
                            <div class="flex justify-between items-center">
                                <span class="text-green-100 text-xs">Current</span>
                                <span id="current-speed" class="text-sm font-bold text-yellow-200">0.0 km/h</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-green-100 text-xs">Average</span>
                                <span id="avg-speed" class="text-xs font-bold">0.0 km/h</span>
                            </div>
                            <div class="w-full bg-green-900 bg-opacity-40 rounded-full h-2 mt-2 shadow-inner">
                                <div id="speed-indicator" class="speed-bar rounded-full h-2" style="width: 0%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Area Info Widget -->
                    <div class="tracking-widget bg-gradient-to-br from-purple-500 to-purple-600 text-white rounded-lg shadow-lg p-2 compact-widget">
                        <div class="flex items-center">
                            <div class="widget-icon bg-purple-400 bg-opacity-30 text-white mr-2">
                                <i class="fas fa-map-marker-alt text-sm"></i>
                            </div>
                            <h3 class="text-sm font-bold">Area Info</h3>
                        </div>
                        <div class="space-y-1 flex-grow flex flex-col justify-center">
                            <div class="flex justify-between items-center">
                                <span class="text-purple-100 text-xs">Name</span>
                                <span id="current-area-name" class="text-xs font-semibold">Warehouse A</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-purple-100 text-xs">Time Journey</span>
                                <span id="time-in-area" class="text-xs font-bold text-yellow-200">00:12:45</span>
                            </div>
                            <div class="flex justify-between items-center" title="Total GPS location records from database">
                                <span class="text-purple-100 text-xs">GPS Records</span>
                                <span id="journey-points" class="text-xs font-bold text-yellow-200">0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Total Stops Widget -->
                    <div class="tracking-widget bg-gradient-to-br from-orange-500 to-orange-600 text-white rounded-lg shadow-lg p-2 compact-widget">
                        <div class="flex items-center">
                            <div class="widget-icon bg-orange-400 bg-opacity-40 text-white mr-2">
                                <i class="fas fa-stop-circle text-sm"></i>
                            </div>
                            <h3 class="text-sm font-bold">Total Stops</h3>
                        </div>
                        <div class="space-y-1 flex-grow flex flex-col justify-center">
                            <div class="flex justify-between items-center">
                                <span class="text-orange-100 text-xs">Today</span>
                                <span id="sidebar-total-stops" class="text-sm font-bold text-yellow-200">0</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-orange-100 text-xs">Duration</span>
                                <span id="stops-duration" class="text-xs font-semibold">0h</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Main Map Area -->
            <div class="xl:col-span-4">
                <div class="bg-white bg-opacity-95 rounded-lg lg:rounded-xl shadow-xl overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 p-2 lg:p-3 border-b border-gray-200">
                        <div class="flex flex-col lg:flex-row lg:items-center gap-2">
                            <!-- Left Section: Map Title -->
                            <div class="flex items-center gap-2">
                                <div class="bg-blue-100 p-1.5 lg:p-2 rounded-lg -mt-6">
                                    <i class="fas fa-satellite text-blue-600 text-xl lg:text-2xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-base lg:text-lg font-bold text-gray-900">Live Tracking</h3>
                                    <p class="text-sm lg:text-base text-gray-600 hidden sm:block">Real-time forklift monitoring</p>
                                    <div class="flex items-center space-x-1 lg:space-x-3 mt-1">
                                        <div class="flex items-center stats-card px-1 py-0.5 rounded-md">
                                            <div class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1 animate-pulse"></div>
                                            <span class="text-xs font-medium text-gray-700">Active</span>
                                        </div>
                                        <div class="flex items-center stats-card px-1 py-0.5 rounded-md">
                                            <div class="w-1.5 h-1.5 bg-yellow-500 rounded-full mr-1 animate-pulse"></div>
                                            <span class="text-xs font-medium text-gray-700">Idle</span>
                                        </div>
                                        <div class="flex items-center stats-card px-1 py-0.5 rounded-md">
                                            <div class="w-1.5 h-1.5 bg-red-500 rounded-full mr-1"></div>
                                            <span class="text-xs font-medium text-gray-700">Offline</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Center Section: Stats Bar -->
                            <div class="flex-1 flex justify-center lg:justify-center">
                                <div id="map-stats-bar-container" class="map-stats-bar-container">
                                    <div class="map-stats-bar">
                                        <!-- Last GPS Update Card -->
                                        <div class="map-stats-item">
                                            <div class="stat-icon bg-yellow-100 text-yellow-600">
                                                <i class="fas fa-satellite-dish text-sm animate-pulse"></i>
                                            </div>
                                            <div class="stat-content">
                                                <div id="last-gps-update-header" class="stat-value text-yellow-600 text-sm">Just now</div>
                                                <div class="stat-label text-yellow-700 text-xs">Last GPS Update</div>
                                            </div>
                                        </div>

                                        <!-- Online Forklifts Card -->
                                        <div class="map-stats-item">
                                            <div class="stat-icon bg-blue-100 text-blue-600">
                                                <i class="fas fa-truck-loading text-sm"></i>
                                            </div>
                                            <div class="stat-content">
                                                <div id="active-forklifts" class="stat-value text-blue-600 text-sm">0</div>
                                                <div class="stat-label text-blue-700 text-xs">Online Forklifts</div>
                                            </div>
                                        </div>

                                        <!-- Warehouse Areas Card -->
                                        <div class="map-stats-item">
                                            <div class="stat-icon bg-orange-100 text-orange-600">
                                                <i class="fas fa-warehouse text-sm"></i>
                                            </div>
                                            <div class="stat-content">
                                                <div id="warehouse-areas" class="stat-value text-orange-600 text-sm">0</div>
                                                <div class="stat-label text-orange-700 text-xs">Warehouse Areas</div>
                                            </div>
                                        </div>

                                        <!-- Operation Time Card -->
                                        <div class="map-stats-item">
                                            <div class="stat-icon bg-purple-100 text-purple-600">
                                                <i class="fas fa-clock text-sm"></i>
                                            </div>
                                            <div class="stat-content">
                                                <div id="operation-hours" class="stat-value text-purple-600 text-sm">0h</div>
                                                <div class="stat-label text-purple-700 text-xs">Operation Time</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Section: Status Indicators -->
                            
                        </div>
                    </div>
                    <div class="map-container" style="position: relative;">
                        <div id="map"></div>
                        
                        <!-- Day Selector for Multi-Day View (Dropdown) -->
                        <div id="day-selector-container" class="segment-selector-container" style="display: none;">
                            <label for="day-selector" style="font-weight: 600; color: #1f2937; font-size: 12px; margin-bottom: 4px; display: block;">
                                📅 Select Day
                            </label>
                            <select id="day-selector" class="segment-selector" onchange="onDayChange(this.value)">
                                <option value="">-- View All Days --</option>
                            </select>
                            <div id="day-info" class="segment-info" style="margin-top: 6px; font-size: 11px; color: #6b7280;">
                                <!-- Day info will be displayed here -->
                            </div>
                        </div>
                        
                        <!-- Segment Selector (Dropdown) -->
                        <div id="segment-selector-container" class="segment-selector-container" style="display: none;">
                            <label for="segment-selector" style="font-weight: 600; color: #1f2937; font-size: 12px; margin-bottom: 4px; display: block;">
                                📍 Journey Segments
                            </label>
                            <select id="segment-selector" class="segment-selector" onchange="onSegmentChange(this.value)">
                                <option value="">-- Select Segment to View --</option>
                            </select>
                            <div id="segment-info" class="segment-info" style="margin-top: 6px; font-size: 11px; color: #6b7280;">
                                <!-- Segment info will be displayed here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables for forklift tracking
        let map;
        let forkliftMarkers = {};
        let forkliftData = {};
        let forkliftPaths = {}; // Store polylines for each forklift
        let warehouseLayer;
        let trackingInterval;
        let activeForkliftId = 'FL-001';
        const forkliftAreaCache = {};
        let selectedWarehouseId = ''; // Filter variable
        let filteredTrackingData = null; // Store filtered tracking data
        let currentSelectedArea = null; // Store current selected area data
        let isFilterActive = false; // Track if filter is active to stop auto-updates
        let availableForklifts = []; // Store list of available forklifts
        
        // Request throttling to prevent duplicate API calls
        let pendingRequests = {
            stats: null,
            positions: null,
            overview: null
        };
        let lastRequestTime = {
            stats: 0,
            positions: 0,
            overview: 0
        };
        const REQUEST_THROTTLE_MS = 2000; // Minimum 2 seconds between same requests
        
        // Speed tracking variables
        let realTimeSpeed = {
            current: 0,
            average: 0,
            lastUpdate: null
        };
        let filteredSpeed = {
            current: 0,
            average: 0
        };
        
        // Average speed cache to prevent flickering
        let averageSpeedCache = {
            value: 0,
            timestamp: null,
            isStable: false
        };
        
        // Function to update average speed with stability check
        function updateAverageSpeed(newAvgSpeed) {
            const now = new Date();
            const threshold = 0.1; // Only update if difference > 0.1 km/h
            
            // If this is the first update or significant change
            if (!averageSpeedCache.timestamp || 
                Math.abs(newAvgSpeed - averageSpeedCache.value) > threshold ||
                (now - averageSpeedCache.timestamp) > 30000) { // Force update every 30 seconds
                
                averageSpeedCache.value = newAvgSpeed;
                averageSpeedCache.timestamp = now;
                averageSpeedCache.isStable = true;
                
                // Update display
                const avgSpeedElement = document.getElementById('avg-speed');
                if (avgSpeedElement) {
                    avgSpeedElement.textContent = `${newAvgSpeed.toFixed(1)} km/h`;
                }
                
                console.log(`📊 Average speed updated: ${newAvgSpeed.toFixed(1)} km/h`);
                return true;
            }
            
            console.log(`📊 Average speed stable, not updating: ${newAvgSpeed.toFixed(1)} km/h (cached: ${averageSpeedCache.value.toFixed(1)})`);
            return false;
        }

         // Map control variables
        let isFullscreen = false;
        let userLocationMarker = null;
        let currentMapLayer = 'satellite';
        let baseLayers = {};
        
        // Initialize the map
        function initializeMap() {
            // Center the map on GPS area (Jogja/Solo region) - will auto-center to forklift when loaded
            map = L.map('map', {
                zoomControl: false,
                attributionControl: false // Remove attribution control
            }).setView([-6.99204, 110.3675], 15); // GPS coordinates from API

            initializeBaseLayers();
            baseLayers.satellite.addTo(map);
            addCustomControls();

            // Load warehouse list for filter dropdown
            loadWarehouseList();

            // Load in proper order: areas first, then forklifts, then start updates
            loadWarehouseAreas().then(() => {
                return initializeForkliftTracking();
            }).then(() => {
                // Auto-center to forklift with GPS data after 2 seconds
                setTimeout(() => {
                    centerOnActiveForklift();
                }, 2000);
                
                // Load initial stats for active forklift
                loadForkliftStats(activeForkliftId);
                startRealTimeUpdates();
                loadDashboardStats();
            }).catch(error => {
                console.error('Error during initialization:', error);
                // Continue with initialization even if warehouse areas fail
                initializeForkliftTracking().then(() => {
                    // Auto-center to forklift with GPS data after 2 seconds
                    setTimeout(() => {
                        centerOnActiveForklift();
                    }, 2000);
                    
                    loadForkliftStats(activeForkliftId);
                    startRealTimeUpdates();
                    loadDashboardStats();
                });
            });

            // Add resize handler for mobile responsiveness
            window.addEventListener('resize', function() {
                setTimeout(() => {
                    if (map) {
                        map.invalidateSize();
                        console.log('🗺️ Map resized due to window resize');
                    }
                }, 100);
            });

            // Force resize on orientation change (mobile)
            window.addEventListener('orientationchange', function() {
                setTimeout(() => {
                    if (map) {
                        map.invalidateSize();
                        console.log('📱 Map resized due to orientation change');
                    }
                }, 500);
            });

            // Force initial resize for mobile devices
            setTimeout(() => {
                if (map) {
                    map.invalidateSize();
                    console.log('📱 Initial mobile map resize completed');
                }
            }, 500);
        }

        async function loadWarehouseAreas() {
            try {
                console.log("Loading warehouse areas...");
                const response = await fetch('/warehouse/areas/geojson');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                console.log("Warehouse areas data:", data);

                // Hapus layer lama jika ada
                if (warehouseLayer) {
                    map.removeLayer(warehouseLayer);
                }

                // Check if data is a FeatureCollection or array
                let features = [];
                if (data.type === 'FeatureCollection') {
                    features = data.features;
                } else if (Array.isArray(data)) {
                    features = data;
                } else {
                    features = [data];
                }

                // Tambahkan layer baru
                warehouseLayer = L.geoJSON({
                    type: 'FeatureCollection',
                    features: features
                }, {
                    style: function(feature) {
                        // Enhanced styling for better visibility
                        return {
                            fillColor: feature.properties.color || '#9C27B0',
                            weight: 2,
                            opacity: 0.8,
                            color: feature.properties.color || '#9C27B0',
                            fillOpacity: 0.25,
                            dashArray: '5, 5'
                        };
                    },
                    onEachFeature: function(feature, layer) {
                        // Enhanced popup with better styling
                        layer.bindPopup(`
                            <div class="p-3 min-w-48">
                                <div class="flex items-center mb-2">
                                    <div class="w-4 h-4 rounded-full mr-2" style="background-color: ${feature.properties.color || '#9C27B0'}"></div>
                                    <h3 class="font-bold text-lg text-gray-800">${feature.properties.name}</h3>
                                </div>
                                <div class="space-y-1 text-xs">
                                    <div class="flex items-center">
                                        <i class="fas fa-tag w-4 text-gray-500 mr-2"></i>
                                        <span class="text-gray-600">Type: <span class="font-medium">${feature.properties.type}</span></span>
                                    </div>
                                </div>
                            </div>
                        `, {
                            maxWidth: 250,
                            className: 'custom-popup'
                        });
                        
                        // Enhanced hover effects
                        layer.on('mouseover', function(e) {
                            this.setStyle({
                                fillOpacity: 0.4,
                                weight: 3
                            });
                        });
                        
                        layer.on('mouseout', function(e) {
                            this.setStyle({
                                fillOpacity: 0.25,
                                weight: 2
                            });
                        });
                        
                        // Log untuk debugging
                        console.log(`Added area: ${feature.properties.name}`);
                    }
                }).addTo(map);
                
                // Ensure warehouse areas are visible
                if (warehouseLayer) {
                    // Bring warehouse layer to back so paths and markers show on top
                    warehouseLayer.bringToBack();
                    console.log('Warehouse layer added successfully');
                }
                
            } catch (error) {
                console.error('Error loading warehouse areas:', error);
            }
        }

        async function loadWarehouseList() {
            try {
                console.log("Loading warehouse list for filter...");
                const response = await fetch('/forklift/warehouses');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const warehouses = await response.json();
                console.log("Warehouses loaded:", warehouses);
                
                const warehouseSelect = document.getElementById('warehouse-filter');
                if (!warehouseSelect) {
                    console.error('Warehouse filter select element not found!');
                    return;
                }
                
                // Clear existing options except "All Warehouses"
                warehouseSelect.innerHTML = '<option value="all" class="bg-gray-800 text-white">All Warehouses</option>';
                
                // Add warehouse options
                warehouses.forEach(warehouse => {
                    const option = document.createElement('option');
                    option.value = warehouse.name; // Use name as value for filtering
                    option.textContent = warehouse.name;
                    option.className = 'bg-gray-800 text-white';
                    warehouseSelect.appendChild(option);
                });
                
                console.log(`Added ${warehouses.length} warehouse options to dropdown`);
                
                // Add event listener for filter changes (just log, don't auto-apply)
                warehouseSelect.addEventListener('change', function() {
                    const selectedWarehouseName = this.value;
                    console.log(`🔄 Warehouse filter changed to: ${selectedWarehouseName} (manual apply required)`);
                });
                
                console.log('Warehouse filter dropdown setup complete');
                
            } catch (error) {
                console.error('Error loading warehouse list:', error);
            }
        }

        // Initialize date range picker
        function initializeDateRangePicker() {
            $('#daterange-picker').daterangepicker({
                startDate: moment(),
                endDate: moment(),
                maxSpan: {
                    days: 7
                },
                ranges: {
                   'Today': [moment(), moment()],
                   'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                   'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                   'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                   'This Month': [moment().startOf('month'), moment().endOf('month')],
                   'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                },
                locale: {
                    format: 'DD/MM/YYYY'
                },
                showDropdowns: true,
                showWeekNumbers: true,
                timePicker: false,
                autoApply: false,
                alwaysShowCalendars: true,
                // Mobile-friendly configuration
                opens: window.innerWidth <= 768 ? 'center' : 'left', // Open center on mobile, left on desktop
                parentEl: document.body, // Attach to body to avoid clipping
                drops: 'down' // Always drop down
            });

            // Event listener for date range changes with validation
            $('#daterange-picker').on('apply.daterangepicker', function(ev, picker) {
                const startDate = picker.startDate;
                const endDate = picker.endDate;
                const daysDifference = endDate.diff(startDate, 'days');

                // Validate maximum 7 days
                if (daysDifference > 7) {
                    alert('⚠️ Rentang tanggal maksimal adalah 7 hari. Silakan pilih rentang tanggal yang lebih pendek.');
                    // Reset to today
                    picker.setStartDate(moment());
                    picker.setEndDate(moment());
                    $('#daterange-picker').val(moment().format('DD/MM/YYYY') + ' - ' + moment().format('DD/MM/YYYY'));
                    return;
                }

                console.log('📅 Date range selected:', picker.startDate.format('YYYY-MM-DD'), 'to', picker.endDate.format('YYYY-MM-DD'));
            });

            // Prevent selecting dates that would exceed 7 days
            $('#daterange-picker').on('show.daterangepicker', function(ev, picker) {
                // Add validation on date selection
                picker.container.find('.calendar-table td.available').on('click', function() {
                    setTimeout(function() {
                        const startDate = picker.startDate;
                        const endDate = picker.endDate;
                        if (startDate && endDate) {
                            const daysDifference = endDate.diff(startDate, 'days');
                            if (daysDifference > 7) {
                                alert('⚠️ Rentang tanggal maksimal adalah 7 hari. Silakan pilih rentang tanggal yang lebih pendek.');
                                // Reset selection
                                picker.setStartDate(moment());
                                picker.setEndDate(moment());
                            }
                        }
                    }, 100);
                });
            });

            // Handle window resize to update date picker positioning
            window.addEventListener('resize', function() {
                const picker = $('#daterange-picker').data('daterangepicker');
                if (picker) {
                    // Update the opens direction based on screen width
                    picker.opens = window.innerWidth <= 768 ? 'center' : 'left';
                    console.log('📱 Date picker positioning updated for screen width:', window.innerWidth);
                }
            });

            // Ensure touch events work properly on mobile
            $('#daterange-picker').on('touchstart', function(e) {
                // Prevent default touch behavior that might interfere
                e.stopPropagation();
            });
        }

        // Apply date and warehouse filter
        async function applyDateFilter() {
            const warehouseName = document.getElementById('warehouse-filter').value;
            const dateRangePicker = $('#daterange-picker').data('daterangepicker');
            
            let startDate = null;
            let endDate = null;
            
            if (dateRangePicker) {
                startDate = dateRangePicker.startDate.format('YYYY-MM-DD');
                endDate = dateRangePicker.endDate.format('YYYY-MM-DD');
            }
            
            await applyWarehouseFilter(warehouseName, startDate, endDate);
        }

        async function applyWarehouseFilter(warehouseName, startDate = null, endDate = null, showSelectors = true) {
            try {
                console.log(`🔍 Applying filters - Warehouse: ${warehouseName}, Date Range: ${startDate} to ${endDate}, Show Selectors: ${showSelectors}`);
                
                // Stop auto-updates when filter is applied (except for live view)
                const isLiveView = warehouseName === 'all' && !startDate && !endDate;
                if (!isLiveView) {
                    isFilterActive = true;
                    console.log('🛑 Auto-update stopped - filter applied');
                } else {
                    isFilterActive = false;
                    console.log('✅ Live view - auto-update remains active');
                }
                
                // Show loading state
                showLoadingState(true);
                
                // Clear cache first to ensure fresh data
                await clearTrackingCache(warehouseName, startDate, endDate);
                
                // Build query parameters
                let queryParams = [`warehouse=${warehouseName}`];
                if (startDate) queryParams.push(`start_date=${startDate}`);
                if (endDate) queryParams.push(`end_date=${endDate}`);
                
                const queryString = queryParams.join('&');
                
                // Add timestamp to prevent browser caching
                const timestamp = new Date().getTime();
                
                // Fetch filtered tracking data with cache busting
                const response = await fetch(`/forklift/tracking/filtered?${queryString}&_t=${timestamp}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                filteredTrackingData = await response.json();
                console.log('📊 Filtered tracking data received (fresh):', filteredTrackingData);
                console.log('🏢 Warehouse filter in response:', filteredTrackingData.warehouse_filter);
                console.log('📈 Speed data in response:', filteredTrackingData.speed);
                console.log('📋 Area info in response:', filteredTrackingData.area_info);
                
                // Update map and widgets with filtered data
                updateMapWithFilteredData(filteredTrackingData, showSelectors);
                updateWidgetsWithFilteredData(filteredTrackingData);
                
                // Update button visibility
                updateFilterButtons();
                
                // Explicitly update stats bar visibility
                updateStatsBarVisibility();
                
                // Hide loading state
                showLoadingState(false);
                
            } catch (error) {
                console.error('❌ Error applying filters:', error);
                
                // Reset filter status if error occurs
                isFilterActive = false;
                console.log('🔄 Auto-update resumed due to error');
                
                // Update button visibility
                updateFilterButtons();
                
                showLoadingState(false);
                
                // Show error message to user
                alert('Error loading filtered data. Please try again.');
            }
        }

        // Function to change active forklift
        function changeForklift(forkliftId) {
            if (!forkliftId || forkliftId === activeForkliftId) {
                return;
            }
            
            console.log(`🔄 Changing forklift from ${activeForkliftId} to ${forkliftId}`);
            
            // Remove highlight from previous active forklift
            if (forkliftMarkers[activeForkliftId]) {
                updateForkliftMarkerIcon(activeForkliftId, false);
            }
            
            // Set new active forklift
            activeForkliftId = forkliftId;
            
            // Highlight new active forklift
            if (forkliftMarkers[activeForkliftId]) {
                updateForkliftMarkerIcon(activeForkliftId, true);
            }
            
            // Update sidebar info immediately
            const currentForkliftData = forkliftData[forkliftId];
            if (currentForkliftData) {
                updateActiveForkliftInfo(currentForkliftData);
                loadForkliftStats(forkliftId);
            }
            
            // Center map on new active forklift
            centerOnActiveForklift();
            
            // If in live mode, load today's path for new forklift
            if (!isFilterActive) {
                loadForkliftPath(forkliftId);
            }
            
            console.log(`✅ Active forklift changed to: ${activeForkliftId}`);
        }
        
        // Function to populate forklift selector dropdown
        function populateForkliftSelector() {
            const selector = document.getElementById('forklift-selector');
            if (!selector) return;
            
            // Clear existing options
            selector.innerHTML = '';
            
            // Get list of forklifts from forkliftData
            const forklifts = Object.keys(forkliftData).sort();
            
            if (forklifts.length === 0) {
                selector.innerHTML = '<option value="" class="bg-gray-800 text-white">No Forklifts Available</option>';
                return;
            }
            
            // Add forklift options
            forklifts.forEach(forkliftId => {
                const option = document.createElement('option');
                option.value = forkliftId;
                option.textContent = forkliftId;
                option.className = 'bg-gray-800 text-white';
                
                // Mark active forklift as selected
                if (forkliftId === activeForkliftId) {
                    option.selected = true;
                }
                
                selector.appendChild(option);
            });
            
            console.log(`✅ Forklift selector populated with ${forklifts.length} units`);
        }
        
        // Function to reset filter and resume real-time updates
        async function resetFilter() {
            console.log('🔄 Resetting filter - resuming real-time updates');
            
            // Reset filter status
            isFilterActive = false;
            filteredTrackingData = null;
            selectedWarehouseId = ''; // Reset warehouse filter variable
            
            // Reset speed tracking to live mode
            resetSpeedToLiveMode();
            
            // Clear filtered data from map
            clearAllPaths();
            if (currentSelectedArea && window.selectedAreaLayer && map.hasLayer(window.selectedAreaLayer)) {
                map.removeLayer(window.selectedAreaLayer);
                window.selectedAreaLayer = null;
            }
            currentSelectedArea = null;
            
            // Clear any cached data
            const todayStr = new Date().toISOString().split('T')[0];
            clearTrackingCache('all', todayStr, todayStr);
            
            // Reset form to default values (TODAY only)
            document.getElementById('warehouse-filter').value = 'all';
            
            // Reset date range picker to today
            const todayMoment = moment();
            $('#daterange-picker').data('daterangepicker').setStartDate(todayMoment);
            $('#daterange-picker').data('daterangepicker').setEndDate(todayMoment);
            $('#daterange-picker').val(todayMoment.format('DD/MM/YYYY') + ' - ' + todayMoment.format('DD/MM/YYYY'));
            
            // Update button visibility
            updateFilterButtons();
            
            // Explicitly update stats bar visibility
            updateStatsBarVisibility();
            
            // Force immediate refresh of today's data
            console.log('🔄 Force refreshing live data...');
            await updateForkliftPositions();
            await loadDashboardStats();
            
            // Load today's tracking data to show polyline, but without showing selectors
            await applyWarehouseFilter('all', null, null, false);
            
            // Resume real-time updates after immediate refresh
            startRealTimeUpdates();
            
            console.log('✅ Filter reset complete - live view active with fresh data');
        }
        
        // Function to reset speed display to live mode
        function resetSpeedToLiveMode() {
            console.log('🔄 Resetting speed display to live mode');
            
            // Reset speed mode indicator
            const speedModeIndicator = document.getElementById('speed-mode-indicator');
            if (speedModeIndicator) {
                speedModeIndicator.textContent = 'Live';
                speedModeIndicator.style.color = '#22c55e'; // Bright green for live mode
                speedModeIndicator.style.fontWeight = 'bold'; // Make text bold
                speedModeIndicator.style.opacity = '1'; // Full opacity
            }
            
            // Update with most recent real-time data if available
            if (realTimeSpeed.current !== undefined && realTimeSpeed.average !== undefined) {
                const currentSpeedElement = document.getElementById('current-speed');
                
                if (currentSpeedElement) {
                    currentSpeedElement.textContent = `${realTimeSpeed.current.toFixed(1)} km/h`;
                }
                
                // Use stable average speed update
                updateAverageSpeed(realTimeSpeed.average);
                
                // Update speed indicator
                const speedIndicatorElement = document.getElementById('speed-indicator');
                if (speedIndicatorElement) {
                    const speedPercent = Math.min((realTimeSpeed.current / 20) * 100, 100);
                    speedIndicatorElement.style.width = `${speedPercent}%`;
                }
            }
            
            console.log('✅ Speed display reset to live mode');
        }

        // Function to update button visibility based on filter status
        function updateFilterButtons() {
            const applyBtn = document.getElementById('apply-filter-btn');
            const resetBtn = document.getElementById('reset-filter-btn');
            
            if (isFilterActive) {
                // Hide apply button, show reset button
                if (applyBtn) applyBtn.style.display = 'none';
                if (resetBtn) resetBtn.style.display = 'block';
            } else {
                // Show apply button, hide reset button
                if (applyBtn) applyBtn.style.display = 'block';
                if (resetBtn) resetBtn.style.display = 'none';
            }
            
            // Update stats bar visibility based on filter status
            updateStatsBarVisibility();
        }

        // Function to update stats bar visibility based on filter status
        function updateStatsBarVisibility() {
            console.log('🔍 updateStatsBarVisibility called, isFilterActive:', isFilterActive);
            const statsBarContainer = document.getElementById('map-stats-bar-container');
            console.log('🔍 statsBarContainer element:', statsBarContainer);
            
            if (statsBarContainer) {
                if (isFilterActive) {
                    // Hide stats bar when filter is active
                    statsBarContainer.style.display = 'none';
                    console.log('👁️ Stats bar hidden - filter active');
                } else {
                    // Show stats bar when in live view
                    statsBarContainer.style.display = 'flex';
                    console.log('👁️ Stats bar shown - live view active');
                }
            } else {
                console.error('❌ Stats bar container element not found!');
            }
        }

        /**
         * Split coordinates into segments based on distance threshold
         * This prevents connecting points that are too far apart (e.g., between different days or large gaps)
         * @param {Array} coordinates - Array of [lat, lng] coordinate pairs
         * @param {number} maxDistance - Maximum distance threshold in degrees (default: 0.01 ≈ 1.1km)
         * @returns {Array} Array of coordinate segments
         */
        function splitIntoSegments(coordinates, maxDistance = 0.01) {
            if (!coordinates || coordinates.length === 0) {
                return [];
            }
            
            if (coordinates.length === 1) {
                return [coordinates];
            }
            
            const segments = [];
            let currentSegment = [coordinates[0]];
            
            for (let i = 1; i < coordinates.length; i++) {
                const prev = coordinates[i - 1];
                const curr = coordinates[i];
                
                // Calculate Euclidean distance between consecutive points
                const latDiff = curr[0] - prev[0];
                const lngDiff = curr[1] - prev[1];
                const distance = Math.sqrt(latDiff * latDiff + lngDiff * lngDiff);
                
                if (distance <= maxDistance) {
                    // Points are close enough, add to current segment
                    currentSegment.push(curr);
                } else {
                    // Gap detected, start new segment
                    if (currentSegment.length >= 2) {
                        segments.push(currentSegment);
                    }
                    currentSegment = [curr];
                }
            }
            
            // Add the last segment if it has enough points
            if (currentSegment.length >= 2) {
                segments.push(currentSegment);
            }
            
            return segments;
        }

        function updateMapWithFilteredData(data, showSelectors = true) {
            console.log('🗺️ Updating map with filtered data');
            console.log('📅 Date range:', data.start_date, 'to', data.end_date);
            console.log('🌍 Is multi-day:', data.is_multi_day);
            console.log('📊 Polyline by day:', data.polyline_by_day);
            console.log('🎛️ Show selectors:', showSelectors);
            
            // Clear existing polylines
            clearAllPaths();
            
            // Load path for active forklift when filter is applied (for historical view)
            // Removed: loadForkliftPath is not needed when filtered data is shown
            
            // Add filtered polyline if data exists
            if (data.polyline && data.polyline.length > 0) {
                // Use the multi-day flag from backend
                const isMultiDay = data.is_multi_day || false;
                
                console.log('🔍 Using backend multi-day flag:', isMultiDay, 'from data.is_multi_day:', data.is_multi_day);
                
                if (isMultiDay && data.polyline_by_day && Object.keys(data.polyline_by_day).length > 0) {
                    // Multi-day view: Create separate polylines for each day with segmentation (like single day)
                    console.log('🌈 Creating multi-day polylines with segmentation');
                    console.log('📊 Multi-day data received:', data.polyline_by_day);
                    
                    const dayColors = [
                        '#FF0000', // Red (Day 1)
                        '#0000FF', // Blue (Day 2) 
                        '#00FF00', // Green (Day 3)
                        '#800080', // Purple (Day 4)
                        '#FF4500', // Orange Red (Day 5)
                        '#8B4513', // Brown (Day 6)
                        '#FF1493'  // Pink (Day 7)
                    ];
                    
                    console.log('🎨 Using day colors:', dayColors);
                    
                    let dayIndex = 0;
                    const sortedDays = Object.keys(data.polyline_by_day).sort();
                    const allDayPolylines = []; // Array to store all polylines for bounds fitting
                    const allDaySegments = []; // Store all segments for day selector
                    
                    sortedDays.forEach(dayKey => {
                        const dayData = data.polyline_by_day[dayKey];
                        if (dayData && dayData.coordinates && dayData.coordinates.length > 0) {
                            const dayColor = dayColors[dayIndex % dayColors.length];
                            const dayDate = new Date(dayKey);
                            const day = dayDate.toLocaleDateString('en-US', { weekday: 'long' });
                            const month = dayDate.toLocaleDateString('en-US', { month: 'long' });
                            const dayNum = dayDate.getDate();
                            const year = dayDate.getFullYear();
                            const dayLabel = `${day}, ${dayNum} ${month} ${year}`;
                            
                            // Apply segmentation to each day's coordinates (like single day)
                            const daySegments = splitIntoSegments(dayData.coordinates, 0.01); // 0.01 degree threshold (~1.1km)
                            console.log(`📍 Day ${dayIndex + 1} (${dayLabel}): ${dayData.coordinates.length} points split into ${daySegments.length} segments`);
                            
                            // Define segment colors for this day (variations of the day color)
                            const segmentColors = [
                                dayColor, // Base day color
                                adjustColorBrightness(dayColor, -30), // Darker
                                adjustColorBrightness(dayColor, 30),  // Lighter
                                adjustColorBrightness(dayColor, -60), // Much darker
                                adjustColorBrightness(dayColor, 60),  // Much lighter
                                '#FFE66D', // Yellow fallback
                                '#A8E6CF', // Mint Green fallback
                                '#FF8B94'  // Pink fallback
                            ];
                            
                            // Store segments for this day
                            const daySegmentData = {
                                dayKey: dayKey,
                                dayLabel: dayLabel,
                                segments: daySegments.filter(s => s.length >= 2),
                                colors: segmentColors,
                                dayIndex: dayIndex,
                                isolatedPointsCount: 0 // Will be updated after displayIsolatedPointsForDay
                            };
                            allDaySegments.push(daySegmentData);
                            
                            // Create polylines for each segment in this day
                            daySegments.forEach((segment, segmentIndex) => {
                                if (segment.length >= 2) { // Need at least 2 points to draw a line
                                    const segmentColor = segmentColors[segmentIndex % segmentColors.length];
                                    
                                    const polyline = L.polyline(segment, {
                                        color: segmentColor,
                                        weight: 4,
                                        opacity: 0.8,
                                        smoothFactor: 2
                                    }).addTo(map);
                                    
                                    // Calculate segment info
                                    const segmentLat = segment.length > 0 ? segment[segment.length - 1][0] : null;
                                    const segmentLng = segment.length > 0 ? segment[segment.length - 1][1] : null;
                                    const segmentArea = (segmentLat && segmentLng) ? determineAreaForPoint(segmentLat, segmentLng) : 'N/A';
                                    const areaColor = segmentArea === 'Unknown' ? '#ef4444' : '#22c55e';
                                    const areaWeight = segmentArea === 'Unknown' ? 'bold' : 'normal';
                                    
                                    // Add popup with segment-specific journey info
                                    polyline.bindPopup(`
                                        <div class="p-3" style="min-width: 150px;">
                                            <h4 class="font-bold text-xs mb-2">🚛 Journey Path</h4>
                                            <h4 class="font-bold text-xs mb-2">${dayLabel}</h4>
                                            <div class="space-y-1 text-xs" style="font-size: 11px;">
                                                <div><strong>Forklift:</strong> ${activeForkliftId || 'N/A'}</div>
                                                <div><strong>Area:</strong> <span style="color: ${areaColor}; font-weight: ${areaWeight};">${segmentArea}</span></div>
                                                <div><strong>Segment:</strong> ${segmentIndex + 1}</div>
                                                <div><strong>Points in This Segment:</strong> ${segment.length}</div>
                                                <div><strong>Latitude:</strong> ${segment.length > 0 ? segment[segment.length - 1][0].toFixed(6) : 'N/A'}</div>
                                                <div><strong>Longitude:</strong> ${segment.length > 0 ? segment[segment.length - 1][1].toFixed(6) : 'N/A'}</div>
                                                ${daySegmentData.isolatedPointsCount > 0 ? `<div><strong>⚠️ Isolated Points:</strong> <span class="text-orange-600 font-semibold">${daySegmentData.isolatedPointsCount} point${daySegmentData.isolatedPointsCount > 1 ? 's' : ''}</span></div>` : ''}
                                                <div class="flex items-center mt-2">
                                                    <div class="w-4 h-4 rounded mr-2" style="background-color: ${segmentColor}; border: 2px solid white;"></div>
                                                    <span class="text-xs" style="font-size: 11px;">Segment Color</span>
                                                </div>
                                            </div>
                                        </div>
                                    `, {
                                        className: 'segment-popup'
                                    });
                                    
                                    // Store reference for cleanup with day and segment-specific key
                                    forkliftPaths[`filtered-day${dayIndex}-segment${segmentIndex}`] = polyline;
                                    allDayPolylines.push(polyline);
                                    
                                    console.log(`📍 Day ${dayIndex + 1} Segment ${segmentIndex + 1}: Created polyline with ${segment.length} points, color: ${segmentColor}`);
                                }
                            });
                            
                            // Display isolated points for this day and get the count
                            const isolatedPointsCount = displayIsolatedPointsForDay(dayData.coordinates, daySegments, dayLabel, dayIndex);
                            
                            // Update the day segment data with isolated points count
                            daySegmentData.isolatedPointsCount = isolatedPointsCount;
                            
                            dayIndex++;
                        }
                    });
                    
                    // Fit map to all polylines bounds
                    if (allDayPolylines.length > 0) {
                        const bounds = L.latLngBounds();
                        allDayPolylines.forEach(polyline => {
                            if (polyline.getBounds && polyline.getBounds().isValid()) {
                                bounds.extend(polyline.getBounds());
                            }
                        });
                        if (bounds.isValid()) {
                            map.fitBounds(bounds, { padding: [50, 50] });
                        }
                    }
                    
                    // Show day selector for multi-day view with segment options
                    if (showSelectors && isFilterActive) {
                        showDaySelectorWithSegments(allDaySegments, dayColors);
                    }
                    
                } else {
                    // Single day or fallback: Create polyline(s) with different colors per segment
                    console.log('📍 Creating single-day polyline (fallback)');
                    console.log('📊 Single day data:', data.polyline);
                    
                    // Split into segments to avoid connecting distant points
                    const segments = splitIntoSegments(data.polyline, 0.01); // 0.01 degree threshold (~1.1km)
                    console.log(`📍 Single day: ${data.polyline.length} points split into ${segments.length} segments`);
                    
                    // Define colors for different segments
                    const segmentColors = [
                        '#FF6B35', // Orange (Segment 1)
                        '#4ECDC4', // Turquoise (Segment 2)
                        '#FFE66D', // Yellow (Segment 3)
                        '#A8E6CF', // Mint Green (Segment 4)
                        '#FF8B94', // Pink (Segment 5)
                        '#95E1D3', // Aqua (Segment 6)
                        '#F38181', // Coral (Segment 7)
                        '#AA96DA', // Purple (Segment 8)
                        '#FCBAD3', // Light Pink (Segment 9)
                        '#FFFFD2'  // Light Yellow (Segment 10)
                    ];
                    
                    const allPolylines = [];
                    
                    // Get date from filtered data - use actual_date if available (date with actual data)
                    let displayDate = data.actual_date || data.start_date || data.end_date || new Date().toISOString().split('T')[0];
                    let formattedDate = 'N/A';
                    
                    if (displayDate) {
                        // Parse date string properly to avoid timezone issues
                        const [year, month, day] = displayDate.split('-');
                        const dateObj = new Date(year, month - 1, day);
                        formattedDate = dateObj.toLocaleDateString('en-US', { 
                            weekday: 'long', 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric' 
                        });
                    }
                    
                    // Store segments globally for click-to-center functionality
                    globalSegments = segments.filter(s => s.length >= 2);
                    
                    // Store segment colors globally
                    window.segmentColors = segmentColors;
                    
                    segments.forEach((segment, segmentIndex) => {
                        if (segment.length >= 2) { // Need at least 2 points to draw a line
                            // Get color for this segment (cycle through colors if more segments than colors)
                            const segmentColor = segmentColors[segmentIndex % segmentColors.length];
                            
                            const polyline = L.polyline(segment, {
                                color: segmentColor,
                                weight: 4,
                                opacity: 0.8,
                                smoothFactor: 2
                            }).addTo(map);
                            
                            // Calculate total points in all segments
                            const totalPointsInSegments = segments.filter(s => s.length >= 2).reduce((sum, seg) => sum + seg.length, 0);
                            const totalDatabaseRecords = data.journey.points_count || data.polyline.length;
                            const skippedPoints = totalDatabaseRecords - totalPointsInSegments;
                            
                            // Determine area based on GPS coordinates for this segment
                            const segmentLat = segment.length > 0 ? segment[segment.length - 1][0] : null;
                            const segmentLng = segment.length > 0 ? segment[segment.length - 1][1] : null;
                            const segmentArea = (segmentLat && segmentLng) ? determineAreaForPoint(segmentLat, segmentLng) : 'N/A';
                            const areaColor = segmentArea === 'Unknown' ? '#ef4444' : '#22c55e';
                            const areaWeight = segmentArea === 'Unknown' ? 'bold' : 'normal';
                            
                            // Add popup with journey info (without segment list)
                            polyline.bindPopup(`
                                <div class="p-3" style="min-width: 150px;">
                                    <h4 class="font-bold text-xs mb-2">🚛 Journey Path</h4>
                                    <h4 class="font-bold text-xs mb-2">${formattedDate}</h4>
                                    <div class="space-y-1 text-xs" style="font-size: 11px;">
                                        <div><strong>Forklift:</strong> ${activeForkliftId || 'N/A'}</div>
                                        <div><strong>Area:</strong> <span style="color: ${areaColor}; font-weight: ${areaWeight};">${segmentArea}</span></div>
                                        <div><strong>Segment:</strong> ${segmentIndex + 1}</div>
                                        <div><strong>Points in This Segment:</strong> ${segment.length}</div>
                                        <div><strong>Latitude:</strong> ${segment.length > 0 ? segment[segment.length - 1][0].toFixed(6) : 'N/A'}</div>
                                        <div><strong>Longitude:</strong> ${segment.length > 0 ? segment[segment.length - 1][1].toFixed(6) : 'N/A'}</div>
                                        ${isolatedPointMarkers.length > 0 ? `<div><strong>⚠️ Isolated Points:</strong> <span class="text-orange-600 font-semibold">${isolatedPointMarkers.length} point${isolatedPointMarkers.length > 1 ? 's' : ''}</span></div>` : ''}
                                        <div class="flex items-center mt-2">
                                            <div class="w-4 h-4 rounded mr-2" style="background-color: ${segmentColor}; border: 2px solid white;"></div>
                                            <span class="text-xs" style="font-size: 11px;">Segment Color</span>
                                        </div>
                                    </div>
                                </div>
                            `, {
                                className: 'segment-popup'
                            });
                            
                            console.log(`📍 Segment ${segmentIndex + 1}: Created polyline with ${segment.length} points, color: ${segmentColor}`);
                            
                            // Store reference for cleanup with segment-specific key
                            forkliftPaths[`filtered-segment-${segmentIndex}`] = polyline;
                            allPolylines.push(polyline);
                        }
                    });
                    
                    // Show segment list panel with segments (only if showSelectors is true)
                    if (segments.filter(s => s.length >= 2).length > 1 && showSelectors && isFilterActive) {
                        showSegmentListPanel(segments, segmentColors, formattedDate);
                    }
                    
                    // Display isolated points as markers
                    displayIsolatedPoints(data.polyline, segments, formattedDate);
                    
                    // Fit map to all polylines bounds AND isolated points
                    if (allPolylines.length > 0) {
                        const bounds = L.latLngBounds();
                        allPolylines.forEach(polyline => {
                            if (polyline.getBounds && polyline.getBounds().isValid()) {
                                bounds.extend(polyline.getBounds());
                            }
                        });
                        
                        // Include isolated points in bounds calculation
                        if (isolatedPointMarkers.length > 0) {
                            isolatedPointMarkers.forEach(marker => {
                                bounds.extend(marker.getLatLng());
                            });
                            console.log(`📍 Including ${isolatedPointMarkers.length} isolated points in single day bounds`);
                        }
                        
                        if (bounds.isValid()) {
                            map.fitBounds(bounds, { padding: [50, 50] });
                        }
                    }
                }
            }
            
            // Highlight selected area on map
            highlightSelectedArea(data.selected_area);
        }

        function updateWidgetsWithFilteredData(data) {
            console.log('📊 Updating widgets with filtered data', data);
            
            // Ensure speed data exists and is properly formatted
            if (!data.speed || typeof data.speed !== 'object') {
                console.warn('⚠️ No speed data in filtered response, using defaults');
                data.speed = { current: 0, average: 0 };
            }
            
            // Update filtered speed tracking
            filteredSpeed.current = Math.max(0, parseFloat(data.speed.current || 0));
            filteredSpeed.average = Math.max(0, parseFloat(data.speed.average || 0));
            
            // Update speed mode indicator
            const speedModeIndicator = document.getElementById('speed-mode-indicator');
            if (speedModeIndicator) {
                speedModeIndicator.textContent = 'Filtered';
                speedModeIndicator.style.color = '#ffff00'; // Yellow color for filtered mode
                speedModeIndicator.style.fontWeight = 'bold'; // Make text bold
                speedModeIndicator.style.opacity = '1'; // Full opacity
            }
            
            // Update speed display elements with filtered data
            const currentSpeedElement = document.getElementById('current-speed');
            const avgSpeedElement = document.getElementById('avg-speed');
            const speedIndicatorElement = document.getElementById('speed-indicator');
            
            if (currentSpeedElement) {
                currentSpeedElement.textContent = `${filteredSpeed.current.toFixed(1)} km/h`;
            }
            if (avgSpeedElement) {
                avgSpeedElement.textContent = `${filteredSpeed.average.toFixed(1)} km/h`;
            }
            
            // Update speed indicator bar (max speed 20 km/h for scale)
            if (speedIndicatorElement) {
                const speedPercent = Math.min((filteredSpeed.current / 20) * 100, 100);
                speedIndicatorElement.style.width = `${speedPercent}%`;
            }
            
            console.log(`✅ Speed widgets updated (FILTERED) - Current: ${filteredSpeed.current.toFixed(1)} km/h, Average: ${filteredSpeed.average.toFixed(1)} km/h`);
            
            // Ensure journey data exists
            if (!data.journey || typeof data.journey !== 'object') {
                console.warn('⚠️ No journey data in filtered response, using defaults');
                data.journey = { 
                    points_count: 0, 
                    total_time: '00:00:00',
                    total_distance: 0
                };
            }
            
            // Update area info widget with proper warehouse/area name display
            console.log('🏢 Warehouse filter:', data.warehouse_filter);
            console.log('📋 Area info data:', data.area_info);
            
            // Determine the correct area name to display
            let displayAreaName;
            if (data.warehouse_filter === 'all') {
                // When filter is "all", check if multi-day or multiple areas
                if (data.area_info && data.area_info.length > 0) {
                    // Check if all area_info entries have the same area_name
                    const uniqueAreaNames = [...new Set(data.area_info.map(info => info.area_name))];
                    const hasMultipleDifferentAreas = uniqueAreaNames.length > 1;

                    // If there are multiple different areas or multi-day journey, show "Multiple Areas"
                    if (hasMultipleDifferentAreas || data.is_multi_day) {
                        displayAreaName = 'Multiple Areas';
                    } else {
                        // All entries are for the same area - show the area name
                        displayAreaName = data.area_info[0].area_name || 'Unknown';
                    }
                } else {
                    displayAreaName = 'Unknown';
                }
            } else {
                // For specific warehouse filter, show warehouse name
                displayAreaName = data.warehouse_filter;
            }
            
            // Update area info widget
            document.getElementById('current-area-name').textContent = displayAreaName;
            // document.getElementById('area-stops').textContent = data.total_stops || '0'; // Removed stops field
            document.getElementById('journey-points').textContent = data.journey.points_count || '0';
            document.getElementById('time-in-area').textContent = data.journey.total_time || '00:00:00';
            
            // Update sidebar Total Stops widget
            const sidebarTotalStopsElement = document.getElementById('sidebar-total-stops');
            const stopsDurationElement = document.getElementById('stops-duration');
            
            if (sidebarTotalStopsElement) {
                sidebarTotalStopsElement.textContent = data.total_stops || '0';
            }
            
            if (stopsDurationElement) {
                // Use actual calculated stops duration from backend
                if (data.stops_duration) {
                    stopsDurationElement.textContent = data.stops_duration;
                } else {
                    // Fallback: more realistic estimation (2 minutes per stop average)
                    const estimatedHours = Math.round(((data.total_stops || 0) * 2) / 60 * 100) / 100;
                    stopsDurationElement.textContent = `${estimatedHours}h`;
                }
            }
            
            console.log(`✅ Updated area widgets - Area: ${displayAreaName}, Stops: ${data.total_stops}, Points: ${data.journey.points_count}, Time: ${data.journey.total_time}`);
            console.log(`✅ Updated sidebar total stops widget - Stops: ${data.total_stops}`);
        }

        function highlightSelectedArea(selectedArea) {
            // Reset all area styles first
            if (warehouseLayer) {
                warehouseLayer.eachLayer(function(layer) {
                    layer.setStyle({
                        fillOpacity: 0.25,
                        weight: 2,
                        color: layer.feature.properties.color || '#3388ff'
                    });
                });
            }
            
            // Highlight selected area if exists
            if (selectedArea && warehouseLayer) {
                warehouseLayer.eachLayer(function(layer) {
                    if (layer.feature.properties.name === selectedArea.name) {
                        layer.setStyle({
                            fillOpacity: 0.5,
                            weight: 4,
                            color: selectedArea.color || '#FF6B35'
                        });
                        
                        // Bring to front
                        layer.bringToFront();
                    }
                });
            }
        }

        function clearAllPaths() {
            console.log('🧹 Clearing all polyline paths');
            
            // Clear forklift paths
            let pathCount = Object.keys(forkliftPaths).length;
            Object.values(forkliftPaths).forEach(path => {
                if (path && map.hasLayer(path)) {
                    map.removeLayer(path);
                }
            });
            forkliftPaths = {};
            
            // Clear isolated point markers
            isolatedPointMarkers.forEach(marker => {
                if (map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            isolatedPointMarkers = [];
            
            // Hide segment selector container
            const segmentContainer = document.getElementById('segment-selector-container');
            if (segmentContainer) {
                segmentContainer.style.display = 'none';
            }
            
            // Hide day selector container
            const dayContainer = document.getElementById('day-selector-container');
            if (dayContainer) {
                dayContainer.style.display = 'none';
            }
            
            // Clear global segments and day data
            globalSegments = [];
            currentActiveSegment = null;
            window.segmentData = null;
            window.dayData = null;
            
            console.log(`✅ Cleared ${pathCount} polyline paths and hidden selectors`);
        }

        // Function to clear tracking cache for fresh data
        async function clearTrackingCache(warehouseName, startDate = null, endDate = null) {
            try {
                let queryParams = [`warehouse=${warehouseName}`];
                if (startDate) queryParams.push(`start_date=${startDate}`);
                if (endDate) queryParams.push(`end_date=${endDate}`);
                
                const queryString = queryParams.join('&');
                
                await fetch(`/forklift/tracking/clear-cache?${queryString}`);
                console.log('🧹 Cache cleared for consistent data');
            } catch (error) {
                console.warn('⚠️ Could not clear cache:', error);
                // Continue anyway, not critical
            }
        }

        function showLoadingState(show) {
            // You can add loading spinner or disable UI elements here
            const warehouseSelect = document.getElementById('warehouse-filter');
            if (warehouseSelect) {
                warehouseSelect.disabled = show;
            }
            
            // Add loading class to widgets
            const widgets = document.querySelectorAll('.tracking-widget');
            widgets.forEach(widget => {
                if (show) {
                    widget.style.opacity = '0.6';
                } else {
                    widget.style.opacity = '1';
                }
            });
        }

        function clearAllMarkers() {
            console.log('Clearing all forklift markers and paths...');
            
            // Clear existing forklift markers
            let markerCount = Object.keys(forkliftMarkers).length;
            Object.values(forkliftMarkers).forEach(marker => {
                if (marker && map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            forkliftMarkers = {};
            
            // Clear existing paths
            let pathCount = Object.keys(forkliftPaths).length;
            Object.values(forkliftPaths).forEach(path => {
                if (path && map.hasLayer(path)) {
                    map.removeLayer(path);
                }
            });
            forkliftPaths = {};
            
            // Clear forklift data cache
            forkliftData = {};
            
            console.log(`Cleared ${markerCount} markers and ${pathCount} paths`);
        }

        async function initializeForkliftTracking() {
            try {
                // Build URL with warehouse filter
                let url = '/forklift/positions';
                if (selectedWarehouseId) {
                    url += `?warehouse_id=${selectedWarehouseId}`;
                    console.log(`Loading forklifts for warehouse ID: ${selectedWarehouseId}`);
                } else {
                    console.log('Loading all forklifts (no filter)');
                }
                
                console.log(`Fetching: ${url}`);
                const response = await fetch(url);
                const forklifts = await response.json();
                console.log(`Received ${forklifts.length} forklifts:`, forklifts);

                if (forklifts && forklifts.length > 0) {
                    forklifts.forEach(forklift => {
                        console.log('Processing forklift:', forklift);
                        forkliftData[forklift.id] = forklift; // Store forklift data
                        
                        // Cache area info immediately
                        if (forklift.area && forklift.area !== 'Unknown') {
                            forkliftAreaCache[forklift.id] = forklift.area;
                            console.log(`Cached area for ${forklift.id}: ${forklift.area}`);
                        }
                        
                        addForkliftMarker(forklift);
                        // Load today's path for each forklift on initial load
                        loadForkliftPath(forklift.id);
                        
                        // Load detailed stats for active forklift
                        if (forklift.id === activeForkliftId) {
                            loadForkliftStats(forklift.id);
                        }
                    });
                    
                    // Populate forklift selector dropdown after loading all forklifts
                    populateForkliftSelector();
                } else {
                    console.log('No forklifts returned from API, using sample data');
                    initializeSampleForklifts();
                }
            } catch (error) {
                console.error('Error loading forklift positions:', error);
                initializeSampleForklifts();
            }
        }

        function initializeSampleForklifts() {
            const forklifts = [{
                id: 'FL-001',
                operator: 'Wetan',
                lat: -7.6272,
                lng: 112.8168,
                status: 'active',
                speed: 0.037,
                heading: 45,
                area: 'Warehouse A'
            }];

            forklifts.forEach(forklift => {
                forkliftData[forklift.id] = forklift; // Store forklift data
                addForkliftMarker(forklift);
                loadForkliftPath(forklift.id); // Load historical path
            });
            
            // Populate forklift selector
            populateForkliftSelector();
        }

        function addForkliftMarker(forklift) {
            // Handle both API response format and database format
            const lat = forklift.lat || forklift.current_latitude || forklift.latitude;
            const lng = forklift.lng || forklift.current_longitude || forklift.longitude;
            const unitId = forklift.id || forklift.unit_id;
            const speed = forklift.speed || forklift.current_speed || 0;
            
            if (!lat || !lng) {
                console.error('Invalid coordinates for forklift:', forklift);
                return;
            }

            const iconColor = forklift.status === 'active' ? 'green' : (forklift.status === 'idle' ? 'yellow' : 'red');

            const marker = L.marker([lat, lng], {
                icon: L.divIcon({
                    className: 'forklift-marker',
                    html: `
                        <div class="relative">
                            <div class="w-8 h-8 bg-${iconColor}-500 rounded-full flex items-center justify-center text-white text-xs font-bold shadow-lg border-2 border-white ${unitId === activeForkliftId ? `active-forklift-marker-${forklift.status}` : ''}">
                                <i class="fas fa-truck-loading"></i>
                            </div>
                            <div class="absolute -bottom-7 left-1/2 transform -translate-x-1/2 bg-white px-2 py-1 rounded text-xs font-bold shadow-md whitespace-nowrap border border-gray-200">
                                ${unitId}
                            </div>
                            ${forklift.status === 'active' ? '<div class="absolute -top-1 -right-1 w-3 h-3 bg-green-400 rounded-full animate-pulse"></div>' : forklift.status === 'idle' ? '<div class="absolute -top-1 -right-1 w-3 h-3 bg-yellow-400 rounded-full animate-pulse"></div>' : ''}
                        </div>
                    `,
                    iconSize: [32, 32],
                    iconAnchor: [16, 16]
                })
            }).addTo(map);

            updateMarkerPopup(marker, forklift);
            
            // Add click handler for selecting active forklift
            marker.on('click', function() {
                console.log(`Forklift ${unitId} clicked. Previous active: ${activeForkliftId}`);
                
                // Remove highlight from previous active forklift
                if (forkliftMarkers[activeForkliftId]) {
                    updateForkliftMarkerIcon(activeForkliftId, false);
                }
                
                // Set new active forklift
                activeForkliftId = unitId;
                
                // Highlight new active forklift
                updateForkliftMarkerIcon(activeForkliftId, true);
                
                // Update sidebar info immediately
                const currentForkliftData = forkliftData[unitId];
                if (currentForkliftData) {
                    updateActiveForkliftInfo(currentForkliftData);
                    loadForkliftStats(unitId);
                }
                
                console.log(`Active forklift changed to: ${activeForkliftId}`);
            });

            forkliftMarkers[unitId] = marker;
            
            // Update active forklift info if this is the selected one
            if (unitId === activeForkliftId) {
                updateActiveForkliftInfo(forklift);
                // Load detailed stats immediately
                loadForkliftStats(unitId);
            }
        }

        async function loadForkliftPath(forkliftId) {
            try {
                // Fetch forklift locations from database (today's data only)
                const response = await fetch(`/forklift/${forkliftId}/path`);
                if (!response.ok) {
                    console.log(`No path data available for forklift ${forkliftId}`);
                    return;
                }

                const locations = await response.json();
                console.log(`Loaded ${locations.length} path points for ${forkliftId}`);

                if (locations && locations.length > 0) {
                    // Create array of coordinates for polyline
                    const pathCoordinates = locations.map(location => [
                        location.latitude,
                        location.longitude
                    ]);

                    // Use the new function to create/update path
                    createOrUpdateForkliftPath(forkliftId, pathCoordinates);
                }
            } catch (error) {
                console.error(`Error loading path for forklift ${forkliftId}:`, error);
            }
        }

        function createOrUpdateForkliftPath(forkliftId, newPoints) {
            try {
                // Remove existing path if any
                if (forkliftPaths[forkliftId]) {
                    map.removeLayer(forkliftPaths[forkliftId]);
                }

                // Create polyline with new points
                const pathPolyline = L.polyline(newPoints, {
                    color: forkliftId === activeForkliftId ? '#FF6B35' : '#3B82F6',
                    weight: forkliftId === activeForkliftId ? 4 : 3,
                    opacity: forkliftId === activeForkliftId ? 0.8 : 0.6,
                    smoothFactor: 1,
                    className: `forklift-path-${forkliftId}`
                }).addTo(map);

                // Add popup to show path info
                pathPolyline.bindPopup(`
                    <div class="p-2">
                        <h4 class="font-bold text-base mb-1">${forkliftId} Path</h4>
                        <p class="text-sm text-gray-600">
                            ${newPoints.length} tracking points<br>
                            Real-time path tracking
                        </p>
                    </div>
                `);

                // Store reference to polyline
                forkliftPaths[forkliftId] = pathPolyline;

                // Bring to back so it doesn't cover markers
                pathPolyline.bringToBack();

                console.log(`Created/updated path for ${forkliftId} with ${newPoints.length} points`);
            } catch (error) {
                console.error(`Error creating/updating path for forklift ${forkliftId}:`, error);
            }
        }

        function updateMarkerPopup(marker, forklift) {
            const iconColor = forklift.status === 'active' ? 'green' : (forklift.status === 'idle' ? 'yellow' : 'red');
                
            const unitId = forklift.id || forklift.unit_id;
            const speed = parseFloat(forklift.speed || forklift.current_speed || 0);
            const areaName = forklift.area || forkliftAreaCache[unitId] || 'Unknown';
            
            marker.setPopupContent(`
                <div class="text-center p-3">
                    <h3 class="font-bold text-lg mb-2">${unitId}</h3>
                    <div class="space-y-2 text-sm">
                        <div><strong>Operator:</strong> ${forklift.operator}</div>
                        <div><strong>Status:</strong> <span class="text-${iconColor}-600 font-semibold capitalize">${forklift.status}</span></div>
                        <div><strong>Speed:</strong> ${speed.toFixed(3)} km/h</div>
                        <div><strong>Area:</strong> ${areaName}</div>
                        <div><strong>Last Update:</strong> ${new Date().toLocaleTimeString()}</div>
                    </div>
                    <div class="mt-3">
                        <button onclick="selectForklift('${unitId}')" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                            Select This Forklift
                        </button>
                    </div>
                </div>
            `);
        }

        function updateForkliftMarkerIcon(forkliftId, isActive) {
            const marker = forkliftMarkers[forkliftId];
            const forklift = forkliftData[forkliftId];
            
            if (!marker || !forklift) return;
            
            const iconColor = forklift.status === 'active' ? 'green' : (forklift.status === 'idle' ? 'yellow' : 'red');
            
            const unitId = forklift.id || forklift.unit_id;

            marker.setIcon(L.divIcon({
                className: 'forklift-marker',
                html: `
                    <div class="relative">
                        <div class="w-8 h-8 bg-${iconColor}-500 rounded-full flex items-center justify-center text-white text-xs font-bold shadow-lg border-2 border-white ${isActive ? `active-forklift-marker-${forklift.status}` : ''}">
                            <i class="fas fa-truck-loading"></i>
                        </div>
                        <div class="absolute -bottom-7 left-1/2 transform -translate-x-1/2 bg-white px-2 py-1 rounded text-xs font-bold shadow-md whitespace-nowrap border border-gray-200">
                            ${unitId}
                        </div>
                        ${forklift.status === 'active' ? '<div class="absolute -top-1 -right-1 w-3 h-3 bg-green-400 rounded-full animate-pulse"></div>' : ''}
                    </div>
                `,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            }));

            // Update path styling if exists
            if (forkliftPaths[forkliftId]) {
                forkliftPaths[forkliftId].setStyle({
                    color: isActive ? '#FF6B35' : '#3B82F6',
                    weight: isActive ? 4 : 3,
                    opacity: isActive ? 0.8 : 0.6
                });
            }
        }

        function selectForklift(forkliftId) {
            console.log(`Selecting forklift: ${forkliftId}`);
            
            // Remove highlight from previous active forklift
            if (forkliftMarkers[activeForkliftId]) {
                updateForkliftMarkerIcon(activeForkliftId, false);
            }
            
            // Set new active forklift
            activeForkliftId = forkliftId;
            
            // Highlight new active forklift
            updateForkliftMarkerIcon(activeForkliftId, true);
            
            // Update sidebar info
            const forklift = forkliftData[forkliftId];
            if (forklift) {
                updateActiveForkliftInfo(forklift);
                loadForkliftStats(forkliftId);
            }
            
            // Center map on selected forklift
            if (forkliftMarkers[forkliftId]) {
                map.setView(forkliftMarkers[forkliftId].getLatLng(), 19);
            }
            
            console.log(`Active forklift changed to: ${activeForkliftId}`);
        }
        
        function updateActiveForkliftInfo(forklift) {
            console.log('Updating active forklift info:', forklift);
            
            const unitId = forklift.id || forklift.unit_id;
            const speed = parseFloat(forklift.speed || forklift.current_speed || 0);
            const areaName = forklift.area || forkliftAreaCache[unitId] || 'Unknown';
            
            // Update real-time speed tracking only if speed > 0 (indicating valid data)
            // If speed is 0 and it's because there's no data today, keep it at 0
            realTimeSpeed.current = speed;
            realTimeSpeed.lastUpdate = new Date();
            
            // Always update the Active Unit widget (top widget)
            document.getElementById('active-forklift-id').textContent = unitId;
            document.getElementById('active-forklift-operator').textContent = forklift.operator;
            document.getElementById('active-forklift-area').textContent = areaName;
            
            // Update status indicator with appropriate color and animation
            const statusIndicator = document.getElementById('forklift-status-indicator');
            const status = forklift.status;
            if (statusIndicator) {
                if (status === 'active') {
                    statusIndicator.className = 'status-active w-3 h-3 bg-green-500 rounded-full';
                } else if (status === 'idle') {
                    statusIndicator.className = 'status-idle w-3 h-3 bg-yellow-500 rounded-full';
                } else {
                    statusIndicator.className = 'w-3 h-3 bg-red-500 rounded-full';
                }
            }
            
            // Always update current speed display with real-time data
            // When filter is active, show both real-time and filtered context
            if (isFilterActive) {
                // Update speed mode indicator to show both modes
                const speedModeIndicator = document.getElementById('speed-mode-indicator');
                if (speedModeIndicator) {
                    speedModeIndicator.textContent = `Filtered (Live: ${speed.toFixed(1)} km/h)`;
                    speedModeIndicator.style.color = '#fbbf24'; // Keep yellow for filtered mode
                }
                
                console.log(`🔄 Filter active - displaying filtered speed but tracking live: ${speed.toFixed(1)} km/h`);
            } else {
                // No filter active - show real-time speed
                document.getElementById('current-speed').textContent = speed.toFixed(1) + ' km/h';
                
                // Update speed mode indicator
                const speedModeIndicator = document.getElementById('speed-mode-indicator');
                if (speedModeIndicator) {
                    speedModeIndicator.textContent = 'Live';
                    speedModeIndicator.style.color = '#86efac'; // Green for live mode
                }
                
                // Update Area Info widget with current area data
                document.getElementById('current-area-name').textContent = areaName;
                
                // Update speed indicator (adjusted for higher speeds now - max 5 km/h)
                const speedPercentage = Math.min(100, (speed / 5) * 100); // Max 5 km/h for scale
                document.getElementById('speed-indicator').style.width = `${speedPercentage}%`;
                
                console.log(`✅ Live speed updated: ${speed.toFixed(1)} km/h`);
            }
        }

        function startRealTimeUpdates() {
            // Clear existing interval first
            if (trackingInterval) {
                clearInterval(trackingInterval);
            }
            
            let updateCounter = 0;
            
            trackingInterval = setInterval(() => {
                updateCounter++;
                
                // Only update positions and stats if filter is not active
                if (!isFilterActive) {
                    updateForkliftPositions();
                    loadDashboardStats();
                    
                    // Fetch real-time speed less frequently (every 15 seconds) to avoid conflicts
                    if (updateCounter % 3 === 0) {
                        fetchRealTimeSpeed();
                    }
                } else {
                    // When filter is active, still track real-time speed but less frequently
                    if (updateCounter % 6 === 0) {
                        fetchRealTimeSpeed();
                    }
                    console.log('⏸️ Auto-update paused - filter is active');
                }
            }, 5000); // Update every 5 seconds for more responsive GPS tracking
        }

        async function updateForkliftPositions() {
            try {
                // Throttle requests to prevent duplicates
                const now = Date.now();
                const timeSinceLastRequest = now - lastRequestTime.positions;
                
                if (timeSinceLastRequest < REQUEST_THROTTLE_MS) {
                    console.log(`⏱️ Throttling positions request (${timeSinceLastRequest}ms < ${REQUEST_THROTTLE_MS}ms)`);
                    return;
                }
                
                // If there's already a pending request, return it instead of making a new one
                if (pendingRequests.positions) {
                    console.log('🔄 Reusing pending positions request');
                    return pendingRequests.positions;
                }
                
                lastRequestTime.positions = now;
                
                // Build URL with warehouse filter and skip sync for performance
                let url = '/forklift/positions?skip_sync=1';
                if (selectedWarehouseId) {
                    url += `&warehouse_id=${selectedWarehouseId}`;
                    console.log(`Updating positions for warehouse ID: ${selectedWarehouseId}`);
                } else {
                    console.log('Updating all forklift positions (no filter)');
                }
                
                const requestPromise = fetch(url)
                    .then(response => response.json())
                    .then(forklifts => {
                        console.log(`Position update: received ${forklifts.length} forklifts`);

                        // Get list of current filtered forklift IDs
                        const currentForkliftIds = forklifts.map(f => f.id || f.unit_id);
                        const existingMarkerIds = Object.keys(forkliftMarkers);
                
                        // Remove markers that are not in the filtered results
                        existingMarkerIds.forEach(markerId => {
                            if (!currentForkliftIds.includes(markerId)) {
                                console.log(`Removing marker for forklift ${markerId} (not in filtered results)`);
                                if (forkliftMarkers[markerId] && map.hasLayer(forkliftMarkers[markerId])) {
                                    map.removeLayer(forkliftMarkers[markerId]);
                                }
                                delete forkliftMarkers[markerId];
                                
                                // Also remove path
                                if (forkliftPaths[markerId] && map.hasLayer(forkliftPaths[markerId])) {
                                    map.removeLayer(forkliftPaths[markerId]);
                                }
                                delete forkliftPaths[markerId];
                                
                                // Remove from data cache
                                delete forkliftData[markerId];
                            }
                        });

                        // Update or add markers for filtered forklifts
                        forklifts.forEach(forklift => {
                            const unitId = forklift.id || forklift.unit_id;
                            const lat = forklift.lat || forklift.current_latitude || forklift.latitude;
                            const lng = forklift.lng || forklift.current_longitude || forklift.longitude;
                            
                            // Log GPS coordinates for debugging
                            console.log(`GPS Update for ${unitId}: lat=${lat}, lng=${lng}, speed=${forklift.speed}, area=${forklift.area}`);
                            
                            // Update stored forklift data
                            forkliftData[unitId] = forklift;
                            
                            if (forkliftMarkers[unitId]) {
                                // Update existing marker
                                const marker = forkliftMarkers[unitId];
                                const oldLatLng = marker.getLatLng();
                                const newLatLng = [lat, lng];
                                
                                if (lat && lng) {
                                    // Check if position actually changed (to avoid duplicate points)
                                    const positionChanged = !oldLatLng || 
                                        Math.abs(oldLatLng.lat - lat) > 0.00001 || 
                                        Math.abs(oldLatLng.lng - lng) > 0.00001;
                                    
                                    if (positionChanged) {
                                        // Update marker position
                                        marker.setLatLng(newLatLng);
                                        
                                        // Add new point to existing polyline for real-time path tracking
                                        if (forkliftPaths[unitId]) {
                                            const pathPolyline = forkliftPaths[unitId];
                                            const currentLatLngs = pathPolyline.getLatLngs();
                                            
                                            // Add new point to the end of the path
                                            currentLatLngs.push(newLatLng);
                                            pathPolyline.setLatLngs(currentLatLngs);
                                            
                                            console.log(`Added new point to path for ${unitId}: ${lat}, ${lng}`);
                                        } else {
                                            // If no path exists, create one with current position
                                            console.log(`Creating new path for moving forklift ${unitId}`);
                                            createOrUpdateForkliftPath(unitId, [newLatLng]);
                                        }
                                    } else {
                                        // Position didn't change significantly, just update marker
                                        marker.setLatLng(newLatLng);
                                    }
                                }
                                
                                if (forklift.area) {
                                    forkliftAreaCache[unitId] = forklift.area;
                                }

                                // Update marker icon with current active state
                                updateForkliftMarkerIcon(unitId, unitId === activeForkliftId);
                        
                                // Update popup content
                                updateMarkerPopup(marker, forklift);
                                
                                // Update active forklift info if this is the selected one
                                if (unitId === activeForkliftId) {
                                    const updatedForklift = {
                                        ...forklift,
                                        area: forklift.area || forkliftAreaCache[unitId] || 'Unknown'
                                    };
                                    updateActiveForkliftInfo(updatedForklift);
                                    
                                    // Force refresh area stats when forklift position updates (only if no filter active)
                                    if (!isFilterActive) {
                                        loadForkliftStats(unitId);
                                    }
                                }
                            } else if (lat && lng) {
                                // Add new marker for filtered forklift
                                console.log(`Adding new marker for forklift ${unitId}`);
                                addForkliftMarker(forklift);
                                loadForkliftPath(unitId); // Load path for new forklift
                            }
                        });
                        
                        // Update forklift selector if new forklifts were added or removed
                        populateForkliftSelector();
                        
                        console.log(`Active markers after update: ${Object.keys(forkliftMarkers).length}`);
                        
                        return forklifts;
                    })
                    .finally(() => {
                        pendingRequests.positions = null;
                    });
                
                pendingRequests.positions = requestPromise;
                return requestPromise;
                
            } catch (error) {
                console.error('Error updating forklift positions:', error);
                pendingRequests.positions = null;
            }
        }

        async function loadForkliftStats(unitId) {
            try {
                // Don't update stats if filter is active to avoid overriding filtered data
                if (isFilterActive) {
                    console.log('⏸️ Skipping stats update - filter is active');
                    return;
                }
                
                // Throttle requests to prevent duplicates
                const now = Date.now();
                const timeSinceLastRequest = now - lastRequestTime.stats;
                
                if (timeSinceLastRequest < REQUEST_THROTTLE_MS) {
                    console.log(`⏱️ Throttling stats request (${timeSinceLastRequest}ms < ${REQUEST_THROTTLE_MS}ms)`);
                    return;
                }
                
                // If there's already a pending request, return it instead of making a new one
                if (pendingRequests.stats) {
                    console.log('🔄 Reusing pending stats request');
                    return pendingRequests.stats;
                }
                
                lastRequestTime.stats = now;
                
                console.log(`Loading stats for forklift: ${unitId}`);
                const requestPromise = fetch(`/forklift/stats/${unitId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(stats => {
                        console.log('Received forklift stats:', stats);
                        
                        // Update Speed widget with live data
                        const avgSpeed = parseFloat(stats.average_speed || 0);
                        const currentSpeed = parseFloat(stats.current_speed || 0);
                        
                        // Update real-time speed tracking
                        const updateTime = new Date();
                        
                        // Update average speed using stable function
                        realTimeSpeed.average = avgSpeed;
                        updateAverageSpeed(avgSpeed);
                        
                        // Only update current speed if we don't have fresher data from fetchRealTimeSpeed
                        if (!realTimeSpeed.lastUpdate || (updateTime - realTimeSpeed.lastUpdate) > 10000) {
                            realTimeSpeed.current = currentSpeed;
                            // Update current speed display
                            document.getElementById('current-speed').textContent = currentSpeed.toFixed(1) + ' km/h';
                            
                            // Update speed indicator
                            const speedIndicatorElement = document.getElementById('speed-indicator');
                            if (speedIndicatorElement) {
                                const speedPercent = Math.min((currentSpeed / 20) * 100, 100);
                                speedIndicatorElement.style.width = `${speedPercent}%`;
                            }
                        } else {
                            console.log('📈 Using fresher current speed from fetchRealTimeSpeed');
                        }
                        
                        // Ensure live mode indicator is displayed
                        const speedModeIndicator = document.getElementById('speed-mode-indicator');
                        if (speedModeIndicator) {
                            speedModeIndicator.textContent = 'Live';
                            speedModeIndicator.style.color = '#86efac'; // Green for live mode
                        }
                        
                        console.log(`✅ Live speed stats updated - Current: ${realTimeSpeed.current.toFixed(1)} km/h, Average: ${avgSpeed.toFixed(1)} km/h`);
                        
                        // Update Area Info widget with detailed information
                        const currentArea = stats.current_area || 'Unknown';
                        document.getElementById('current-area-name').textContent = currentArea;
                        document.getElementById('time-in-area').textContent = stats.time_in_area || '00:00:00';
                        // document.getElementById('area-stops').textContent = stats.area_stops || 0; // Removed stops field
                        document.getElementById('journey-points').textContent = stats.data_points || 0;
                        
                        // Update speed indicator (adjusted for new speed range 0-5 km/h)
                        const speedPercentage = Math.min(100, (currentSpeed / 5) * 100);
                        document.getElementById('speed-indicator').style.width = `${speedPercentage}%`;
                        
                        // Cache area info for this forklift
                        if (currentArea && currentArea !== 'Unknown') {
                            forkliftAreaCache[unitId] = currentArea;
                        }
                        
                        console.log(`Successfully updated stats for ${unitId}:`, {
                            area: currentArea,
                            timeInArea: stats.time_in_area,
                            areaStops: stats.area_stops,
                            dataPoints: stats.data_points,
                            currentSpeed: currentSpeed
                        });
                        
                        return stats;
                    })
                    .finally(() => {
                        pendingRequests.stats = null;
                    });
                
                pendingRequests.stats = requestPromise;
                return requestPromise;
                
            } catch (error) {
                console.error('Error loading forklift stats:', error);
                pendingRequests.stats = null;
                // Set default values if API fails
                document.getElementById('current-area-name').textContent = 'Unknown';
                document.getElementById('time-in-area').textContent = '00:00:00';
                // document.getElementById('area-stops').textContent = '0'; // Removed stops field
                document.getElementById('journey-points').textContent = '0';
            }
        }

        async function loadDashboardStats() {
            try {
                // Don't update dashboard stats if filter is active to avoid overriding filtered data
                if (isFilterActive) {
                    console.log('⏸️ Skipping dashboard stats update - filter is active');
                    return;
                }
                
                // Throttle requests to prevent duplicates
                const now = Date.now();
                const timeSinceLastRequest = now - lastRequestTime.overview;
                
                if (timeSinceLastRequest < REQUEST_THROTTLE_MS) {
                    console.log(`⏱️ Throttling overview request (${timeSinceLastRequest}ms < ${REQUEST_THROTTLE_MS}ms)`);
                    return;
                }
                
                // If there's already a pending request, return it instead of making a new one
                if (pendingRequests.overview) {
                    console.log('🔄 Reusing pending overview request');
                    return pendingRequests.overview;
                }
                
                lastRequestTime.overview = now;
                
                // First load stats for active forklift (with throttling)
                await loadForkliftStats(activeForkliftId);
                
                const requestPromise = fetch('/forklift/overview')
                    .then(response => response.json())
                    .then(overview => {
                        document.getElementById('active-forklifts').textContent = overview.active_forklifts || '0';
                        document.getElementById('warehouse-areas').textContent = overview.warehouse_areas || '0';
                        document.getElementById('operation-hours').textContent = (overview.operation_hours || 0).toFixed(1) + 'h';
                        
                        // Update Total Stops widget with today's data
                        const sidebarTotalStopsElement = document.getElementById('sidebar-total-stops');
                        const stopsDurationElement = document.getElementById('stops-duration');
                        
                        if (sidebarTotalStopsElement) {
                            sidebarTotalStopsElement.textContent = overview.total_stops || '0';
                        }
                        
                        if (stopsDurationElement) {
                            // Use actual calculated stops duration from backend
                            if (overview.stops_duration) {
                                stopsDurationElement.textContent = overview.stops_duration;
                            } else {
                                // Fallback: more realistic estimation (2 minutes per stop average)
                                const estimatedHours = Math.round(((overview.total_stops || 0) * 2) / 60 * 100) / 100;
                                stopsDurationElement.textContent = `${estimatedHours}h`;
                            }
                        }
                        
                        console.log(`✅ Updated dashboard stats - Active forklifts: ${overview.active_forklifts}, Total stops: ${overview.total_stops}`);
                        
                        // Update Last GPS Update
                        updateLastGpsUpdate(overview.last_gps_update);
                        
                        return overview;
                    })
                    .finally(() => {
                        pendingRequests.overview = null;
                    });
                
                pendingRequests.overview = requestPromise;
                return requestPromise;
                
            } catch (error) {
                console.error('Error loading dashboard stats:', error);
                pendingRequests.overview = null;
            }
        }

        function updateLastGpsUpdate(lastUpdateTime) {
            const lastGpsElementHeader = document.getElementById('last-gps-update-header');
            
            if (!lastUpdateTime) {
                if (lastGpsElementHeader) lastGpsElementHeader.textContent = 'No data';
                return;
            }
            
            const now = new Date();
            const lastUpdate = new Date(lastUpdateTime);
            const diffInMinutes = Math.floor((now - lastUpdate) / (1000 * 60));
            
            let displayText;
            
            if (diffInMinutes < 1) {
                displayText = 'Just now';
            } else if (diffInMinutes < 60) {
                displayText = `${diffInMinutes}m ago`;
            } else if (diffInMinutes < 1440) {
                const hours = Math.floor(diffInMinutes / 60);
                displayText = `${hours}h ago`;
            } else if (diffInMinutes < 10080) {
                const days = Math.floor(diffInMinutes / 1440);
                displayText = `${days}day ago`;
            } else if (diffInMinutes < 40320) {
                const weeks = Math.floor(diffInMinutes / 10080);
                displayText = `${weeks}week ago`;
            } else {
                const months = Math.floor(diffInMinutes / 40320);
                displayText = `${months}month ago`;
            }
            
            if (lastGpsElementHeader) lastGpsElementHeader.textContent = displayText;
        }

        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: true,
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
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
                    <button class="custom-map-control" onclick="map.zoomIn()" title="Zoom In">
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

            // Center on Forklift Control - stays on top-right
            const centerControl = L.control({ position: 'topright' });
            centerControl.onAdd = function(map) {
                const div = L.DomUtil.create('div', 'leaflet-control leaflet-control-custom');
                div.innerHTML = `
                    <button class="custom-map-control" onclick="centerOnActiveForklift()" title="Center on Active Forklift">
                        <i class="fas fa-truck-loading"></i>
                    </button>
                `;
                return div;
            };
            centerControl.addTo(map);

            // Prevent map events on control clicks
            L.DomEvent.disableClickPropagation(document.querySelector('.leaflet-control-custom'));
        }

        function toggleLayerControl() {
            const container = document.getElementById('layer-control-container');
            container.classList.toggle('show');
            
            // Close when clicking outside
            setTimeout(() => {
                document.addEventListener('click', function closeLayerControl(e) {
                    if (!container.contains(e.target) && !e.target.closest('.custom-map-control')) {
                        container.classList.remove('show');
                        document.removeEventListener('click', closeLayerControl);
                    }
                });
            }, 100);
        }

        function changeMapLayer(layerType) {
            // Remove current layer
            Object.values(baseLayers).forEach(layer => {
                if (map.hasLayer(layer)) {
                    map.removeLayer(layer);
                }
            });

            // Add new layer
            baseLayers[layerType].addTo(map);
            currentMapLayer = layerType;

            // Update UI
            document.querySelectorAll('.layer-option').forEach(option => {
                option.classList.remove('active');
                option.querySelector('input').checked = false;
            });

            const selectedOption = document.querySelector(`input[value="${layerType}"]`).closest('.layer-option');
            selectedOption.classList.add('active');
            selectedOption.querySelector('input').checked = true;

            // Ensure proper layer order: warehouse areas at back, paths and markers on top
            if (warehouseLayer) {
                warehouseLayer.bringToBack();
            }
            
            // Bring forklift paths to front
            Object.values(forkliftPaths).forEach(path => {
                if (path) path.bringToFront();
            });

            // Close layer control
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

                    // Remove previous location marker
                    if (userLocationMarker) {
                        map.removeLayer(userLocationMarker);
                    }

                    // Add location marker with pulse animation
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

                    // Center map on user location
                    map.setView([lat, lng], 18);

                    // Add popup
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
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 300000
                }
            );
        }

        function toggleFullscreen() {
            const mapContainer = document.querySelector('.xl\\:col-span-4');
            const mapDiv = document.getElementById('map');
            const fullscreenBtn = document.getElementById('fullscreen-btn');
            const icon = fullscreenBtn.querySelector('i');

            if (!isFullscreen) {
                // Enter fullscreen
                mapContainer.classList.add('map-fullscreen');
                icon.className = 'fas fa-compress';
                fullscreenBtn.title = 'Exit Fullscreen';
                isFullscreen = true;
                
                // Add escape key listener
                document.addEventListener('keydown', handleEscapeKey);
            } else {
                // Exit fullscreen
                exitFullscreen();
            }

            // Invalidate map size after transition
            setTimeout(() => {
                map.invalidateSize();
            }, 300);
        }

        function exitFullscreen() {
            const mapContainer = document.querySelector('.xl\\:col-span-4');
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

        function centerOnActiveForklift() {
            if (forkliftMarkers[activeForkliftId]) {
                const marker = forkliftMarkers[activeForkliftId];
                map.setView(marker.getLatLng(), 19);
                
                // Open popup briefly
                marker.openPopup();
                setTimeout(() => {
                    marker.closePopup();
                }, 3000);
            } else {
                alert('No active forklift selected or forklift not found.');
            }
        }
        
        // Function to fetch real-time speed for active forklift
        async function fetchRealTimeSpeed() {
            if (!activeForkliftId || isFilterActive) {
                return; // Skip if no active forklift or filter is active
            }
            
            try {
                const response = await fetch(`/forklift/current-speed/${activeForkliftId}`);
                
                if (!response.ok) {
                    console.warn(`Failed to fetch real-time speed for ${activeForkliftId}`);
                    return;
                }
                
                const speedData = await response.json();
                console.log('📈 Real-time speed data:', speedData);
                
                // Only update if there's data today
                if (!speedData.has_data_today) {
                    console.log('⚠️ No data today - setting speed to 0');
                    realTimeSpeed.current = 0;
                    realTimeSpeed.average = 0;
                    
                    // Update display to show 0
                    const currentSpeedElement = document.getElementById('current-speed');
                    const avgSpeedElement = document.getElementById('avg-speed');
                    const speedIndicatorElement = document.getElementById('speed-indicator');
                    
                    if (currentSpeedElement) {
                        currentSpeedElement.textContent = '0.0 km/h';
                    }
                    if (avgSpeedElement) {
                        avgSpeedElement.textContent = '0.0 km/h';
                    }
                    if (speedIndicatorElement) {
                        speedIndicatorElement.style.width = '0%';
                    }
                    return;
                }
                
                // Update real-time speed tracking
                realTimeSpeed.current = speedData.current_speed;
                // Don't update average speed here to avoid conflict with loadForkliftStats
                realTimeSpeed.lastUpdate = new Date(speedData.timestamp);
                
                // Update display only if filter is not active
                if (!isFilterActive) {
                    const currentSpeedElement = document.getElementById('current-speed');
                    const speedIndicatorElement = document.getElementById('speed-indicator');
                    const speedModeIndicator = document.getElementById('speed-mode-indicator');
                    
                    // Only update current speed, let loadForkliftStats handle average speed
                    if (currentSpeedElement) {
                        currentSpeedElement.textContent = `${speedData.current_speed.toFixed(1)} km/h`;
                    }
                    if (speedIndicatorElement) {
                        const speedPercent = Math.min((speedData.current_speed / 20) * 100, 100);
                        speedIndicatorElement.style.width = `${speedPercent}%`;
                    }
                    if (speedModeIndicator) {
                        speedModeIndicator.textContent = 'Live';
                        speedModeIndicator.style.color = '#86efac'; // Green for live mode
                    }
                    
                    console.log(`✅ Real-time current speed updated: ${speedData.current_speed.toFixed(1)} km/h`);
                } else {
                    // Even if filter is active, show live speed in the mode indicator
                    const speedModeIndicator = document.getElementById('speed-mode-indicator');
                    if (speedModeIndicator) {
                        speedModeIndicator.textContent = `Filtered (Live: ${speedData.current_speed.toFixed(1)} km/h)`;
                        speedModeIndicator.style.color = '#fbbf24'; // Yellow for filtered mode with live data
                    }
                    
                    console.log(`🔄 Live current speed tracked while filter active: ${speedData.current_speed.toFixed(1)} km/h`);
                }
                
            } catch (error) {
                console.error('Error fetching real-time speed:', error);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            initializeMap();
            setInterval(updateTime, 1000);
            updateTime();
            
            // Initialize button states (start with filter inactive)
            updateFilterButtons();
            
            // Initialize date range picker
            initializeDateRangePicker();
            
            // Mobile menu toggle functionality
            const mobileMenuBtn = document.getElementById('mobile-menu-btn');
            const mobileMenu = document.getElementById('mobile-menu');
            
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    mobileMenu.classList.toggle('hidden');
                    
                    // Toggle hamburger icon
                    const icon = mobileMenuBtn.querySelector('i');
                    if (icon) {
                        if (mobileMenu.classList.contains('hidden')) {
                            icon.className = 'fas fa-bars text-xl';
                        } else {
                            icon.className = 'fas fa-times text-xl';
                        }
                    }
                });
                
                // Close menu when clicking outside
                document.addEventListener('click', function(e) {
                    if (!mobileMenuBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
                        mobileMenu.classList.add('hidden');
                        const icon = mobileMenuBtn.querySelector('i');
                        if (icon) {
                            icon.className = 'fas fa-bars text-xl';
                        }
                    }
                });
            }
            
            // Force map resize after everything is loaded (important for mobile)
            setTimeout(() => {
                if (map) {
                    map.invalidateSize();
                    console.log('🗺️ Initial map resize completed');
                    
                    // Additional resize for mobile devices
                    if (window.innerWidth <= 768) {
                        setTimeout(() => {
                            map.invalidateSize();
                            console.log('📱 Additional mobile map resize completed');
                        }, 1000);
                    }
                }
            }, 1000);
            
            // Start in real-time mode - show current positions with today's paths
            // Historical paths for other dates will be loaded when user applies filters
            console.log('🚀 Starting in real-time mode - showing current day data with paths');
        });

        /**
         * Store segments globally for centering functionality
         */
        let globalSegments = [];
        let currentActiveSegment = null;
        let isolatedPointMarkers = []; // Store isolated point markers
        
        /**
         * Determine which area a GPS point belongs to by checking warehouse polygons
         */
        function determineAreaForPoint(latitude, longitude) {
            let areaName = 'Unknown';
            
            if (warehouseLayer) {
                warehouseLayer.eachLayer(function(layer) {
                    if (layer.feature && layer.feature.geometry) {
                        // Check if point is inside this polygon using ray casting
                        const latLng = L.latLng(latitude, longitude);
                        if (isPointInPolygon(latLng, layer.feature.geometry.coordinates[0])) {
                            areaName = layer.feature.properties.name;
                            return false; // Break loop
                        }
                    }
                });
            }
            
            return areaName;
        }
        
        /**
         * Ray casting algorithm to check if point is inside polygon
         */
        function isPointInPolygon(latLng, polygon) {
            const x = latLng.lng;
            const y = latLng.lat;
            let inside = false;
            
            for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
                const xi = polygon[i][0];
                const yi = polygon[i][1];
                const xj = polygon[j][0];
                const yj = polygon[j][1];
                
                const intersect = ((yi > y) !== (yj > y)) && 
                    (x < (xj - xi) * (y - yi) / (yj - yi) + xi);
                if (intersect) inside = !inside;
            }
            
            return inside;
        }
        
        /**
         * Display isolated points (points not in any segment) as markers
         */
        function displayIsolatedPoints(allPoints, segments, dateLabel) {
            // Clear previous isolated point markers
            isolatedPointMarkers.forEach(marker => {
                if (map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            isolatedPointMarkers = [];
            
            // Get all points that are in segments
            const pointsInSegments = new Set();
            segments.forEach(segment => {
                segment.forEach(point => {
                    const key = `${point[0]},${point[1]}`;
                    pointsInSegments.add(key);
                });
            });
            
            // Find isolated points
            const isolatedPoints = allPoints.filter(point => {
                const key = `${point[0]},${point[1]}`;
                return !pointsInSegments.has(key);
            });
            
            console.log(`🔍 Found ${isolatedPoints.length} isolated points`);
            
            // Display each isolated point as a small marker
            isolatedPoints.forEach((point, index) => {
                // Determine area for this point
                const pointArea = determineAreaForPoint(point[0], point[1]);
                
                const marker = L.circleMarker([point[0], point[1]], {
                    radius: 5,
                    fillColor: '#FF6B6B',
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(map);
                
                // Add popup with info including area determination
                marker.bindPopup(`
                    <div class="p-2">
                        <h4 class="font-bold text-sm mb-1 text-orange-600">⚠️ Isolated Point</h4>
                        <div class="text-xs space-y-1">
                            <div><strong>Date:</strong> ${dateLabel}</div>
                            <div><strong>Area:</strong> <span class="${pointArea === 'Unknown' ? 'text-red-600 font-semibold' : 'text-green-600 font-semibold'}">${pointArea}</span></div>
                            <div><strong>Latitude:</strong> ${point[0].toFixed(6)}</div>
                            <div><strong>Longitude:</strong> ${point[1].toFixed(6)}</div>
                            <div class="text-gray-600 italic mt-2">${pointArea === 'Unknown' ? 'Point error' : 'Point too far from cluster'}</div>
                        </div>
                    </div>
                `, {
                    maxWidth: 270,
                    className: 'isolated-point-popup'
                });
                
                isolatedPointMarkers.push(marker);
            });
            
            if (isolatedPoints.length > 0) {
                console.log(`✅ Displayed ${isolatedPoints.length} isolated points as red markers`);
            }
        }
        
        /**
         * Show segment selector dropdown
         */
        function showSegmentListPanel(segments, colors, dateLabel) {
            const container = document.getElementById('segment-selector-container');
            const selector = document.getElementById('segment-selector');
            const infoDiv = document.getElementById('segment-info');
            
            if (!container || !selector || !infoDiv) return;
            
            // Clear existing options (keep the first default option)
            selector.innerHTML = '<option value="">-- Select Segment to View --</option>';
            
            // Calculate total points
            const visiblePoints = segments.filter(s => s.length >= 2).reduce((sum, seg) => sum + seg.length, 0);
            const totalSegments = segments.filter(s => s.length >= 2).length;
            const isolatedCount = isolatedPointMarkers.length;
            
            // Store segment data for later use
            window.segmentData = {
                segments: segments,
                colors: colors,
                dateLabel: dateLabel
            };
            
            // Create options for each segment
            segments.forEach((seg, idx) => {
                if (seg.length >= 2) {
                    const color = colors[idx % colors.length];
                    const option = document.createElement('option');
                    option.value = idx;
                    option.textContent = `Segment ${idx + 1} (${seg.length} points)`;
                    option.setAttribute('data-color', color);
                    selector.appendChild(option);
                }
            });
            
            // Update info text
            infoDiv.innerHTML = `
                <strong>📅 Date:</strong> ${dateLabel}<br>
                <strong>Total Segments:</strong> ${totalSegments}<br>
                <strong>Visible Points:</strong> ${visiblePoints}
                ${isolatedCount > 0 ? `<br><span class="text-orange-600" style="font-weight: 600;">⚠️ ${isolatedCount} isolated point${isolatedCount > 1 ? 's' : ''}</span>` : ''}
            `;
            
            // Show container
            container.style.display = 'block';
            
            console.log(`📋 Segment selector shown with ${totalSegments} segments`);
        }
        
        /**
         * Handle segment selection change
         */
        window.onSegmentChange = function(value) {
            if (value === '') {
                // Reset view - fit all segments
                if (globalSegments && globalSegments.length > 0) {
                    const allBounds = L.latLngBounds();
                    globalSegments.forEach(seg => {
                        if (seg.length >= 2) {
                            seg.forEach(point => {
                                allBounds.extend(point);
                            });
                        }
                    });
                    if (allBounds.isValid()) {
                        map.fitBounds(allBounds, { padding: [50, 50] });
                    }
                }
                currentActiveSegment = null;
                console.log('🔄 Reset to view all segments');
            } else {
                // Center on selected segment
                const segmentIndex = parseInt(value);
                centerOnSegment(segmentIndex);
            }
        };
        
        /**
         * Center map on specific segment
         * @param {number} segmentIndex - Index of the segment to center on
         */
        window.centerOnSegment = function(segmentIndex) {
            if (globalSegments && globalSegments[segmentIndex]) {
                const segment = globalSegments[segmentIndex];
                if (segment.length >= 2) {
                    currentActiveSegment = segmentIndex;
                    
                    // Update select dropdown to show selected segment
                    const selector = document.getElementById('segment-selector');
                    if (selector) {
                        selector.value = segmentIndex;
                    }
                    
                    // Create bounds for the segment
                    const bounds = L.latLngBounds(segment);
                    
                    // Fit map to segment bounds with padding
                    map.fitBounds(bounds, { 
                        padding: [50, 50],
                        maxZoom: 18
                    });
                    
                    // Get segment color for visual feedback
                    const color = window.segmentColors ? window.segmentColors[segmentIndex % window.segmentColors.length] : '#3b82f6';
                    
                    // Update info div to show selected segment info
                    const infoDiv = document.getElementById('segment-info');
                    if (infoDiv && window.segmentData) {
                        const isolatedCount = isolatedPointMarkers.length;
                        infoDiv.innerHTML = `
                            <strong>📅 Date:</strong> ${window.segmentData.dateLabel}<br>
                            <strong>Selected:</strong> <span style="color: ${color}; font-weight: 700;">Segment ${segmentIndex + 1}</span><br>
                            <strong>Points in Segment:</strong> ${segment.length}
                            ${isolatedCount > 0 ? `<br><span class="text-orange-600" style="font-weight: 600;">⚠️ ${isolatedCount} isolated point${isolatedCount > 1 ? 's' : ''}</span>` : ''}
                        `;
                    }
                    
                    // Find and open the popup for this segment
                    const segmentKey = `filtered-segment-${segmentIndex}`;
                    if (forkliftPaths[segmentKey]) {
                        setTimeout(() => {
                            forkliftPaths[segmentKey].openPopup();
                        }, 300);
                    }
                    
                    console.log(`🎯 Centered on segment ${segmentIndex + 1} with ${segment.length} points`);
                }
            } else {
                console.warn(`⚠️ Segment ${segmentIndex} not found`);
            }
        };
        
        /**
         * Adjust color brightness
         * @param {string} color - Hex color code
         * @param {number} amount - Amount to adjust (-100 to 100)
         * @returns {string} Adjusted hex color
         */
        function adjustColorBrightness(color, amount) {
            // Remove # if present
            color = color.replace(/^#/, '');
            
            // Parse r, g, b values
            const num = parseInt(color, 16);
            let r = (num >> 16) + amount;
            let g = (num >> 8 & 0x00FF) + amount;
            let b = (num & 0x0000FF) + amount;
            
            // Ensure values stay within 0-255
            r = r > 255 ? 255 : r < 0 ? 0 : r;
            g = g > 255 ? 255 : g < 0 ? 0 : g;
            b = b > 255 ? 255 : b < 0 ? 0 : b;
            
            // Convert back to hex
            return '#' + (0x1000000 + (r << 16) + (g << 8) + b).toString(16).slice(1);
        }
        
        /**
         * Display isolated points for a specific day
         * @returns {number} Count of isolated points displayed
         */
        function displayIsolatedPointsForDay(allPoints, segments, dateLabel, dayIndex) {
            // Clear previous isolated point markers for this day
            const dayIsolatedMarkers = isolatedPointMarkers.filter(marker => 
                marker.options && marker.options.dayIndex === dayIndex
            );
            dayIsolatedMarkers.forEach(marker => {
                if (map.hasLayer(marker)) {
                    map.removeLayer(marker);
                }
            });
            isolatedPointMarkers = isolatedPointMarkers.filter(marker => 
                !(marker.options && marker.options.dayIndex === dayIndex)
            );
            
            // Get all points that are in segments
            const pointsInSegments = new Set();
            segments.forEach(segment => {
                segment.forEach(point => {
                    const key = `${point[0]},${point[1]}`;
                    pointsInSegments.add(key);
                });
            });
            
            // Find isolated points
            const isolatedPoints = allPoints.filter(point => {
                const key = `${point[0]},${point[1]}`;
                return !pointsInSegments.has(key);
            });
            
            console.log(`🔍 Day ${dayIndex + 1}: Found ${isolatedPoints.length} isolated points`);
            
            // Display each isolated point as a small marker
            isolatedPoints.forEach((point, index) => {
                // Determine area for this point
                const pointArea = determineAreaForPoint(point[0], point[1]);
                
                const marker = L.circleMarker([point[0], point[1]], {
                    radius: 5,
                    fillColor: '#FF6B6B',
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.8,
                    dayIndex: dayIndex // Store day index for cleanup
                }).addTo(map);
                
                // Add popup with info including area determination
                marker.bindPopup(`
                    <div class="p-2">
                        <h4 class="font-bold text-sm mb-1 text-orange-600">⚠️ Isolated Point</h4>
                        <div class="text-xs space-y-1">
                            <div><strong>Date:</strong> ${dateLabel}</div>
                            <div><strong>Area:</strong> <span class="${pointArea === 'Unknown' ? 'text-red-600 font-semibold' : 'text-green-600 font-semibold'}">${pointArea}</span></div>
                            <div><strong>Latitude:</strong> ${point[0].toFixed(6)}</div>
                            <div><strong>Longitude:</strong> ${point[1].toFixed(6)}</div>
                            <div class="text-gray-600 italic mt-2">${pointArea === 'Unknown' ? 'Point error' : 'Point too far from cluster'}</div>
                        </div>
                    </div>
                `, {
                    maxWidth: 270,
                    className: 'isolated-point-popup'
                });
                
                isolatedPointMarkers.push(marker);
            });
            
            if (isolatedPoints.length > 0) {
                console.log(`✅ Day ${dayIndex + 1}: Displayed ${isolatedPoints.length} isolated points as red markers`);
            }
            
            // Return the count of isolated points
            return isolatedPoints.length;
        }
        
        /**
         * Show day selector dropdown for multi-day view with segment options
         * @param {Array} allDaySegments - Array of day segment data
         * @param {Array} dayColors - Array of colors for each day
         */
        function showDaySelectorWithSegments(allDaySegments, dayColors) {
            const container = document.getElementById('day-selector-container');
            const selector = document.getElementById('day-selector');
            const infoDiv = document.getElementById('day-info');
            
            if (!container || !selector || !infoDiv) return;
            
            // Clear existing options (keep the first default option)
            selector.innerHTML = '<option value="">-- View All Days --</option>';
            
            // Store day segment data globally for later use
            window.daySegmentData = {
                allDaySegments: allDaySegments,
                dayColors: dayColors
            };
            
            let totalPoints = 0;
            let totalSegments = 0;
            
            // Create options for each day with segment info
            allDaySegments.forEach((dayData, dayIndex) => {
                const color = dayColors[dayIndex % dayColors.length];
                const segmentCount = dayData.segments.length;
                const dayPoints = dayData.segments.reduce((sum, seg) => sum + seg.length, 0);
                const isolatedCount = dayData.isolatedPointsCount || 0;
                
                const option = document.createElement('option');
                option.value = `day-${dayIndex}`;
                option.textContent = `${dayData.dayLabel}`;
                option.setAttribute('data-color', color);
                option.setAttribute('data-day-index', dayIndex);
                option.style.fontWeight = 'bold';
                option.style.backgroundColor = '#f3f4f6';
                selector.appendChild(option);
                
                totalPoints += dayPoints;
                totalSegments += segmentCount;
                
                // Add segment sub-options
                dayData.segments.forEach((segment, segmentIndex) => {
                    const segmentOption = document.createElement('option');
                    segmentOption.value = `day-${dayIndex}-segment-${segmentIndex}`;
                    segmentOption.textContent = `  └─ Segment ${segmentIndex + 1} (${segment.length} points)`;
                    segmentOption.setAttribute('data-color', dayData.colors[segmentIndex % dayData.colors.length]);
                    segmentOption.setAttribute('data-day-index', dayIndex);
                    segmentOption.setAttribute('data-segment-index', segmentIndex);
                    selector.appendChild(segmentOption);
                });
            });
            
            // Update info text
            infoDiv.innerHTML = `
                <strong>📊 Total Days:</strong> ${allDaySegments.length}<br>
                <strong>Total Segments:</strong> ${totalSegments}<br>
                <strong>Total Points:</strong> ${totalPoints}
            `;
            
            // Show container
            container.style.display = 'block';
            
            console.log(`📅 Day selector with segments shown: ${allDaySegments.length} days, ${totalSegments} segments`);
        }
        
        /**
         * Handle day/segment selection change for multi-day view
         */
        window.onDayChange = function(value) {
            if (!window.daySegmentData) {
                console.warn('⚠️ No day segment data available');
                return;
            }
            
            if (value === '') {
                // Reset view - show all days and segments
                const allBounds = L.latLngBounds();
                window.daySegmentData.allDaySegments.forEach(dayData => {
                    dayData.segments.forEach(segment => {
                        segment.forEach(point => {
                            allBounds.extend(point);
                        });
                    });
                });
                
                if (allBounds.isValid()) {
                    map.fitBounds(allBounds, { padding: [50, 50] });
                }
                
                // Show all polylines
                Object.keys(forkliftPaths).forEach(key => {
                    if (key.startsWith('filtered-day')) {
                        forkliftPaths[key].setStyle({ opacity: 0.8, weight: 4 });
                    }
                });
                
                // Show all isolated points
                isolatedPointMarkers.forEach(marker => {
                    if (!map.hasLayer(marker)) {
                        map.addLayer(marker);
                    }
                });
                
                // Update info
                const totalDays = window.daySegmentData.allDaySegments.length;
                const totalSegments = window.daySegmentData.allDaySegments.reduce((sum, day) => sum + day.segments.length, 0);
                const totalPoints = window.daySegmentData.allDaySegments.reduce((sum, day) => 
                    sum + day.segments.reduce((segSum, seg) => segSum + seg.length, 0), 0);
                
                const infoDiv = document.getElementById('day-info');
                if (infoDiv) {
                    infoDiv.innerHTML = `
                        <strong>📊 Total Days:</strong> ${totalDays}<br>
                        <strong>Total Segments:</strong> ${totalSegments}<br>
                        <strong>Total Points:</strong> ${totalPoints}
                    `;
                }
                
                console.log('🔄 Reset to view all days and segments');
            } else if (value.startsWith('day-') && !value.includes('-segment-')) {
                // Center on selected day (show all segments of that day)
                const dayIndex = parseInt(value.split('-')[1]);
                centerOnDayWithSegments(dayIndex);
            } else if (value.includes('-segment-')) {
                // Center on selected segment
                const parts = value.split('-');
                const dayIndex = parseInt(parts[1]);
                const segmentIndex = parseInt(parts[3]);
                centerOnDaySegment(dayIndex, segmentIndex);
            }
        };
        
        /**
         * Center map on specific day (show all segments of that day)
         * @param {number} dayIndex - Index of the selected day
         */
        window.centerOnDayWithSegments = function(dayIndex) {
            if (!window.daySegmentData || !window.daySegmentData.allDaySegments[dayIndex]) {
                console.warn(`⚠️ Day ${dayIndex} not found`);
                return;
            }
            
            const dayData = window.daySegmentData.allDaySegments[dayIndex];
            const dayColor = window.daySegmentData.dayColors[dayIndex % window.daySegmentData.dayColors.length];
            
            // Create bounds for all segments of this day
            const bounds = L.latLngBounds();
            dayData.segments.forEach(segment => {
                segment.forEach(point => {
                    bounds.extend(point);
                });
            });
            
            // Include isolated points for this day in bounds calculation
            const dayIsolatedPoints = isolatedPointMarkers.filter(marker => 
                marker.options && marker.options.dayIndex === dayIndex
            );
            if (dayIsolatedPoints.length > 0) {
                dayIsolatedPoints.forEach(marker => {
                    bounds.extend(marker.getLatLng());
                });
                console.log(`📍 Including ${dayIsolatedPoints.length} isolated points in day ${dayIndex + 1} bounds`);
            }
            
            // Fit map to day bounds with padding
            map.fitBounds(bounds, { 
                padding: [50, 50],
                maxZoom: 16
            });
            
            // Highlight this day's segments, dim others
            Object.keys(forkliftPaths).forEach(key => {
                if (key.startsWith(`filtered-day${dayIndex}-segment`)) {
                    forkliftPaths[key].setStyle({ opacity: 0.8, weight: 5 });
                } else if (key.startsWith('filtered-day')) {
                    forkliftPaths[key].setStyle({ opacity: 0.2, weight: 3 });
                }
            });
            
            // Show only isolated points for this day, hide others
            isolatedPointMarkers.forEach(marker => {
                if (marker.options && marker.options.dayIndex === dayIndex) {
                    // Show isolated points for this day
                    if (!map.hasLayer(marker)) {
                        map.addLayer(marker);
                    }
                } else {
                    // Hide isolated points from other days
                    if (map.hasLayer(marker)) {
                        map.removeLayer(marker);
                    }
                }
            });
            
            // Update info div
            const infoDiv = document.getElementById('day-info');
            if (infoDiv) {
                const segmentCount = dayData.segments.length;
                const totalPoints = dayData.segments.reduce((sum, seg) => sum + seg.length, 0);
                const isolatedCount = dayData.isolatedPointsCount || 0;
                
                infoDiv.innerHTML = `
                    <strong>📅 Selected Day:</strong><br>
                    <span style="color: ${dayColor}; font-weight: 700;">${dayData.dayLabel}</span><br>
                    <strong>Segments:</strong> ${segmentCount}<br>
                    <strong>Total Points:</strong> ${totalPoints}<br>
                    ${isolatedCount > 0 ? `<strong>⚠️ Isolated Points:</strong> <span class="text-orange-600 font-semibold">${isolatedCount}</span><br>` : ''}
                    <div class="flex items-center mt-2">
                        <div class="w-4 h-4 rounded mr-2" style="background-color: ${dayColor}"></div>
                        <span class="text-xs">Day ${dayIndex + 1} Color</span>
                    </div>
                `;
            }
            
            // Open popup for the first segment of this day
            if (dayData.segments.length > 0) {
                const firstSegmentKey = `filtered-day${dayIndex}-segment0`;
                if (forkliftPaths[firstSegmentKey]) {
                    setTimeout(() => {
                        forkliftPaths[firstSegmentKey].openPopup();
                    }, 300);
                }
            }
            
            console.log(`🎯 Centered on day ${dayData.dayLabel} with ${dayData.segments.length} segments${dayIsolatedPoints.length > 0 ? ` and ${dayIsolatedPoints.length} isolated points` : ''}`);
        };
        
        /**
         * Center map on specific segment within a day
         * @param {number} dayIndex - Index of the day
         * @param {number} segmentIndex - Index of the segment within the day
         */
        window.centerOnDaySegment = function(dayIndex, segmentIndex) {
            if (!window.daySegmentData || !window.daySegmentData.allDaySegments[dayIndex]) {
                console.warn(`⚠️ Day ${dayIndex} not found`);
                return;
            }
            
            const dayData = window.daySegmentData.allDaySegments[dayIndex];
            if (!dayData.segments[segmentIndex]) {
                console.warn(`⚠️ Segment ${segmentIndex} not found in day ${dayIndex}`);
                return;
            }
            
            const segment = dayData.segments[segmentIndex];
            const segmentColor = dayData.colors[segmentIndex % dayData.colors.length];
            
            // Create bounds for the segment
            const bounds = L.latLngBounds(segment);
            
            // Fit map to segment bounds with padding (isolated points not included)
            map.fitBounds(bounds, { 
                padding: [50, 50],
                maxZoom: 18
            });
            
            // Highlight this segment, dim others
            Object.keys(forkliftPaths).forEach(key => {
                if (key === `filtered-day${dayIndex}-segment${segmentIndex}`) {
                    forkliftPaths[key].setStyle({ opacity: 0.8, weight: 6 });
                } else if (key.startsWith(`filtered-day${dayIndex}-segment`)) {
                    forkliftPaths[key].setStyle({ opacity: 0.3, weight: 4 });
                } else if (key.startsWith('filtered-day')) {
                    forkliftPaths[key].setStyle({ opacity: 0.1, weight: 2 });
                }
            });
            
            // Show only isolated points for this day, hide others
            isolatedPointMarkers.forEach(marker => {
                if (marker.options && marker.options.dayIndex === dayIndex) {
                    // Show isolated points for this day
                    if (!map.hasLayer(marker)) {
                        map.addLayer(marker);
                    }
                } else {
                    // Hide isolated points from other days
                    if (map.hasLayer(marker)) {
                        map.removeLayer(marker);
                    }
                }
            });
            
            // Update info div
            const infoDiv = document.getElementById('day-info');
            if (infoDiv) {
                const segmentLat = segment.length > 0 ? segment[segment.length - 1][0] : null;
                const segmentLng = segment.length > 0 ? segment[segment.length - 1][1] : null;
                const segmentArea = (segmentLat && segmentLng) ? determineAreaForPoint(segmentLat, segmentLng) : 'N/A';
                const areaColor = segmentArea === 'Unknown' ? '#ef4444' : '#22c55e';
                
                infoDiv.innerHTML = `
                    <strong>📅 Day:</strong> ${dayData.dayLabel}<br>
                    <strong>Selected Segment:</strong> <span style="color: ${segmentColor}; font-weight: 700;">${segmentIndex + 1}</span><br>
                    <strong>Points:</strong> ${segment.length}<br>
                    <strong>Area:</strong> <span style="color: ${areaColor}; font-weight: ${segmentArea === 'Unknown' ? 'bold' : 'normal'};">${segmentArea}</span><br>
                    <div class="flex items-center mt-2">
                        <div class="w-4 h-4 rounded mr-2" style="background-color: ${segmentColor}; border: 2px solid white;"></div>
                        <span class="text-xs">Segment Color</span>
                    </div>
                `;
            }
            
            // Open popup for this segment
            const segmentKey = `filtered-day${dayIndex}-segment${segmentIndex}`;
            if (forkliftPaths[segmentKey]) {
                setTimeout(() => {
                    forkliftPaths[segmentKey].openPopup();
                }, 300);
            }
            
            console.log(`🎯 Centered on day ${dayData.dayLabel}, segment ${segmentIndex + 1} with ${segment.length} points`);
        };

        window.addEventListener('beforeunload', function() {
            if (trackingInterval) {
                clearInterval(trackingInterval);
            }
        });
    </script>

    <!-- Footer -->
    <footer class="nav-gradient text-white py-3">
        <div class="container mx-auto px-6 text-center">
            <p class="text-sm opacity-90">
                &copy; {{ date('Y') }} <a href="https://atlasdigitalize.com/" class="hover:text-blue-200 transition-colors duration-200">CV. Atlas Digital Cipta Teknologi</a>. All rights reserved.
            </p>
        </div>
    </footer>
</body>
</html>