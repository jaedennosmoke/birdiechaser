<?php
/**
 * Birdie Memory Match Game Template
 * 
 * Classic memory/concentration card matching game with golf-themed icons.
 * Users must match all pairs before time expires to win.
 * Outputs game content only — wrapper/header handled by game-handler.php.
 * 
 * JSON Structure Required:
 * {
 *   "meta": {
 *     "game_name": "Birdie Memory Match",
 *     "short_description": "...",
 *     "instructions": "...",
 *     "entry_criteria": "...",
 *     "success_message": "...",
 *     "failure_message": "..."
 *   },
 *   "settings": {
 *     "time_limit": 60,
 *     "total_pairs": 8
 *   },
 *   "card_pairs": [
 *     {"icon": "🐦", "name": "Birdie"},
 *     ...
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
    isset( $game_data['card_pairs'] ) &&
    is_array( $game_data['card_pairs'] ) &&
    count( $game_data['card_pairs'] ) > 0
);

if ( ! $has_valid_data ) {
    ?>
    <div style="padding: 20px; background: #fff3cd; border-radius: 8px; text-align: center;">
        <h3 style="color: #856404; margin: 0 0 10px 0; font-size: 1.1rem;">⚠️ Game Not Configured</h3>
        <p style="color: #856404; margin: 0; font-size: 0.9rem;">This game is missing required data.</p>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
            <p style="color: #856404; margin: 10px 0 0 0; font-size: 0.8rem;">
                Admin: JSON needs <code>meta</code>, <code>settings</code>, and <code>card_pairs</code> arrays.
            </p>
        <?php endif; ?>
    </div>
    <?php
    return;
}

// =============================================================================
// EXTRACT DATA
// =============================================================================

$meta        = $game_data['meta'];
$settings    = $game_data['settings'];
$card_pairs  = $game_data['card_pairs'];
$total_pairs = isset( $settings['total_pairs'] ) ? $settings['total_pairs'] : count( $card_pairs );
$time_limit  = isset( $settings['time_limit'] ) ? $settings['time_limit'] : 60;

// Check for arcade mode (set by game-handler.php)
$is_arcade = isset( $arcade_mode ) && $arcade_mode === true;

// Get asset URL for card back image
$asset_base_url = plugins_url( 'assets/', dirname( __FILE__ ) );

$js_config = array(
    'meta'       => $meta,
    'settings'   => array(
        'time_limit'  => $time_limit,
        'total_pairs' => $total_pairs,
    ),
    'card_pairs'     => $card_pairs,
    'card_back_image' => $asset_base_url . 'gurdy-sprite-square-300px.png',
);
?>

<style>
    /* Memory Match - Game Content Only (no outer wrapper) */
    .mm-title {
        font-family: var(--font-heading);
        font-weight: var(--font-weight-bold);
        font-size: clamp(1.2rem, 4vw, 1.5rem);
        color: var(--color-brown-dark);
        margin: 0 0 6px 0;
        text-align: center;
        line-height: 1.2;
    }

    .mm-subtitle {
        color: var(--color-text-muted);
        margin: 0 0 20px 0;
        font-size: clamp(0.85rem, 2.5vw, 0.95rem);
        text-align: center;
        font-weight: var(--font-weight-medium);
    }

    .mm-instructions {
        background: var(--color-cream-medium);
        border: var(--stroke-thin) solid var(--color-brown-dark);
        border-radius: var(--radius-standard);
        padding: 15px;
        margin-bottom: 20px;
    }

    .mm-instructions h3 {
        font-family: var(--font-heading);
        font-size: clamp(0.95rem, 2.5vw, 1.05rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
    }

    .mm-instructions p {
        font-size: clamp(0.85rem, 2.5vw, 0.9rem);
        color: var(--color-brown-dark);
        margin: 0 0 8px 0;
        line-height: 1.5;
    }

    .mm-instructions .entry-criteria {
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        margin: 12px 0 0 0;
        padding-top: 12px;
        border-top: var(--stroke-thin) solid var(--color-brown-dark);
    }

    .mm-game-info {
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

    .mm-pairs-counter {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        white-space: nowrap;
    }

    .mm-timer {
        font-size: clamp(1.2rem, 3.5vw, 1.4rem);
        font-weight: var(--font-weight-bold);
        color: var(--color-brown-dark);
        min-width: 50px;
        text-align: right;
        transition: color 0.3s ease;
    }

    .mm-timer.warning {
        color: #dc2626;
        animation: mmTimerPulse 0.6s ease-in-out infinite;
    }

    /* 4x4 Card Grid */
    .mm-game-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 20px;
        max-width: 320px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Individual Card */
    .mm-card {
        aspect-ratio: 1;
        border-radius: var(--radius-small);
        cursor: pointer;
        position: relative;
        transform-style: preserve-3d;
        transition: transform 0.5s ease;
        background: var(--color-brown-dark);
        border: 3px solid var(--color-brown-darker, #3d2314);
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }

    /* Hover only on devices that support it (not touch) */
    @media (hover: hover) {
        .mm-card:hover:not(.matched):not(.flipped) {
            transform: scale(1.05);
        }
    }

    /* Active state for immediate tap feedback on touch */
    .mm-card:active:not(.matched):not(.flipped) {
        transform: scale(0.95);
    }

    .mm-card.flipped {
        transform: rotateY(180deg);
    }

    .mm-card.matched {
        opacity: 0.5;
        cursor: default;
        transform: rotateY(180deg) scale(0.95);
    }

    .mm-card-face {
        position: absolute;
        width: 100%;
        height: 100%;
        backface-visibility: hidden;
        border-radius: calc(var(--radius-small) - 2px);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .mm-card-front {
        background: var(--color-cream-light);
        border: 2px solid var(--color-text-muted);
        font-size: clamp(1.8rem, 8vw, 2.2rem);
        transform: rotateY(180deg);
    }

    .mm-card-back {
        background: var(--color-brown-dark);
        color: var(--color-cream-light);
        padding: 8px;
    }

    .mm-card-back img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: calc(var(--radius-small) - 4px);
    }

    .mm-controls {
        text-align: center;
        margin-top: 20px;
    }

    .mm-btn {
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
        .mm-btn:hover {
            opacity: 0.9;
        }
    }

    .mm-btn:focus {
        outline: none;
    }

    /* Active state for immediate tap feedback on touch */
    .mm-btn:active {
        opacity: 0.85;
        transform: scale(0.98);
    }

    .mm-btn:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }

    .mm-btn.secondary {
        background: var(--color-yellow-bright);
        color: var(--color-brown-dark);
    }

    .mm-results {
        padding: 28px 20px;
        background: var(--color-cream-medium);
        border-radius: var(--radius-standard);
        border: var(--stroke-medium) solid var(--color-brown-dark);
        text-align: center;
        margin-bottom: 20px;
    }

    .mm-results.success {
        background: #f2daa0;
    }

    .mm-results.warning {
        background: #f2daa0;
    }

    .mm-result-icon {
        font-size: clamp(2.5rem, 10vw, 3.5rem);
        margin: 0 0 12px 0;
    }

    .mm-message {
        font-size: clamp(0.9rem, 2.5vw, 1rem);
        font-weight: var(--font-weight-medium);
        color: var(--color-brown-dark);
        line-height: 1.5;
        margin: 0;
    }

    .mm-hidden {
        display: none;
    }

    @keyframes mmTimerPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.12); }
    }

    @keyframes mmMatchPop {
        0% { transform: rotateY(180deg) scale(0.95); }
        50% { transform: rotateY(180deg) scale(1.1); }
        100% { transform: rotateY(180deg) scale(0.95); }
    }

    .mm-card.just-matched {
        animation: mmMatchPop 0.4s ease;
    }

    @media (prefers-reduced-motion: reduce) {
        .mm-card { transition: none; }
        .mm-timer.warning { animation: none; }
        .mm-card.just-matched { animation: none; }
    }

    /* Tablet and up */
    @media (min-width: 640px) {
        .mm-title {
            font-size: 1.4rem;
            margin-bottom: 8px;
        }
        
        .mm-game-grid {
            gap: 12px;
            max-width: 380px;
        }
        
        .mm-card-front {
            font-size: 2.5rem;
        }
        
        .mm-instructions {
            padding: 18px;
        }
        
        .mm-game-info {
            padding: 14px 18px;
        }
    }
</style>

<!-- Game Title & Description -->
<h2 class="mm-title" id="mmTitle"><?php echo esc_html( $meta['game_name'] ); ?></h2>
<p class="mm-subtitle" id="mmSubtitle"><?php echo esc_html( $meta['short_description'] ); ?></p>

<!-- Instructions (shown before game starts) -->
<div class="mm-instructions" id="mmInstructions">
    <h3>📋 How to Play</h3>
    <p><?php echo esc_html( $meta['instructions'] ); ?></p>
    <p class="entry-criteria">🎯 <?php echo esc_html( $meta['entry_criteria'] ); ?></p>
</div>

<!-- Game Info Bar (hidden until game starts) -->
<div class="mm-game-info mm-hidden" id="mmGameInfo">
    <div class="mm-pairs-counter">Pairs: <span id="mmPairsFound">0</span>/<?php echo esc_html( $total_pairs ); ?></div>
    <div class="mm-timer" id="mmTimer"><?php echo esc_html( $time_limit ); ?>s</div>
</div>

<!-- Card Grid (hidden until game starts) -->
<div class="mm-game-grid mm-hidden" id="mmGameGrid"></div>

<!-- Results (hidden until game ends) -->
<div id="mmResults" class="mm-results mm-hidden">
    <div class="mm-result-icon" id="mmResultIcon"></div>
    <div class="mm-message" id="mmMessage"></div>
</div>

<!-- Controls -->
<div class="mm-controls">
    <button class="mm-btn" id="mmStartBtn">Start Game</button>
    <button class="mm-btn secondary mm-hidden" id="mmRetryBtn">Try Again</button>
</div>

<script>
(function() {
    // Check for arcade mode (set by PHP)
    const arcade_mode = <?php echo $is_arcade ? 'true' : 'false'; ?>;
    const config = <?php echo wp_json_encode( $js_config ); ?>;
    
    let state = {
        cards: [],
        flippedCards: [],
        matchedPairs: 0,
        totalPairs: config.settings.total_pairs,
        timeLimit: config.settings.time_limit,
        timeLeft: 0,
        active: false,
        canFlip: true,
        timer: null
    };

    const $ = id => document.getElementById(id);

    function shuffle(arr) {
        for (let i = arr.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [arr[i], arr[j]] = [arr[j], arr[i]];
        }
        return arr;
    }

    function createCards() {
        const icons = config.card_pairs.map(p => p.icon);
        const pairs = [...icons, ...icons];
        return shuffle(pairs).map((icon, i) => ({
            id: i,
            icon: icon,
            isFlipped: false,
            isMatched: false
        }));
    }

    function renderCards() {
        const grid = $('mmGameGrid');
        grid.innerHTML = '';
        
        state.cards.forEach(card => {
            const el = document.createElement('div');
            el.className = 'mm-card' + (card.isFlipped ? ' flipped' : '') + (card.isMatched ? ' matched' : '');
            el.dataset.cardId = card.id;
            el.onclick = () => flipCard(card.id);
            el.innerHTML = `
                <div class="mm-card-face mm-card-back"><img src="${config.card_back_image}" alt="Gurdy" draggable="false"></div>
                <div class="mm-card-face mm-card-front">${card.icon}</div>
            `;
            grid.appendChild(el);
        });
    }

    function flipCard(cardId) {
        if (!state.active || !state.canFlip) return;
        
        const card = state.cards[cardId];
        if (card.isFlipped || card.isMatched || state.flippedCards.length >= 2) return;
        
        card.isFlipped = true;
        state.flippedCards.push(card);
        renderCards();
        
        if (state.flippedCards.length === 2) {
            state.canFlip = false;
            setTimeout(checkMatch, 800);
        }
    }

    function checkMatch() {
        const [c1, c2] = state.flippedCards;
        
        if (c1.icon === c2.icon) {
            c1.isMatched = true;
            c2.isMatched = true;
            state.matchedPairs++;
            $('mmPairsFound').textContent = state.matchedPairs;
            
            // Flash matched cards
            renderCards();
            const matchedEls = document.querySelectorAll('.mm-card.matched:not(.just-matched)');
            matchedEls.forEach(el => {
                if (el.dataset.cardId == c1.id || el.dataset.cardId == c2.id) {
                    el.classList.add('just-matched');
                    setTimeout(() => el.classList.remove('just-matched'), 400);
                }
            });
            
            if (state.matchedPairs === state.totalPairs) {
                gameWon();
            }
        } else {
            c1.isFlipped = false;
            c2.isFlipped = false;
            renderCards();
        }
        
        state.flippedCards = [];
        state.canFlip = true;
    }

    function startTimer() {
        state.timeLeft = state.timeLimit;
        updateTimer();
        
        state.timer = setInterval(() => {
            state.timeLeft--;
            updateTimer();
            if (state.timeLeft <= 0) {
                clearInterval(state.timer);
                gameOver();
            }
        }, 1000);
    }

    function updateTimer() {
        const el = $('mmTimer');
        el.textContent = state.timeLeft + 's';
        el.classList.toggle('warning', state.timeLeft <= 10);
    }

    function start() {
        state.cards = createCards();
        state.flippedCards = [];
        state.matchedPairs = 0;
        state.active = true;
        state.canFlip = true;
        
        // Hide title during gameplay to save space
        $('mmTitle').classList.add('mm-hidden');
        $('mmSubtitle').classList.add('mm-hidden');
        
        $('mmStartBtn').classList.add('mm-hidden');
        $('mmRetryBtn').classList.add('mm-hidden');
        $('mmInstructions').classList.add('mm-hidden');
        $('mmResults').classList.add('mm-hidden');
        $('mmGameInfo').classList.remove('mm-hidden');
        $('mmGameGrid').classList.remove('mm-hidden');
        $('mmPairsFound').textContent = '0';
        
        renderCards();
        startTimer();
    }

    function gameWon() {
        clearInterval(state.timer);
        state.active = false;
        
        $('mmGameGrid').classList.add('mm-hidden');
        $('mmGameInfo').classList.add('mm-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('mmTitle').classList.remove('mm-hidden');
        
        const results = $('mmResults');
        results.classList.remove('mm-hidden');
        results.className = 'mm-results success';
        $('mmResultIcon').textContent = '🏆';
        $('mmMessage').textContent = config.meta.success_message;
        
        markComplete();
    }

    function gameOver() {
        state.active = false;
        
        $('mmGameGrid').classList.add('mm-hidden');
        $('mmGameInfo').classList.add('mm-hidden');
        
        // Show title on results screen (subtitle stays hidden)
        $('mmTitle').classList.remove('mm-hidden');
        
        const results = $('mmResults');
        results.classList.remove('mm-hidden');
        results.className = 'mm-results warning';
        $('mmResultIcon').textContent = '⏰';
        $('mmMessage').textContent = config.meta.failure_message;
        $('mmRetryBtn').classList.remove('mm-hidden');
    }

    function retry() {
        $('mmResults').classList.add('mm-hidden');
        $('mmRetryBtn').classList.add('mm-hidden');
        
        // Show title on start screen
        $('mmTitle').classList.remove('mm-hidden');
        $('mmSubtitle').classList.remove('mm-hidden');
        
        $('mmInstructions').classList.remove('mm-hidden');
        $('mmStartBtn').classList.remove('mm-hidden');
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
                    game_type: 'memory_match',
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

    $('mmStartBtn').onclick = start;
    $('mmRetryBtn').onclick = retry;
})();
</script>