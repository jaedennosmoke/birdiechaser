<?php
/**
 * Quick Fire Game Template
 * 
 * Rapid-fire trivia game. Supports True/False and Multiple Choice (auto-detected).
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Quick Fire Golf Facts",
 *     "short_description": "A rapid-fire trivia challenge!",
 *     "instructions": "Answer before time runs out...",
 *     "entry_criteria": "Score 8/10 or better to enter the pot.",
 *     "success_message": "You nailed it — {score} out of {total}!",
 *     "failure_message": "You scored {score}/{total}. Need {passing} to pass.",
 *     "perfect_message": "PERFECT SCORE! {score}/{total}!"
 *   },
 *   "settings": {
 *     "time_per_question": 5,
 *     "passing_score": 8
 *   },
 *   "questions": [
 *     {"statement": "...", "answer": true},                    // T/F format
 *     {"statement": "...", "options": ["A","B","C"], "answer": 0}  // MC format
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
    isset( $game_data['settings'] ) &&
    isset( $game_data['questions'] ) &&
    is_array( $game_data['questions'] ) &&
    count( $game_data['questions'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code>, <code>settings</code>, and <code>questions</code> arrays.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta      = $game_data['meta'];
$settings  = $game_data['settings'];
$questions = $game_data['questions'];

$total_questions = count( $questions );
$is_multiple_choice = isset( $questions[0]['options'] ) && is_array( $questions[0]['options'] );

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

$js_config = array(
    'meta'               => $meta,
    'settings'           => array_merge( $settings, array( 'total_questions' => $total_questions ) ),
    'questions'          => $questions,
    'is_multiple_choice' => $is_multiple_choice,
);
?>

<style>
    /* Quick Fire - Game Content Only (no outer wrapper) */
    .qf-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .qf-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .qf-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .qf-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .qf-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .qf-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    .qf-game-info {
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding: 12px 15px;
        background: var(--color-cream-light);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        gap: 10px;
    }

    .qf-question-counter {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        white-space: nowrap;
    }

    .qf-timer {
        font-size: clamp(1.2rem, 3.5vw, 1.4rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        min-width: 40px;
        text-align: right;
        transition: color 0.3s ease;
    }

    .qf-timer.warning {
        color: #dc2626;
        animation: qfTimerPulse 0.6s ease-in-out infinite;
    }

    .qf-question-box {
        margin-bottom: 20px;
        padding: 25px 18px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        min-height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .qf-statement {
        font-size: clamp(1rem, 3vw, 1.15rem);
        color: var(--color-brown-dark);
        font-weight: var(--font-weight-bold);
        text-align: center;
        line-height: 1.4;
    }

    .qf-answers {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 20px;
    }

    .qf-answers.mc-mode {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    /* ===========================================
       ANSWER BUTTONS - Base State
       =========================================== */
    .qf-answer-btn {
        font-family: var(--font-body);
        font-weight: var(--font-weight-bold);
        font-size: clamp(0.95rem, 2.5vw, 1.1rem);
        text-transform: uppercase;
        color: var(--color-cream-light);
        background: var(--color-brown-dark);
        border: 3px solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 18px 15px;
        cursor: pointer;
        transition: all 0.2s ease;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
        position: relative;
    }

    .qf-answers.mc-mode .qf-answer-btn {
        text-transform: none;
        text-align: left;
        padding: 14px 15px;
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
    }

    /* Hover only on devices that support it (not touch) */
    @media (hover: hover) {
        .qf-answer-btn:hover:not(:disabled) {
            opacity: 0.9;
            transform: translateY(-2px);
        }
    }

    /* Focus styles - remove visible outline but keep for keyboard users */
    .qf-answer-btn:focus:not(:disabled) {
        outline: none;
    }

    /* Active state for immediate tap feedback on touch */
    .qf-answer-btn:active:not(:disabled) {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .qf-answer-btn:disabled {
        cursor: not-allowed;
        transform: none;
    }

    /* ===========================================
       CORRECT ANSWER - Bright green with glow
       =========================================== */
    .qf-answer-btn.correct {
        background: #16a34a;
        border-color: #15803d;
        color: #ffffff;
        opacity: 1;
        box-shadow: 
            0 0 0 3px rgba(22, 163, 74, 0.3),
            0 4px 12px rgba(22, 163, 74, 0.4);
        animation: qfCorrectPop 0.5s ease;
    }

    /* ===========================================
       INCORRECT ANSWER - Bright red with shake
       =========================================== */
    .qf-answer-btn.incorrect {
        background: #dc2626;
        border-color: #b91c1c;
        color: #ffffff;
        opacity: 1;
        box-shadow: 
            0 0 0 3px rgba(220, 38, 38, 0.3),
            0 4px 12px rgba(220, 38, 38, 0.4);
        animation: qfWrongShake 0.6s ease;
    }

    /* Dim non-selected buttons when answer is revealed */
    .qf-answer-btn:disabled:not(.correct):not(.incorrect) {
        opacity: 0.35;
        background: var(--color-text-muted);
        border-color: var(--color-text-muted);
    }

    .qf-controls {
        text-align: center;
    }

    .qf-btn {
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
        .qf-btn:hover {
            opacity: 0.9;
        }
    }

    .qf-btn:focus {
        outline: none;
    }

    /* Active state for immediate tap feedback on touch */
    .qf-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .qf-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    .qf-results {
        padding: 28px 20px;
        background: #f2daa0;
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .qf-results.success {
        background: #f2daa0;
    }

    .qf-results.warning {
        background: #f2daa0;
    }

    .qf-results.celebration {
        background: #f2daa0;
    }

    .qf-score {
        font-size: clamp(2.25rem, 8vw, 3rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 0 0 12px 0;
        font-family: var(--font-heading);
    }

    .qf-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    .qf-hidden {
        display: none;
    }

    /* ===========================================
       ANIMATIONS
       =========================================== */

    @keyframes qfTimerPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.12); }
    }

    /* Correct: Scale up + subtle bounce */
    @keyframes qfCorrectPop {
        0% { transform: scale(1); }
        30% { transform: scale(1.08); }
        60% { transform: scale(0.98); }
        100% { transform: scale(1); }
    }

    /* Incorrect: Aggressive horizontal shake */
    @keyframes qfWrongShake {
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

    @keyframes qfCelebrate {
        0%, 100% { box-shadow: 0 0 0 0 rgba(255, 215, 0, 0); }
        50% { box-shadow: 0 0 15px 4px rgba(255, 215, 0, 0.25); }
    }

    /* ===========================================
       REDUCED MOTION - Accessibility
       =========================================== */
    @media (prefers-reduced-motion: reduce) {
        .qf-answer-btn.correct,
        .qf-answer-btn.incorrect {
            animation: none;
        }
        
        .qf-timer.warning {
            animation: none;
        }
        
        .qf-results.celebration {
            animation: none;
        }
    }

    /* Tablet and up */
    @media (min-width: 640px) {
        .qf-title {
            font-size: 1.4rem;
            margin-bottom: 8px;
        }
        
        .qf-subtitle {
            margin-bottom: 25px;
        }

        .qf-instructions {
            padding: 18px;
            margin-bottom: 25px;
        }

        .qf-game-info {
            padding: 14px 18px;
            margin-bottom: 25px;
        }

        .qf-question-box {
            padding: 30px 22px;
            min-height: 140px;
            margin-bottom: 25px;
        }

        .qf-answers {
            gap: 15px;
            margin-bottom: 25px;
        }

        .qf-answer-btn {
            padding: 20px 18px;
        }

        .qf-answers.mc-mode .qf-answer-btn {
            padding: 16px 18px;
        }

        .qf-results {
            padding: 32px 25px;
        }

        .qf-btn {
            padding: 15px 40px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="qf-title" id="qfTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="qf-subtitle" id="qfSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="qf-instructions" id="qfInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- Game Info Bar (hidden until game starts) -->
<div class="qf-game-info qf-hidden" id="qfGameInfo">
    <div class="qf-question-counter">
        Question <span id="qfCurrentQ">1</span> of <?php echo esc_html( $total_questions ); ?>
    </div>
    <div class="qf-timer" id="qfTimer"></div>
</div>

<!-- Question Area (hidden until game starts) -->
<div id="qfQuestionArea" class="qf-hidden">
    <div class="qf-question-box">
        <div class="qf-statement" id="qfStatement"></div>
    </div>
    <div class="qf-answers <?php echo $is_multiple_choice ? 'mc-mode' : ''; ?>" id="qfAnswers"></div>
</div>

<!-- Results (hidden until game ends) -->
<div id="qfResults" class="qf-results qf-hidden">
    <div class="qf-score" id="qfScore"></div>
    <div class="qf-message" id="qfMessage"></div>
</div>

<!-- Controls -->
<div class="qf-controls">
    <button class="qf-btn" id="qfStartBtn">Start Quiz</button>
    <button class="qf-btn secondary qf-hidden" id="qfRetryBtn">Try Again</button>
</div>

<script>
(function() {
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    const config = <?php echo wp_json_encode( $js_config ); ?>;
    const isMC = config.is_multiple_choice;
    
    let state = {
        questions: [],
        index: 0,
        correct: 0,
        total: config.settings.total_questions,
        timePerQ: config.settings.time_per_question,
        passingScore: config.settings.passing_score,
        active: false,
        timer: null,
        timeLeft: 0
    };

    const $ = id => document.getElementById(id);

    function shuffle(arr) {
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        return arr;
    }

    function replaceTokens(str, score) {
        return str
            .replace(/\{score\}/g, score)
            .replace(/\{total\}/g, state.total)
            .replace(/\{passing\}/g, state.passingScore);
    }

    function start() {
        state.questions = shuffle([...config.questions]);
        state.index = 0;
        state.correct = 0;
        state.active = true;

        // Hide title during gameplay to save space
        $('qfTitle').classList.add('qf-hidden');
        $('qfSubtitle').classList.add('qf-hidden');

        $('qfStartBtn').classList.add('qf-hidden');
        $('qfRetryBtn').classList.add('qf-hidden');
        $('qfInstructions').classList.add('qf-hidden');
        $('qfResults').classList.add('qf-hidden');
        $('qfResults').className = 'qf-results qf-hidden';
        $('qfQuestionArea').classList.remove('qf-hidden');
        $('qfGameInfo').classList.remove('qf-hidden');

        loadQuestion();
    }

    function loadQuestion() {
        const q = state.questions[state.index];
        
        $('qfCurrentQ').textContent = state.index + 1;
        $('qfStatement').textContent = q.statement;
        
        renderButtons(q);
        startTimer();
    }

    function renderButtons(q) {
        const container = $('qfAnswers');
        container.innerHTML = '';
        
        if (isMC && q.options) {
            container.classList.add('mc-mode');
            q.options.forEach((opt, i) => {
                const btn = document.createElement('button');
                btn.className = 'qf-answer-btn';
                btn.textContent = opt;
                btn.onclick = () => answer(i);
                container.appendChild(btn);
            });
        } else {
            container.classList.remove('mc-mode');
            
            const trueBtn = document.createElement('button');
            trueBtn.className = 'qf-answer-btn';
            trueBtn.innerHTML = '✓ TRUE';
            trueBtn.onclick = () => answer(true);
            
            const falseBtn = document.createElement('button');
            falseBtn.className = 'qf-answer-btn';
            falseBtn.innerHTML = '✗ FALSE';
            falseBtn.onclick = () => answer(false);
            
            container.appendChild(trueBtn);
            container.appendChild(falseBtn);
        }
    }

    function startTimer() {
        state.timeLeft = state.timePerQ;
        updateTimer();

        state.timer = setInterval(() => {
            state.timeLeft--;
            updateTimer();
            if (state.timeLeft <= 0) {
                clearInterval(state.timer);
                timeout();
            }
        }, 1000);
    }

    function updateTimer() {
        const el = $('qfTimer');
        el.textContent = state.timeLeft + 's';
        el.classList.toggle('warning', state.timeLeft <= 2);
    }

    function timeout() {
        document.querySelectorAll('.qf-answer-btn').forEach(b => b.disabled = true);
        setTimeout(next, 800);
    }

    function answer(userAns) {
        if (!state.active) return;
        clearInterval(state.timer);

        const q = state.questions[state.index];
        const btns = document.querySelectorAll('.qf-answer-btn');
        
        let isCorrect, userIdx, correctIdx;
        
        if (isMC && q.options) {
            isCorrect = userAns === q.answer;
            userIdx = userAns;
            correctIdx = q.answer;
        } else {
            isCorrect = userAns === q.answer;
            userIdx = userAns ? 0 : 1;
            correctIdx = q.answer ? 0 : 1;
        }

        btns.forEach(b => b.disabled = true);

        if (isCorrect) {
            btns[userIdx].classList.add('correct');
            state.correct++;
        } else {
            btns[userIdx].classList.add('incorrect');
            btns[correctIdx].classList.add('correct');
        }

        setTimeout(next, 1000);
    }

    function next() {
        state.index++;
        if (state.index < state.total) {
            loadQuestion();
        } else {
            showResults();
        }
    }

    function showResults() {
        state.active = false;
        clearInterval(state.timer);

        $('qfQuestionArea').classList.add('qf-hidden');
        $('qfGameInfo').classList.add('qf-hidden');

        // Show title on results screen (subtitle stays hidden)
        $('qfTitle').classList.remove('qf-hidden');

        const results = $('qfResults');
        results.classList.remove('qf-hidden');

        const score = state.correct;
        const passed = score >= state.passingScore;
        const perfect = score === state.total;

        $('qfScore').textContent = score + '/' + state.total;

        let msg, type;
        if (perfect && config.meta.perfect_message) {
            msg = replaceTokens(config.meta.perfect_message, score);
            type = 'celebration';
        } else if (passed) {
            msg = replaceTokens(config.meta.success_message, score);
            type = 'success';
        } else {
            msg = replaceTokens(config.meta.failure_message, score);
            type = 'warning';
        }

        $('qfMessage').textContent = msg;
        results.className = 'qf-results ' + type;

        if (passed) {
            markComplete();
        } else {
            $('qfRetryBtn').classList.remove('qf-hidden');
        }
    }

    function retry() {
        $('qfResults').classList.add('qf-hidden');
        $('qfResults').className = 'qf-results qf-hidden';
        $('qfRetryBtn').classList.add('qf-hidden');
        
        // Show title and subtitle on start screen
        $('qfTitle').classList.remove('qf-hidden');
        $('qfSubtitle').classList.remove('qf-hidden');
        
        $('qfInstructions').classList.remove('qf-hidden');
        $('qfStartBtn').classList.remove('qf-hidden');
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
                    game_type: 'quick_fire',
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

    $('qfStartBtn').onclick = start;
    $('qfRetryBtn').onclick = retry;
})();
</script>