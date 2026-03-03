/**
 * BirdieChaser Gurdy Map Marquee
 * 
 * Creates vintage theater marquee effect around the Where's Gurdy map
 * Loaded conditionally on page ID 527 only
 * 
 * @package BirdieChaser
 * @since 2.0.0
 */

(function() {
    'use strict';
    
    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        // Find the map container
        var mapContainer = document.querySelector('.wpgmza_map') || 
                          document.querySelector('[data-map-id="2"]') || 
                          document.querySelector('.wpgmza-map');
        
        if (!mapContainer) return;
        
        // Create wrapper elements
        var wrapper = document.createElement('div');
        wrapper.className = 'gurdy-marquee-wrapper';
        
        // Create banner
        var banner = document.createElement('div');
        banner.className = 'gurdy-banner';
        banner.innerHTML = '<h2>Where\'s Gurdy?</h2>';
        
        // Create lights container
        var lights = document.createElement('div');
        lights.className = 'gurdy-lights';
        
        // Create inner frame (dark stroke around map area)
        var innerFrame = document.createElement('div');
        innerFrame.className = 'gurdy-inner-frame';
        
        // Create map container div
        var mapWrapper = document.createElement('div');
        mapWrapper.className = 'gurdy-map-container';
        
        // Get parent and insert wrapper
        var parent = mapContainer.parentNode;
        
        // Wrap the map
        parent.insertBefore(wrapper, mapContainer);
        wrapper.appendChild(banner);
        wrapper.appendChild(lights);
        wrapper.appendChild(innerFrame);
        wrapper.appendChild(mapWrapper);
        mapWrapper.appendChild(mapContainer);
        
        // Generate light bulbs around the frame
        generateLights(lights, wrapper);
        
        // Create legend inside the map container
        createLegend(mapWrapper);
    });
    
    /**
     * Generate individual light bulbs with radial gradient styling
     * Positions bulbs responsively around the marquee frame
     */
    function generateLights(container, wrapper) {
        var rect = wrapper.getBoundingClientRect();
        var viewportWidth = window.innerWidth;
        
        // Responsive bulb size and margins
        // cornerMargin positions corner lights in center of inner stroke
        // sideMargin positions row/column lights on outer frame
        var bulbSize, cornerMargin, sideMargin;
        
        if (viewportWidth <= 480) {
            bulbSize = 10;
            cornerMargin = 18;
            sideMargin = 14;
        } else if (viewportWidth <= 768) {
            bulbSize = 12;
            cornerMargin = 24;
            sideMargin = 18;
        } else if (viewportWidth <= 1024) {
            bulbSize = 14;
            cornerMargin = 28;
            sideMargin = 22;
        } else {
            bulbSize = 16;
            cornerMargin = 32;
            sideMargin = 25;
        }
        
        // Corner positions (inside inner stroke)
        var cornerLeft = cornerMargin - (bulbSize / 2);
        var cornerRight = rect.width - cornerMargin - (bulbSize / 2);
        var cornerTop = cornerMargin - (bulbSize / 2);
        var cornerBottom = rect.height - cornerMargin - (bulbSize / 2);
        
        // Side positions (on outer frame)
        var sideLeft = sideMargin - (bulbSize / 2);
        var sideRight = rect.width - sideMargin - (bulbSize / 2);
        var sideTop = sideMargin - (bulbSize / 2);
        var sideBottom = rect.height - sideMargin - (bulbSize / 2);
        
        // Place corner lights first (inside inner stroke)
        createBulb(container, cornerLeft, cornerTop, bulbSize);      // Top-left
        createBulb(container, cornerRight, cornerTop, bulbSize);     // Top-right
        createBulb(container, cornerLeft, cornerBottom, bulbSize);   // Bottom-left
        createBulb(container, cornerRight, cornerBottom, bulbSize);  // Bottom-right
        
        // Calculate even spacing for half as many lights (based on side positions)
        var horizontalDistance = sideRight - sideLeft;
        var verticalDistance = sideBottom - sideTop;
        
        // Target roughly half the original density (double the spacing)
        var targetSpacing = viewportWidth <= 480 ? 36 : 
                           viewportWidth <= 768 ? 44 : 
                           viewportWidth <= 1024 ? 50 : 56;
        
        // Calculate number of lights between corners (excluding corners)
        var horizontalCount = Math.round(horizontalDistance / targetSpacing) - 1;
        var verticalCount = Math.round(verticalDistance / targetSpacing) - 1;
        
        // Ensure at least 1 light between corners if space allows
        horizontalCount = Math.max(horizontalCount, 1);
        verticalCount = Math.max(verticalCount, 1);
        
        // Calculate actual even spacing
        var hSpacing = horizontalDistance / (horizontalCount + 1);
        var vSpacing = verticalDistance / (verticalCount + 1);
        
        // Top row (between corners, on outer frame)
        for (var i = 1; i <= horizontalCount; i++) {
            createBulb(container, sideLeft + (i * hSpacing), sideTop, bulbSize);
        }
        
        // Bottom row (between corners, on outer frame)
        for (var i = 1; i <= horizontalCount; i++) {
            createBulb(container, sideLeft + (i * hSpacing), sideBottom, bulbSize);
        }
        
        // Left column (between corners, on outer frame)
        for (var i = 1; i <= verticalCount; i++) {
            createBulb(container, sideLeft, sideTop + (i * vSpacing), bulbSize);
        }
        
        // Right column (between corners, on outer frame)
        for (var i = 1; i <= verticalCount; i++) {
            createBulb(container, sideRight, sideTop + (i * vSpacing), bulbSize);
        }
    }
    
    /**
     * Create a single light bulb element
     */
    function createBulb(container, x, y, size) {
        var bulb = document.createElement('div');
        bulb.className = 'gurdy-light';
        bulb.style.left = x + 'px';
        bulb.style.top = y + 'px';
        if (size !== 16) {
            bulb.style.width = size + 'px';
            bulb.style.height = size + 'px';
        }
        container.appendChild(bulb);
    }
    
    /**
     * Create the map legend with pin status indicators
     * On mobile, legend is placed outside the wrapper; on desktop, inside mapWrapper
     */
    function createLegend(mapWrapper) {
        var legend = document.createElement('div');
        legend.className = 'gurdy-legend';
        legend.innerHTML = 
            '<div class="gurdy-legend-title">Legend</div>' +
            '<div class="gurdy-legend-items">' +
                '<div class="gurdy-legend-item">' +
                    '<img src="https://birdiechaser.com/wp-content/uploads/2026/02/gurdy-map-pin-scanned-small.png" alt="Come Find Gurdy" class="gurdy-legend-icon">' +
                    '<span class="gurdy-legend-label">COME FIND<br>GURDY!</span>' +
                '</div>' +
                '<div class="gurdy-legend-item">' +
                    '<img src="https://birdiechaser.com/wp-content/uploads/2026/02/gurdy-map-pin-not-scanned-small.png" alt="Coming Soon" class="gurdy-legend-icon">' +
                    '<span class="gurdy-legend-label">COMING<br>SOON</span>' +
                '</div>' +
            '</div>';
        
        // On mobile (768px and below), place legend OUTSIDE the marquee wrapper
        // On desktop, place inside mapWrapper for absolute positioning
        var wrapper = document.querySelector('.gurdy-marquee-wrapper');
        if (window.innerWidth <= 768 && wrapper && wrapper.parentNode) {
            wrapper.parentNode.insertBefore(legend, wrapper.nextSibling);
        } else {
            mapWrapper.appendChild(legend);
        }
    }
    
    // Recalculate lights on window resize
    var resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            var lights = document.querySelector('.gurdy-lights');
            var wrapper = document.querySelector('.gurdy-marquee-wrapper');
            if (lights && wrapper) {
                lights.innerHTML = '';
                generateLights(lights, wrapper);
            }
        }, 250);
    });
    
    /**
     * Flyout Panel Enhancement
     * Captures marker icon from clicks and displays it with category in the panel
     */
    
    // Store the last clicked marker's icon URL
    var lastClickedMarkerIcon = null;
    var lastEnhancedMarkerId = null;
    
    // Intercept clicks on map markers to capture the icon
    function setupMarkerClickCapture() {
        // Capture clicks on Leaflet markers
        document.addEventListener('click', function(e) {
            var markerImg = e.target.closest('.leaflet-marker-icon') || 
                           e.target.closest('.leaflet-marker-pane img') ||
                           e.target.closest('[class*="marker"] img');
            
            if (markerImg) {
                // Get the icon src from the clicked marker or its children
                var imgSrc = markerImg.src || markerImg.querySelector('img')?.src;
                if (imgSrc) {
                    lastClickedMarkerIcon = imgSrc;
                }
            }
        }, true); // Use capture phase to get it before WP Go Maps
        
        // Also watch for marker element changes in Leaflet pane
        var leafletPane = document.querySelector('.leaflet-marker-pane');
        if (leafletPane) {
            leafletPane.addEventListener('click', function(e) {
                if (e.target.tagName === 'IMG') {
                    lastClickedMarkerIcon = e.target.src;
                }
            }, true);
        }
    }
    
    function enhanceFlyoutPanel() {
        // Find the panel info window content
        var panelView = document.querySelector('.wpgmza-panel-info-window.wpgmza-panel-view') ||
                       document.querySelector('.wpgmza-panel-info-window .wpgmza-panel-view') ||
                       document.querySelector('.wpgmza-panel-info-window') ||
                       document.querySelector('.wpgmza-modern-marker-listing-marker-view');
        if (!panelView) return;
        
        // Get the current marker ID from the panel
        var markerId = panelView.getAttribute('data-marker-id');
        
        // Check if we've already enhanced THIS specific marker
        var existingContent = panelView.querySelector('.gurdy-flyout-content');
        if (existingContent && lastEnhancedMarkerId === markerId) {
            return; // Already enhanced this marker
        }
        
        // Remove any previous enhancement (switching to different marker)
        if (existingContent) {
            existingContent.remove();
        }
        
        // Re-show any previously hidden category elements
        var hiddenCats = panelView.querySelectorAll('.wpgmza-categories[style*="display"]');
        hiddenCats.forEach(function(el) { el.style.display = ''; });
        
        // Find key elements
        var title = panelView.querySelector('.wpgmza-title[data-name="title"]') ||
                   panelView.querySelector('.wpgmza-title') || 
                   panelView.querySelector('.wpgmza-name');
                   
        var description = panelView.querySelector('.wpgmza-categories[data-name="categories"]') ||
                         panelView.querySelector('.wpgmza-categories');
        
        // Read category text (works even if element is hidden)
        var categoryText = description ? description.textContent.trim() : '';
        
        // Find the marker icon - try multiple methods
        var markerIconUrl = lastClickedMarkerIcon; // Use captured icon first
        
        // Method 2: Try WPGMZA's internal marker data
        if (!markerIconUrl && markerId && window.WPGMZA && WPGMZA.maps && WPGMZA.maps[0]) {
            var map = WPGMZA.maps[0];
            
            // Check markerLookupTable first
            if (map.markerLookupTable && map.markerLookupTable[markerId]) {
                var marker = map.markerLookupTable[markerId];
                markerIconUrl = marker.icon || marker.iconUrl || (marker.settings && marker.settings.icon);
            }
            
            // Fall back to markers array
            if (!markerIconUrl && map.markers) {
                for (var i = 0; i < map.markers.length; i++) {
                    var m = map.markers[i];
                    if (m.id == markerId || m.marker_id == markerId) {
                        markerIconUrl = m.icon || m.iconUrl || (m.settings && m.settings.icon);
                        break;
                    }
                }
            }
        }
        
        // Method 3: Find from Leaflet marker pane by scanning visible markers
        if (!markerIconUrl) {
            var allMarkerImgs = document.querySelectorAll('.leaflet-marker-pane img, .leaflet-marker-icon');
            if (allMarkerImgs.length > 0) {
                // Use the first one as ultimate fallback
                markerIconUrl = allMarkerImgs[0].src;
            }
        }
        
        // Only proceed if we have something to show
        if (!markerIconUrl && !categoryText) return;
        
        // Create container for enhanced content
        var contentWrapper = document.createElement('div');
        contentWrapper.className = 'gurdy-flyout-content';
        
        // Add marker icon at top (centered)
        if (markerIconUrl) {
            var iconWrapper = document.createElement('div');
            iconWrapper.className = 'gurdy-flyout-icon';
            var iconImg = document.createElement('img');
            iconImg.src = markerIconUrl;
            iconImg.alt = categoryText || 'Location marker';
            iconWrapper.appendChild(iconImg);
            contentWrapper.appendChild(iconWrapper);
        }
        
        // Add category/status text below icon
        if (categoryText) {
            var descWrapper = document.createElement('div');
            descWrapper.className = 'gurdy-flyout-status';
            descWrapper.textContent = categoryText;
            contentWrapper.appendChild(descWrapper);
            
            // Hide the original category element
            if (description) {
                description.style.display = 'none';
            }
        }
        
        // Insert the new content wrapper before the title
        if (title && title.parentNode) {
            title.parentNode.insertBefore(contentWrapper, title);
            lastEnhancedMarkerId = markerId; // Track which marker we enhanced
        }
    }
    
    /**
     * Watch for flyout panel changes using MutationObserver
     * Triggers enhancement when new content is loaded
     */
    function watchFlyoutPanel() {
        var leftStack = document.querySelector('.wpgmza-inner-stack.left');
        if (!leftStack) {
            // Try again after map loads
            setTimeout(watchFlyoutPanel, 1000);
            return;
        }
        
        // Setup marker click capture
        setupMarkerClickCapture();
        
        var observer = new MutationObserver(function(mutations) {
            var shouldEnhance = false;
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length > 0 || mutation.type === 'attributes') {
                    shouldEnhance = true;
                }
            });
            if (shouldEnhance) {
                // Small delay to let content render
                setTimeout(enhanceFlyoutPanel, 150);
            }
        });
        
        observer.observe(leftStack, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['data-marker-id']
        });
        
        // Also run once on load in case panel is already open
        setTimeout(enhanceFlyoutPanel, 500);
    }
    
    // Start watching for flyout panel after DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', watchFlyoutPanel);
    } else {
        watchFlyoutPanel();
    }
    
})();