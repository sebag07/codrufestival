/**
 * CODRU 7 homepage hero.
 *
 * Gives the hero video the cut that fits the screen: portrait on screens 4:5 or narrower, landscape on the rest.
 * PORTRAIT_QUERY must match the media query of the portrait hero layout in style.css. The video swaps when the
 * screen turns. With "reduce motion" on, the video stays on its first frame (the background in style.css) until
 * someone presses play.
 */
(function () {
    var PORTRAIT_QUERY = '(max-aspect-ratio: 4/5)';

    var video = document.querySelector('.js-codru7-hero-video');
    if (!video) {
        return;
    }

    var toggle = document.querySelector('.js-codru7-hero-toggle');
    var portrait = window.matchMedia(PORTRAIT_QUERY);
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var pausedByVisitor = reducedMotion.matches;
    var currentCut = null;

    function setToggleState(isPlaying) {
        if (!toggle) {
            return;
        }

        toggle.hidden = false;
        toggle.classList.toggle('is-paused', !isPlaying);
        toggle.setAttribute('aria-label', isPlaying ? toggle.dataset.labelPause : toggle.dataset.labelPlay);
    }

    function play() {
        var attempt = video.play();
        if (attempt && typeof attempt.catch === 'function') {
            // Autoplay refused (Low Power Mode, data saver): stay on the first frame and offer the play button.
            attempt.catch(function () {
                setToggleState(false);
            });
        }
    }

    function loadCut() {
        var cut = portrait.matches ? 'portrait' : 'landscape';
        if (cut === currentCut) {
            return;
        }

        currentCut = cut;
        video.src = video.dataset[cut + 'Src'];
        video.preload = pausedByVisitor ? 'none' : 'auto';

        if (pausedByVisitor) {
            setToggleState(false);
        } else {
            play();
        }
    }

    video.addEventListener('play', function () {
        setToggleState(true);
    });
    video.addEventListener('pause', function () {
        setToggleState(false);
    });

    if (toggle) {
        toggle.addEventListener('click', function () {
            if (video.paused) {
                pausedByVisitor = false;
                play();
            } else {
                pausedByVisitor = true;
                video.pause();
            }
        });
    }

    if (typeof portrait.addEventListener === 'function') {
        portrait.addEventListener('change', loadCut);
    } else if (typeof portrait.addListener === 'function') {
        portrait.addListener(loadCut);
    }

    loadCut();
})();
