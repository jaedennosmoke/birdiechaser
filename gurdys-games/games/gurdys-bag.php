<?php
/**
 * What's in Gurdy's Bag Game Template
 *
 * Golf scenario quiz where users select correct clubs/items for given situations.
 * Must get all scenarios correct in one round to win (wrong answer = restart).
 * Outputs game content only — wrapper/header handled by game-handler.php.
 *
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "What's in Gurdy's Bag?",
 *     "short_description": "...",
 *     "instructions": "...",
 *     "entry_criteria": "...",
 *     "success_message": "...",
 *     "failure_message": "..."
 *   },
 *   "scenarios": [
 *     {
 *       "scenario": "Question text",
 *       "options": [
 *         {"text": "Option name", "icon": "emoji", "correct": true/false}
 *       ],
 *       "explanation": "Why this is correct"
 *     }
 *   ]
 * }
 *
 * @package GurdysGames
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// =============================================================================
// VALIDATE JSON DATA
// =============================================================================

$has_valid_data = (
    ! empty( $game_data ) &&
    isset( $game_data['meta'] ) &&
    isset( $game_data['scenarios'] ) &&
    is_array( $game_data['scenarios'] ) &&
    count( $game_data['scenarios'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code> and <code>scenarios</code> arrays.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta = $game_data['meta'];
$scenarios = $game_data['scenarios'];
$total_scenarios = count( $scenarios );

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'            => $meta,
    'scenarios'       => $scenarios,
    'total_scenarios' => $total_scenarios,
);
?>

<style>
    /* Gurdy's Bag - Game Content Only (no outer wrapper) */
    .gb-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .gb-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .gb-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .gb-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .gb-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .gb-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    .gb-progress {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
        padding: 12px 15px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
    }

    .gb-progress-text {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
    }

    .gb-scenario-box {
        margin-bottom: 20px;
        padding: 20px 18px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
    }

    .gb-scenario-text {
        font-size: clamp(1rem, 3vw, 1.15rem);
        color: var(--color-brown-dark);
        font-weight: var(--font-weight-bold);
        line-height: 1.4;
        margin: 0;
    }

    .gb-options {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }

    .gb-option-btn {
        background: var(--color-cream-light);
        border: 3px solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 18px 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    /* Hover only on devices that support it (not touch) */
    @media (hover: hover) {
        .gb-option-btn:hover:not(:disabled) {
            background: var(--color-brown-dark);
            color: var(--color-cream-light);
            transform: translateY(-2px);
        }
        .gb-option-btn:hover:not(:disabled) .gb-option-text {
            color: var(--color-cream-light);
        }
    }

    /* Active state for immediate tap feedback on touch */
    .gb-option-btn:active:not(:disabled) {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .gb-option-btn:disabled {
        cursor: not-allowed;
        transform: none;
    }

    .gb-option-icon {
        font-size: clamp(1.8rem, 6vw, 2.2rem);
        display: block;
        margin-bottom: 8px;
    }

    .gb-option-text {
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
    }

    .gb-option-btn.correct {
        background: #16a34a;
        border-color: #15803d;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.3);
        animation: gbCorrectPop 0.5s ease;
    }

    .gb-option-btn.correct .gb-option-text {
        color: #ffffff;
    }

    .gb-option-btn.incorrect {
        background: #dc2626;
        border-color: #b91c1c;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.3);
        animation: gbWrongShake 0.6s ease;
    }

    .gb-option-btn.incorrect .gb-option-text {
        color: #ffffff;
    }

    .gb-option-btn:disabled:not(.correct):not(.incorrect) {
        opacity: 0.35;
    }

    .gb-feedback {
        padding: 15px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        margin-bottom: 20px;
        text-align: center;
    }

    .gb-feedback.success {
        background: #f2daa0;
    }

    .gb-feedback.error {
        background: #f2daa0;
    }

    .gb-feedback-text {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        margin: 0;
        line-height: 1.5;
    }

    .gb-results {
        padding: 28px 20px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .gb-results.success {
        background: #f2daa0;
    }

    .gb-result-icon {
        font-size: clamp(2.5rem, 10vw, 3.5rem);
        margin: 0 0 12px 0;
    }

    .gb-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    .gb-controls {
        text-align: center;
        margin-top: 20px;
    }

    .gb-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-bold);
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        text-transform: uppercase;
        color: var(--color-cream-light);
        background: var(--color-brown-dark);
        border: none;
        border-radius: var(--radius-standard);
        padding: 14px 35px;
        cursor: pointer;
        margin: 6px;
        transition: opacity 0.2s ease;
    }

    /* Hover only on devices that support it (not touch) */
    @media (hover: hover) {
        .gb-btn:hover {
            opacity: 0.9;
        }
    }

    .gb-btn:focus {
        outline: none;
    }

    /* Active state for immediate tap feedback on touch */
    .gb-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .gb-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    .gb-hidden {
        display: none;
    }

    @keyframes gbCorrectPop {
        0% { transform: scale(1); }
        30% { transform: scale(1.08); }
        60% { transform: scale(0.98); }
        100% { transform: scale(1); }
    }

    @keyframes gbWrongShake {
        0%, 100% { transform: translateX(0); }
        10% { transform: translateX(-8px); }
        20% { transform: translateX(8px); }
        30% { transform: translateX(-8px); }
        40% { transform: translateX(8px); }
        50% { transform: translateX(-6px); }
        60% { transform: translateX(6px); }
        70% { transform: translateX(-4px); }
        80% { transform: translateX(4px); }
        90% { transform: translateX(-2px); }
    }

    @media (prefers-reduced-motion: reduce) {
        .gb-option-btn.correct,
        .gb-option-btn.incorrect { animation: none; }
    }

    @media (min-width: 640px) {
        .gb-title { font-size: 1.4rem; margin-bottom: 8px; }
        .gb-instructions { padding: 18px; }
        .gb-scenario-box { padding: 25px 20px; }
        .gb-options { gap: 15px; }
        .gb-option-btn { padding: 20px 15px; }
    }
</style>

<!-- Game Title & Description -->
<h2 class="gb-title" id="gbTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="gb-subtitle" id="gbSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="gb-instructions" id="gbInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- Progress Bar (hidden until game starts) -->
<div class="gb-progress gb-hidden" id="gbProgress">
    <div class="gb-progress-text">Scenario <span id="gbCurrentQ">1</span> of <?php echo esc_html( $total_scenarios ); ?></div>
</div>

<!-- Question Area (hidden until game starts) -->
<div id="gbQuestionArea" class="gb-hidden">
    <div class="gb-scenario-box">
        <p class="gb-scenario-text" id="gbScenarioText"></p>
    </div>
    <div class="gb-options" id="gbOptions"></div>
    <div class="gb-feedback gb-hidden" id="gbFeedback">
        <p class="gb-feedback-text" id="gbFeedbackText"></p>
    </div>
</div>

<!-- Results (hidden until game ends) -->
<div id="gbResults" class="gb-results gb-hidden">
    <div class="gb-result-icon" id="gbResultIcon"></div>
    <div class="gb-message" id="gbMessage"></div>
</div>

<!-- Controls -->
<div class="gb-controls">
    <button class="gb-btn" id="gbStartBtn">Open Gurdy's Bag</button>
    <button class="gb-btn gb-hidden" id="gbNextBtn">Next Scenario</button>
    <button class="gb-btn secondary gb-hidden" id="gbRetryBtn">Try Again</button>
</div>

<script>
(function() {
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    const config = <?php echo wp_json_encode( $js_config ); ?>;

    let state = {
        index: 0,
        total: config.total_scenarios,
        active: false,
        answered: false
    };

    const $ = id => document.getElementById(id);

    function start() {
        state.index = 0;
        state.active = true;
        state.answered = false;

        // Hide title during gameplay to save space
        $('gbTitle').classList.add('gb-hidden');
        $('gbSubtitle').classList.add('gb-hidden');

        $('gbStartBtn').classList.add('gb-hidden');
        $('gbRetryBtn').classList.add('gb-hidden');
        $('gbInstructions').classList.add('gb-hidden');
        $('gbResults').classList.add('gb-hidden');
        $('gbProgress').classList.remove('gb-hidden');
        $('gbQuestionArea').classList.remove('gb-hidden');

        loadScenario();
    }

    function loadScenario() {
        const scenario = config.scenarios[state.index];
        $('gbCurrentQ').textContent = state.index + 1;
        $('gbScenarioText').textContent = scenario.scenario;
        $('gbFeedback').classList.add('gb-hidden');
        $('gbNextBtn').classList.add('gb-hidden');

        const container = $('gbOptions');
        container.innerHTML = '';

        scenario.options.forEach((opt, i) => {
            const btn = document.createElement('button');
            btn.className = 'gb-option-btn';
            btn.innerHTML = `
                <span class="gb-option-icon">${opt.icon}</span>
                <span class="gb-option-text">${opt.text}</span>
            `;
            btn.onclick = () => selectOption(i);
            container.appendChild(btn);
        });

        state.answered = false;
    }

    function selectOption(optIdx) {
        if (state.answered || !state.active) return;
        state.answered = true;

        const scenario = config.scenarios[state.index];
        const selected = scenario.options[optIdx];
        const btns = document.querySelectorAll('.gb-option-btn');

        btns.forEach(b => b.disabled = true);

        if (selected.correct) {
            btns[optIdx].classList.add('correct');
            setTimeout(() => {
                showFeedback('✓ ' + scenario.explanation, 'success');
                if (state.index < state.total - 1) {
                    $('gbNextBtn').classList.remove('gb-hidden');
                } else {
                    gameWon();
                }
            }, 800);
        } else {
            btns[optIdx].classList.add('incorrect');
            // Show correct answer
            scenario.options.forEach((opt, i) => {
                if (opt.correct) btns[i].classList.add('correct');
            });
            setTimeout(() => {
                const correctAnswer = scenario.options.find(o => o.correct).text;
                showFeedback('✗ The correct answer was ' + correctAnswer + '. ' + scenario.explanation, 'error');
                $('gbRetryBtn').classList.remove('gb-hidden');
                state.active = false;
            }, 800);
        }
    }

    function showFeedback(text, type) {
        const fb = $('gbFeedback');
        fb.classList.remove('gb-hidden', 'success', 'error');
        fb.classList.add(type);
        $('gbFeedbackText').textContent = text;
    }

    function nextScenario() {
        state.index++;
        $('gbNextBtn').classList.add('gb-hidden');
        loadScenario();
    }

    function gameWon() {
        state.active = false;

        $('gbQuestionArea').classList.add('gb-hidden');
        $('gbProgress').classList.add('gb-hidden');

        // Show title on results screen (subtitle stays hidden)
        $('gbTitle').classList.remove('gb-hidden');

        const results = $('gbResults');
        results.classList.remove('gb-hidden');
        results.className = 'gb-results success';
        $('gbResultIcon').textContent = '🎒';
        $('gbMessage').textContent = config.meta.success_message;

        markComplete();
    }

    function retry() {
        $('gbResults').classList.add('gb-hidden');
        $('gbQuestionArea').classList.add('gb-hidden');
        $('gbProgress').classList.add('gb-hidden');
        $('gbRetryBtn').classList.add('gb-hidden');

        // Show title and subtitle on start screen
        $('gbTitle').classList.remove('gb-hidden');
        $('gbSubtitle').classList.remove('gb-hidden');

        $('gbInstructions').classList.remove('gb-hidden');
        $('gbStartBtn').classList.remove('gb-hidden');
    }

    function markComplete() {
        // Skip AJAX in arcade mode
        if (arcade_mode) {
            console.log('[Gurdy Arcade] Game completed - not tracked in arcade mode');
            return;
        }

        if (typeof jQuery !== 'undefined' && typeof gurdy_ajax !== 'undefined') {
            jQuery.ajax({
                url: gurdy_ajax.ajax_url,
                method: 'POST',
                data: {
                    action: 'gurdy_complete_game',
                    nonce: gurdy_ajax.nonce,
                    game_type: 'gurdys_bag',
                    user_id: gurdy_ajax.user_id,
                    week: gurdy_ajax.current_week
                },
                success: function(r) {
                    if (r.success) {
                        console.log('[Gurdy] Completion recorded');
                        setTimeout(() => location.reload(), 3000);
                    }
                },
                error: function() {
                    console.error('[Gurdy] AJAX failed');
                }
            });
        } else {
            console.log('[Gurdy] Demo mode - no AJAX');
        }
    }

    $('gbStartBtn').onclick = start;
    $('gbNextBtn').onclick = nextScenario;
    $('gbRetryBtn').onclick = retry;
})();
</script>