<?php
/**
 * Golf Emoji Riddle Game Template
 * 
 * Multi-riddle quiz using emoji clues. Users decode golf terms, famous golfers,
 * or equipment from emoji combinations. Players answer all riddles and see
 * their score at the end - wrong answers show the correct answer but game continues.
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Golf Emoji Riddle",
 *     "short_description": "...",
 *     "instructions": "...",
 *     "entry_criteria": "...",
 *     "success_message": "You got {score} out of {total}!",
 *     "failure_message": "You scored {score}/{total}. Need {passing} to pass.",
 *     "perfect_message": "PERFECT! All {total} correct!"
 *   },
 *   "settings": {
 *     "passing_score": 3  // Optional: defaults to total riddles (100%)
 *   },
 *   "riddles": [
 *     {
 *       "emojis": "🏌️🐦",
 *       "question": "What golf term is this?",
 *       "options": [
 *         {"text": "Birdie", "correct": true},
 *         ...
 *       ],
 *       "explanation": "Golfer + Bird = Birdie!"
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
    isset( $game_data['riddles'] ) &&
    is_array( $game_data['riddles'] ) &&
    count( $game_data['riddles'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code> and <code>riddles</code> arrays.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta          = $game_data['meta'];
$riddles       = $game_data['riddles'];
$settings      = isset( $game_data['settings'] ) ? $game_data['settings'] : array();
$total_riddles = count( $riddles );

// Default passing_score to total riddles (must get all correct) if not set
$passing_score = isset( $settings['passing_score'] ) ? intval( $settings['passing_score'] ) : $total_riddles;

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'          => $meta,
    'riddles'       => $riddles,
    'total_riddles' => $total_riddles,
    'passing_score' => $passing_score,
);
?>

<style>
    /* Emoji Riddle - Game Content Only (no outer wrapper) */
    .er-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .er-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .er-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .er-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .er-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .er-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    .er-progress {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 20px;
        padding: 12px 15px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
    }

    .er-progress-text {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
    }

    .er-puzzle-box {
        margin-bottom: 20px;
        padding: 25px 18px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
    }

    .er-emojis {
        font-size: clamp(3rem, 12vw, 4.5rem);
        margin: 0 0 15px 0;
        line-height: 1.2;
    }

    .er-question {
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        font-weight: var(--font-weight-bold);
        margin: 0;
    }

    .er-options {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }

    .er-option-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-bold);
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        color: var(--color-brown-dark);
        background: var(--color-cream-light);
        border: 3px solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    /* Hover only on devices that support it (not touch) */
    @media (hover: hover) {
        .er-option-btn:hover:not(:disabled) {
            background: var(--color-brown-dark);
            color: var(--color-cream-light);
            transform: translateY(-2px);
        }
    }

    /* Active state for immediate tap feedback on touch */
    .er-option-btn:active:not(:disabled) {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .er-option-btn:disabled {
        cursor: not-allowed;
        transform: none;
    }

    .er-option-btn.correct {
        background: #16a34a;
        border-color: #15803d;
        color: #ffffff;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.3);
        animation: erCorrectPop 0.5s ease;
    }

    .er-option-btn.incorrect {
        background: #dc2626;
        border-color: #b91c1c;
        color: #ffffff;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.3);
        animation: erWrongShake 0.6s ease;
    }

    .er-option-btn:disabled:not(.correct):not(.incorrect) {
        opacity: 0.35;
    }

    .er-feedback {
        padding: 15px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        margin-bottom: 20px;
        text-align: center;
    }

    .er-feedback.success {
        background: #f2daa0;
    }

    .er-feedback.error {
        background: #f2daa0;
    }

    .er-feedback-text {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        margin: 0;
        line-height: 1.5;
    }

    .er-results {
        padding: 28px 20px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .er-results.success {
        background: #f2daa0;
    }

    .er-results.warning {
        background: #f2daa0;
    }

    .er-results.celebration {
        background: #f2daa0;
    }

    .er-result-icon {
        font-size: clamp(2.5rem, 10vw, 3.5rem);
        margin: 0 0 12px 0;
    }

    .er-score {
        font-size: clamp(2.25rem, 8vw, 3rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 0 0 12px 0;
        font-family: var(--font-heading);
    }

    .er-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    .er-controls {
        text-align: center;
        margin-top: 20px;
    }

    .er-btn {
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
        .er-btn:hover {
            opacity: 0.9;
        }
    }

    .er-btn:focus {
        outline: none;
    }

    /* Active state for immediate tap feedback on touch */
    .er-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .er-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    .er-hidden {
        display: none;
    }

    @keyframes erCorrectPop {
        0% { transform: scale(1); }
        30% { transform: scale(1.08); }
        60% { transform: scale(0.98); }
        100% { transform: scale(1); }
    }

    @keyframes erWrongShake {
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
        .er-option-btn.correct,
        .er-option-btn.incorrect {
            animation: none;
        }
    }

    /* Tablet and up */
    @media (min-width: 640px) {
        .er-title {
            font-size: 1.4rem;
            margin-bottom: 8px;
        }

        .er-subtitle {
            margin-bottom: 25px;
        }

        .er-instructions {
            padding: 18px;
            margin-bottom: 25px;
        }

        .er-progress {
            padding: 14px 18px;
            margin-bottom: 25px;
        }

        .er-puzzle-box {
            padding: 30px 22px;
            margin-bottom: 25px;
        }

        .er-options {
            gap: 15px;
            margin-bottom: 25px;
        }

        .er-option-btn {
            padding: 18px 15px;
        }

        .er-feedback {
            padding: 18px;
            margin-bottom: 25px;
        }

        .er-results {
            padding: 32px 25px;
        }

        .er-btn {
            padding: 15px 40px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="er-title" id="erTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="er-subtitle" id="erSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="er-instructions" id="erInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- Progress Indicator (hidden until game starts) -->
<div class="er-progress er-hidden" id="erProgress">
    <span class="er-progress-text">Riddle <span id="erCurrentQ">1</span> of <?php echo esc_html( $total_riddles ); ?></span>
</div>

<!-- Question Area (hidden until game starts) -->
<div id="erQuestionArea" class="er-hidden">
    <div class="er-puzzle-box">
        <div class="er-emojis" id="erEmojis"></div>
        <div class="er-question" id="erQuestion"></div>
    </div>
    <div class="er-options" id="erOptions"></div>
    <div class="er-feedback er-hidden" id="erFeedback">
        <p class="er-feedback-text" id="erFeedbackText"></p>
    </div>
</div>

<!-- Results (hidden until game ends) -->
<div id="erResults" class="er-results er-hidden">
    <div class="er-result-icon" id="erResultIcon">🏌️</div>
    <div class="er-score" id="erScore"></div>
    <div class="er-message" id="erMessage"></div>
</div>

<!-- Controls -->
<div class="er-controls">
    <button class="er-btn" id="erStartBtn">Start Game</button>
    <button class="er-btn secondary er-hidden" id="erRetryBtn">Start Over</button>
</div>

<script>
(function() {
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    const config = <?php echo wp_json_encode( $js_config ); ?>;
    
    let state = {
        index: 0,
        correct: 0,
        total: config.total_riddles,
        passingScore: config.passing_score,
        active: false,
        answered: false
    };

    const $ = id => document.getElementById(id);

    /**
     * Replace message tokens with actual values
     * Supports: {score}, {total}, {passing}
     */
    function replaceTokens(str, score) {
        return str
            .replace(/\{score\}/g, score)
            .replace(/\{total\}/g, state.total)
            .replace(/\{passing\}/g, state.passingScore);
    }

    /**
     * Start new game - reset state and show first riddle
     */
    function start() {
        state.index = 0;
        state.correct = 0;
        state.active = true;
        state.answered = false;
        
        // Hide title during gameplay to save space
        $('erTitle').classList.add('er-hidden');
        $('erSubtitle').classList.add('er-hidden');
        
        $('erStartBtn').classList.add('er-hidden');
        $('erRetryBtn').classList.add('er-hidden');
        $('erInstructions').classList.add('er-hidden');
        $('erResults').classList.add('er-hidden');
        $('erResults').className = 'er-results er-hidden';
        $('erProgress').classList.remove('er-hidden');
        $('erQuestionArea').classList.remove('er-hidden');
        
        loadRiddle();
    }

    /**
     * Load current riddle into the UI
     */
    function loadRiddle() {
        const riddle = config.riddles[state.index];
        
        $('erCurrentQ').textContent = state.index + 1;
        $('erEmojis').textContent = riddle.emojis;
        $('erQuestion').textContent = riddle.question;
        $('erFeedback').classList.add('er-hidden');
        
        const container = $('erOptions');
        container.innerHTML = '';
        
        riddle.options.forEach((opt, i) => {
            const btn = document.createElement('button');
            btn.className = 'er-option-btn';
            btn.textContent = opt.text;
            btn.onclick = () => selectOption(i);
            container.appendChild(btn);
        });
        
        state.answered = false;
    }

    /**
     * Handle option selection
     * Shows correct/incorrect feedback, then auto-advances after 1.5s
     */
    function selectOption(optIdx) {
        if (state.answered || !state.active) return;
        state.answered = true;
        
        const riddle = config.riddles[state.index];
        const selected = riddle.options[optIdx];
        const btns = document.querySelectorAll('.er-option-btn');
        
        // Disable all buttons
        btns.forEach(b => b.disabled = true);
        
        // Find correct answer index for highlighting
        const correctIdx = riddle.options.findIndex(o => o.correct);
        
        if (selected.correct) {
            // Correct answer
            state.correct++;
            btns[optIdx].classList.add('correct');
            showFeedback('✓ ' + riddle.explanation, 'success');
        } else {
            // Wrong answer - show correct, but continue (don't restart)
            btns[optIdx].classList.add('incorrect');
            btns[correctIdx].classList.add('correct');
            
            const correctAnswer = riddle.options[correctIdx].text;
            showFeedback('✗ The answer was ' + correctAnswer + '. ' + riddle.explanation, 'error');
        }
        
        // Auto-advance after delay (like Quick Fire)
        setTimeout(next, 1500);
    }

    /**
     * Advance to next riddle or show results
     */
    function next() {
        state.index++;
        if (state.index < state.total) {
            loadRiddle();
        } else {
            showResults();
        }
    }

    /**
     * Display feedback message
     */
    function showFeedback(text, type) {
        const fb = $('erFeedback');
        $('erFeedbackText').textContent = text;
        fb.className = 'er-feedback ' + type;
        fb.classList.remove('er-hidden');
    }

    /**
     * Show final results screen
     * Determines pass/fail and triggers completion AJAX if passed
     */
    function showResults() {
        state.active = false;
        
        $('erQuestionArea').classList.add('er-hidden');
        $('erProgress').classList.add('er-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('erTitle').classList.remove('er-hidden');
        
        const results = $('erResults');
        results.classList.remove('er-hidden');
        
        const score = state.correct;
        const passed = score >= state.passingScore;
        const perfect = score === state.total;
        
        // Display score
        $('erScore').textContent = score + '/' + state.total;
        
        // Determine message and styling based on result
        let msg, icon, resultClass;
        
        if (perfect && config.meta.perfect_message) {
            // Perfect score with custom message
            msg = replaceTokens(config.meta.perfect_message, score);
            icon = '🏆';
            resultClass = 'celebration';
        } else if (passed) {
            // Passed (may or may not be perfect)
            msg = replaceTokens(config.meta.success_message || 'Great job! You passed!', score);
            icon = perfect ? '🏆' : '🏌️';
            resultClass = perfect ? 'celebration' : 'success';
        } else {
            // Failed
            msg = replaceTokens(config.meta.failure_message || 'Not quite! Try again.', score);
            icon = '🤔';
            resultClass = 'warning';
        }
        
        $('erResultIcon').textContent = icon;
        $('erMessage').textContent = msg;
        results.className = 'er-results ' + resultClass;
        
        if (passed) {
            markComplete();
        } else {
            $('erRetryBtn').classList.remove('er-hidden');
        }
    }

    /**
     * Reset game to initial state for retry
     */
    function retry() {
        $('erResults').classList.add('er-hidden');
        $('erResults').className = 'er-results er-hidden';
        $('erRetryBtn').classList.add('er-hidden');
        
        // Show title and subtitle on start screen
        $('erTitle').classList.remove('er-hidden');
        $('erSubtitle').classList.remove('er-hidden');
        
        $('erInstructions').classList.remove('er-hidden');
        $('erStartBtn').classList.remove('er-hidden');
    }

    /**
     * Record game completion via AJAX
     * Skipped in arcade mode
     */
    function markComplete() {
        // Skip AJAX in arcade mode
        if (arcade_mode) {
            console.log('[Gurdy Arcade] Game completed - not tracked in arcade mode');
            return;
        }
        
        // Exit if AJAX data unavailable (non-logged-in users shouldn't reach here)
        if (typeof gurdy_ajax === 'undefined') {
            console.warn('[Emoji Riddle] gurdy_ajax not defined');
            return;
        }
        
        jQuery.ajax({
            url: gurdy_ajax.ajax_url,
            method: 'POST',
            data: {
                action: 'gurdy_complete_game',
                nonce: gurdy_ajax.nonce,
                game_type: 'emoji_riddle',
                user_id: gurdy_ajax.user_id,
                week: gurdy_ajax.current_week
            },
            success: function(response) {
                if (response.success) {
                    console.log('[Emoji Riddle] Completion recorded');
                }
            },
            error: function() {
                console.error('[Emoji Riddle] AJAX error');
            }
        });
    }

    // Event listeners
    $('erStartBtn').addEventListener('click', start);
    $('erRetryBtn').addEventListener('click', retry);
})();
</script>