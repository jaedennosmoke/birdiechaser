<?php
/**
 * Gurdy Scan Handler
 * Handles dynamic /scan/GURDYXXXX landing pages
 * 
 * WORKFLOW (Simplified):
 * - Course receives 7" Gurdy with QR code
 * - Course manager scans QR → sees registration form
 * - Submits form → marker changes from Cat 5 (Not Opted In) to Cat 6 (Opted In)
 * - Rescanning shows "already opted in" confirmation
 * 
 * Categories:
 *   Cat 5 = Not Opted In (COMING SOON on map)
 *   Cat 6 = Opted In (COME FIND GURDY on map)
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register rewrite rules for /scan/GURDYXXXX URLs
 */
add_action('init', 'gurdy_register_rewrite_rules');
function gurdy_register_rewrite_rules() {
    add_rewrite_rule(
        '^scan/([A-Z0-9]+)/?$',
        'index.php?pagename=scan&gurdy_code=$matches[1]',
        'top'
    );
}

/**
 * Register gurdy_code as a valid query variable
 */
add_filter('query_vars', 'gurdy_register_query_vars');
function gurdy_register_query_vars($vars) {
    $vars[] = 'gurdy_code';
    return $vars;
}

/**
 * Get course data from WP GO Maps by Gurdy code
 */
function gurdy_get_course_by_code($gurdy_code) {
    global $wpdb;
    
    $markers_table = $wpdb->prefix . 'wpgmza';
    $cf_values_table = $wpdb->prefix . 'wpgmza_markers_has_custom_fields';
    $cat_table = $wpdb->prefix . 'wpgmza_markers_has_categories';
    
    // Field ID 7 is the "code" custom field
    $marker = $wpdb->get_row($wpdb->prepare(
        "SELECT m.* 
         FROM {$markers_table} m
         INNER JOIN {$cf_values_table} cf ON m.id = cf.object_id
         WHERE cf.field_id = 7 AND cf.value = %s",
        $gurdy_code
    ));
    
    if (!$marker) {
        return false;
    }
    
    // Get all custom fields for this marker
    $custom_fields_raw = $wpdb->get_results($wpdb->prepare(
        "SELECT field_id, value FROM {$cf_values_table} WHERE object_id = %d",
        $marker->id
    ));
    
    // Map field IDs to names
    $field_map = array(
        1 => 'gurdy_id',
        2 => 'course_phone_old',
        3 => 'status',
        4 => 'winner_name',
        5 => 'winner_city',
        6 => 'winner_email',
        7 => 'code',
        8 => 'scan_url',
        9 => 'tier1',
        10 => 'course_phone',
        11 => 'website_display',
        12 => 'gurdy_requested'
    );
    
    $custom_fields = array();
    foreach ($custom_fields_raw as $cf) {
        $field_name = isset($field_map[$cf->field_id]) ? $field_map[$cf->field_id] : 'field_' . $cf->field_id;
        $custom_fields[$field_name] = $cf->value;
    }
    
    // Get category from relationship table
    $category = $wpdb->get_var($wpdb->prepare(
        "SELECT category_id FROM {$cat_table} WHERE marker_id = %d LIMIT 1",
        $marker->id
    ));
    
    return array(
        'id'            => $marker->id,
        'title'         => $marker->title,
        'address'       => $marker->address,
        'description'   => $marker->description,
        'link'          => $marker->link,
        'category'      => $category ? $category : $marker->category,
        'custom_fields' => $custom_fields
    );
}

/**
 * ==========================================================
 * MAIN SHORTCODE: [gurdy_course_info]
 * Two states: show form (Cat 5) or already opted in (Cat 6+)
 * ==========================================================
 */
add_shortcode('gurdy_course_info', 'gurdy_course_info_shortcode');
function gurdy_course_info_shortcode() {
    $gurdy_code = strtoupper(get_query_var('gurdy_code'));
    
    // No code in URL
    if (empty($gurdy_code)) {
        return gurdy_error_message(
            'No Gurdy Code Found',
            'This page requires a valid Gurdy code in the URL. Please scan your Gurdy QR code to access this page.'
        );
    }
    
    // Invalid format
    if (!preg_match('/^GURDY[0-9]{4}$/', $gurdy_code)) {
        return gurdy_error_message(
            'Invalid Gurdy Code',
            'The code "' . esc_html($gurdy_code) . '" is not a valid Gurdy code. Please check your QR code and try again.'
        );
    }
    
    // Look up course in database
    $course = gurdy_get_course_by_code($gurdy_code);
    
    if (!$course) {
        return gurdy_error_message(
            'Course Not Found',
            'We couldn\'t find a course associated with code "' . esc_html($gurdy_code) . '". Please contact support if you believe this is an error.'
        );
    }
    
    $category = $course['category'];
    $gurdy_requested = isset($course['custom_fields']['gurdy_requested']) ? $course['custom_fields']['gurdy_requested'] : '';
    
    // ALREADY OPTED IN: Category 6+ OR Category 5 with gurdy_requested = yes (safety net)
    if ($category == 6 || $category == 7 || ($category == 5 && $gurdy_requested === 'yes')) {
        return gurdy_render_opted_in($course);
    }
    
    // NOT YET OPTED IN: Category 5, no request — show registration form
    return gurdy_render_registration_form($course, $gurdy_code);
}

/**
 * ==========================================================
 * REGISTRATION FORM (Cat 5 → fills form → Cat 6)
 * ==========================================================
 */
function gurdy_render_registration_form($course, $gurdy_code) {
    ob_start();
    ?>
    <div class="gurdy-state-1-container">
        <!-- Brown Header -->
        <div class="gurdy-header">
            <h1>Welcome to The Great Gurdy Chase!</h1>
        </div>
        
        <!-- Green Course Banner -->
        <div class="gurdy-course-banner gurdy-state-1">
            <div class="gurdy-course-icon">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
            </div>
            <div class="gurdy-course-details">
                <span class="gurdy-course-label">You're registering</span>
                <h2 class="gurdy-course-name"><?php echo esc_html($course['title']); ?></h2>
                <?php if (!empty($course['address'])) : ?>
                    <p class="gurdy-course-address"><?php echo esc_html($course['address']); ?></p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Instructions -->
        <div class="gurdy-state-1-content">
            <p class="gurdy-intro"><strong>You just scanned Gurdy's QR code.</strong> That means your course is one step away from joining the hunt.</p>
            
            <p class="gurdy-subhead">Here's how it works:</p>
            
            <p>Fill out the form below to register your course. Once submitted, your course will go live on the map and golfers can start hunting for Gurdy! Hide your 7″ Gurdy somewhere on your property and let the chase begin.</p>
            
            <p><strong>The prize?</strong> One month of free green fees at your course, on us.</p>
            
            <p>It's free to participate. No catches. Just a fun way to drive foot traffic and give your golfers something to talk about.</p>
        </div>
    </div>
    
    <?php echo gurdy_get_shared_styles(); ?>
    <?php echo gurdy_get_registration_styles(); ?>
    <?php
    return ob_get_clean();
}

/**
 * ==========================================================
 * OPTED IN CONFIRMATION (shown when Cat 6+ or already submitted)
 * ==========================================================
 */
function gurdy_render_opted_in($course) {
    ob_start();
    ?>
    <div class="gurdy-state-container">
        <!-- Brown Header -->
        <div class="gurdy-header">
            <h1>Welcome to The Great Gurdy Chase!</h1>
        </div>
        
        <div class="gurdy-success-container">
            <div class="gurdy-success-banner">
                <div class="gurdy-success-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <h2 class="gurdy-success-title">You're In The Hunt!</h2>
                <p class="gurdy-success-text"><?php echo esc_html($course['title']); ?> is live on the map!</p>
                <p class="gurdy-success-subtext">Your course has been registered for The Great Gurdy Chase. Hide your Gurdy and let the hunt begin!</p>
            </div>
        </div>
    </div>
    
    <?php echo gurdy_get_shared_styles(); ?>
    <?php
    return ob_get_clean();
}

/**
 * ==========================================================
 * SHARED STYLES (used by all states)
 * ==========================================================
 */
function gurdy_get_shared_styles() {
    ob_start();
    ?>
    <style>
        /* State Container */
        .gurdy-state-container,
        .gurdy-state-1-container {
            background: #fbe8c6;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        
        /* Brown Header */
        .gurdy-header {
            background: linear-gradient(180deg, #412818 0%, #29170d 100%);
            padding: 28px 30px;
            text-align: center;
        }
        .gurdy-header h1 {
            font-family: 'Libre Baskerville', serif;
            font-size: clamp(1.5rem, 4vw, 2rem);
            font-weight: 700;
            color: #fbe8c6;
            margin: 0;
            line-height: 1.3;
        }
        
        /* Banner Styles */
        .gurdy-course-banner {
            display: flex;
            align-items: center;
            gap: 20px;
            color: #fff;
            padding: 24px 28px;
            border-radius: 12px;
            margin: 20px;
            margin-bottom: 0;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        .gurdy-state-1 {
            background: linear-gradient(135deg, #2d5016 0%, #4a7c23 100%);
        }
        .gurdy-course-icon {
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 50%;
            width: 72px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .gurdy-course-icon svg {
            stroke: #fff;
        }
        .gurdy-course-details {
            flex: 1;
        }
        .gurdy-course-label {
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.85;
            display: block;
            margin-bottom: 4px;
        }
        .gurdy-course-name {
            font-size: 24px;
            font-weight: 700;
            margin: 0 0 6px 0;
            line-height: 1.2;
            color: #fff;
        }
        .gurdy-course-address {
            font-size: 14px;
            margin: 0;
            opacity: 0.9;
        }
        
        /* Success Banner */
        .gurdy-success-container {
            padding: 30px;
        }
        .gurdy-success-banner {
            background: linear-gradient(135deg, #166534 0%, #22c55e 100%);
            color: #fff;
            padding: 40px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(22, 101, 52, 0.4);
        }
        .gurdy-success-icon {
            margin-bottom: 20px;
        }
        .gurdy-success-icon svg {
            stroke: #fff;
        }
        .gurdy-success-title {
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 12px 0;
            color: #fff;
        }
        .gurdy-success-text {
            font-size: 18px;
            margin: 0 0 8px 0;
            opacity: 0.95;
        }
        .gurdy-success-subtext {
            font-size: 14px;
            margin: 0;
            opacity: 0.85;
        }
        
        /* Mobile Responsive */
        @media (max-width: 480px) {
            .gurdy-header {
                padding: 24px 20px;
            }
            .gurdy-header h1 {
                font-size: 1.4rem;
            }
            .gurdy-course-banner {
                flex-direction: column;
                text-align: center;
                padding: 20px;
                margin: 15px;
            }
            .gurdy-course-name {
                font-size: 20px;
            }
            .gurdy-success-banner {
                padding: 30px 20px;
            }
            .gurdy-success-title {
                font-size: 24px;
            }
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * ==========================================================
 * REGISTRATION FORM STYLES
 * ==========================================================
 */
function gurdy_get_registration_styles() {
    ob_start();
    ?>
    <style>
        /* State 1 Container */
        .gurdy-state-1-container {
            background: #fbe8c6;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 24px;
        }
        
        /* Green Banner inside container */
        .gurdy-state-1-container .gurdy-course-banner {
            margin: 20px;
            margin-bottom: 0;
            border-radius: 10px;
        }
        
        /* Content area */
        .gurdy-state-1-content {
            padding: 24px 30px 30px;
        }
        .gurdy-state-1-content p {
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: #412818;
            margin: 0 0 16px 0;
        }
        .gurdy-state-1-content p:last-child {
            margin-bottom: 0;
        }
        .gurdy-state-1-content .gurdy-intro {
            font-size: 17px;
        }
        .gurdy-state-1-content .gurdy-subhead {
            font-style: italic;
            margin-top: 20px;
        }
        
        /* Style the CF7 form to match */
        .gurdy-state-1-container + .wpcf7,
        .page-id-scan .wpcf7 {
            background: #fbe8c6;
            padding: 0 30px 30px;
            border-radius: 0 0 16px 16px;
            margin-top: -20px;
        }
        
        /* Form labels */
        .gurdy-state-1-container + .wpcf7 label,
        .page-id-scan .wpcf7 label {
            font-family: 'Outfit', sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #412818;
            display: block;
            margin-bottom: 6px;
        }
        
        /* Form inputs */
        .gurdy-state-1-container + .wpcf7 input[type="text"],
        .gurdy-state-1-container + .wpcf7 input[type="email"],
        .gurdy-state-1-container + .wpcf7 input[type="tel"],
        .gurdy-state-1-container + .wpcf7 textarea,
        .gurdy-state-1-container + .wpcf7 select,
        .page-id-scan .wpcf7 input[type="text"],
        .page-id-scan .wpcf7 input[type="email"],
        .page-id-scan .wpcf7 input[type="tel"],
        .page-id-scan .wpcf7 textarea,
        .page-id-scan .wpcf7 select {
            width: 100%;
            padding: 14px 18px;
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            background: #fff;
            border: 2px solid #f2d8a2;
            border-radius: 25px;
            color: #412818;
            box-sizing: border-box;
            transition: border-color 0.2s ease;
            margin-bottom: 16px;
        }
        .gurdy-state-1-container + .wpcf7 input[type="text"]:focus,
        .gurdy-state-1-container + .wpcf7 input[type="email"]:focus,
        .gurdy-state-1-container + .wpcf7 input[type="tel"]:focus,
        .gurdy-state-1-container + .wpcf7 textarea:focus,
        .page-id-scan .wpcf7 input[type="text"]:focus,
        .page-id-scan .wpcf7 input[type="email"]:focus,
        .page-id-scan .wpcf7 input[type="tel"]:focus,
        .page-id-scan .wpcf7 textarea:focus {
            outline: none;
            border-color: #412818;
        }
        
        /* Checkbox styling */
        .gurdy-state-1-container + .wpcf7 .wpcf7-acceptance,
        .page-id-scan .wpcf7 .wpcf7-acceptance {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
            color: #412818;
            margin: 20px 0;
        }
        .gurdy-state-1-container + .wpcf7 .wpcf7-acceptance input[type="checkbox"],
        .page-id-scan .wpcf7 .wpcf7-acceptance input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin: 0;
            flex-shrink: 0;
        }
        
        /* Submit button */
        .gurdy-state-1-container + .wpcf7 input[type="submit"],
        .page-id-scan .wpcf7 input[type="submit"] {
            background: #b8a285;
            color: #412818;
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 16px 40px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        .gurdy-state-1-container + .wpcf7 input[type="submit"]:hover,
        .page-id-scan .wpcf7 input[type="submit"]:hover {
            background: #a08968;
        }
        
        /* Links in form */
        .gurdy-state-1-container + .wpcf7 a,
        .page-id-scan .wpcf7 a {
            color: #b8860b;
            text-decoration: underline;
        }
        
        /* Mobile adjustments */
        @media (max-width: 480px) {
            .gurdy-state-1-container .gurdy-course-banner {
                margin: 15px;
            }
            .gurdy-state-1-content {
                padding: 20px;
            }
            .gurdy-state-1-container + .wpcf7,
            .page-id-scan .wpcf7 {
                padding: 0 20px 20px;
            }
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * Generate error/info message HTML
 */
function gurdy_error_message($title, $message, $type = 'error') {
    $colors = array(
        'error'   => array('bg' => '#fef2f2', 'border' => '#ef4444', 'text' => '#991b1b', 'icon' => '#ef4444'),
        'info'    => array('bg' => '#eff6ff', 'border' => '#3b82f6', 'text' => '#1e40af', 'icon' => '#3b82f6'),
        'success' => array('bg' => '#f0fdf4', 'border' => '#22c55e', 'text' => '#166534', 'icon' => '#22c55e'),
    );
    $c = $colors[$type] ?? $colors['error'];
    
    $icons = array(
        'error'   => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>',
        'info'    => '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line>',
        'success' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>',
    );
    
    ob_start();
    ?>
    <div class="gurdy-state-container">
        <!-- Brown Header -->
        <div class="gurdy-header">
            <h1>Welcome to The Great Gurdy Chase!</h1>
        </div>
        
        <div class="gurdy-content-area" style="padding: 24px 30px 30px;">
            <div class="gurdy-message gurdy-message-<?php echo esc_attr($type); ?>">
                <div class="gurdy-message-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr($c['icon']); ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php echo $icons[$type]; ?>
                    </svg>
                </div>
                <div class="gurdy-message-content">
                    <h3 class="gurdy-message-title"><?php echo esc_html($title); ?></h3>
                    <p class="gurdy-message-text"><?php echo $message; ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php echo gurdy_get_shared_styles(); ?>
    <style>
        .gurdy-message {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 20px 24px;
            border-radius: 10px;
            border-left: 4px solid <?php echo esc_attr($c['border']); ?>;
            background: <?php echo esc_attr($c['bg']); ?>;
        }
        .gurdy-message-icon {
            flex-shrink: 0;
            margin-top: 2px;
        }
        .gurdy-message-content {
            flex: 1;
        }
        .gurdy-message-title {
            font-size: 18px;
            font-weight: 600;
            color: <?php echo esc_attr($c['text']); ?>;
            margin: 0 0 6px 0;
        }
        .gurdy-message-text {
            font-size: 14px;
            color: <?php echo esc_attr($c['text']); ?>;
            margin: 0;
            line-height: 1.5;
        }
    </style>
    <?php
    return ob_get_clean();
}

/**
 * Inject Gurdy code into hidden CF7 field
 * Only shows the CF7 form when marker is Cat 5 and not yet requested
 */
add_action('wp_footer', 'gurdy_populate_form_field');
function gurdy_populate_form_field() {
    $gurdy_code = strtoupper(get_query_var('gurdy_code'));
    
    if (empty($gurdy_code) || !preg_match('/^GURDY[0-9]{4}$/', $gurdy_code)) {
        return;
    }
    
    $course = gurdy_get_course_by_code($gurdy_code);
    
    // Only show CF7 form if Cat 5 and not yet requested
    $show_form = false;
    if ($course && $course['category'] == 5) {
        $gurdy_requested = isset($course['custom_fields']['gurdy_requested']) ? $course['custom_fields']['gurdy_requested'] : '';
        if ($gurdy_requested !== 'yes') {
            $show_form = true;
        }
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var field = document.querySelector('input[name="gurdy_code"]');
        if (field) {
            field.value = '<?php echo esc_js($gurdy_code); ?>';
        }
        
        <?php if (!$show_form) : ?>
        var form = document.querySelector('.wpcf7');
        if (form) {
            form.style.display = 'none';
        }
        <?php endif; ?>
    });
    </script>
    <?php
}

/**
 * ==========================================================
 * CF7 HANDLER: Form submission → Cat 5 to Cat 6
 * Sets gurdy_requested = yes AND switches category in one step
 * ==========================================================
 */
add_action('wpcf7_mail_sent', 'gurdy_update_marker_on_optin');
function gurdy_update_marker_on_optin($contact_form) {
    // Only process the Gurdy registration form
    $form_hash = $contact_form->hash();
    if ($form_hash !== 'e38355e') {
        return;
    }
    
    $submission = WPCF7_Submission::get_instance();
    if (!$submission) {
        return;
    }
    
    $posted_data = $submission->get_posted_data();
    $gurdy_code = sanitize_text_field($posted_data['gurdy_code']);
    
    if (empty($gurdy_code)) {
        error_log('Gurdy Opt-In Error: No gurdy_code in form submission');
        return;
    }
    
    $course = gurdy_get_course_by_code($gurdy_code);
    
    if (!$course) {
        error_log('Gurdy Opt-In Error: No marker found for code ' . $gurdy_code);
        return;
    }
    
    // Only process if still Cat 5 (not already opted in)
    if ($course['category'] != 5) {
        error_log('Gurdy Opt-In: Marker ' . $course['id'] . ' already category ' . $course['category'] . ', skipping');
        return;
    }
    
    global $wpdb;
    $marker_id = $course['id'];
    $cat_table = $wpdb->prefix . 'wpgmza_markers_has_categories';
    
    // 1. Set gurdy_requested = 'yes' (Field ID 12)
    gurdy_update_custom_field($marker_id, 12, 'yes');
    
    // 2. Switch category: Cat 5 (Not Opted In) → Cat 6 (Opted In)
    $wpdb->delete($cat_table, array('marker_id' => $marker_id, 'category_id' => 5), array('%d', '%d'));
    $wpdb->insert($cat_table, array('marker_id' => $marker_id, 'category_id' => 6), array('%d', '%d'));
    
    error_log('Gurdy Opt-In Success: Marker ' . $marker_id . ' updated from Cat 5 to Cat 6 for code ' . $gurdy_code);
}

/**
 * Helper function to update or insert a custom field value
 */
function gurdy_update_custom_field($marker_id, $field_id, $value) {
    global $wpdb;
    $cf_table = $wpdb->prefix . 'wpgmza_markers_has_custom_fields';
    
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$cf_table} WHERE object_id = %d AND field_id = %d",
        $marker_id,
        $field_id
    ));
    
    if ($exists) {
        $wpdb->update(
            $cf_table,
            array('value' => $value),
            array('object_id' => $marker_id, 'field_id' => $field_id),
            array('%s'),
            array('%d', '%d')
        );
    } else {
        $wpdb->insert(
            $cf_table,
            array(
                'object_id' => $marker_id,
                'field_id' => $field_id,
                'value' => $value
            ),
            array('%d', '%d', '%s')
        );
    }
}