<!-- Vendor JS Files -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
    crossorigin="anonymous"></script>
<script src="<?= URLROOT ?>/assets/vendor/aos/aos.js"></script>
<script src="<?= URLROOT ?>/assets/vendor/glightbox/js/glightbox.min.js"></script>

<!-- Main JS File -->
<script src="<?= URLROOT ?>/assets/js/main.js?v=<?= @filemtime(dirname(APPROOT) . '/public/assets/js/main.js') ?>"></script>

<script>
    // --- Reveal on Scroll Logic ---
    function reveal() {
        var reveals = document.querySelectorAll(".reveal");
        for (var i = 0; i < reveals.length; i++) {
            var windowHeight = window.innerHeight;
            var elementTop = reveals[i].getBoundingClientRect().top;
            var elementVisible = 150;
            if (elementTop < windowHeight - elementVisible) {
                reveals[i].classList.add("active");

                // Trigger counter if it's a stat-number
                let num = reveals[i].querySelector('.stat-number');
                if (num && !num.classList.contains('done')) {
                    startCounter(num);
                }
            }
        }
    }

    function startCounter(el) {
        el.classList.add('done');
        const target = +el.getAttribute('data-target');
        const increment = target / 100;
        let count = 0;

        const updateCount = () => {
            if (count < target) {
                count += increment;
                el.innerText = Math.ceil(count) + (target > 5 ? '+' : '');
                setTimeout(updateCount, 20);
            } else {
                el.innerText = target + (target > 5 ? '+' : '');
            }
        };
        updateCount();
    }

    window.addEventListener("scroll", reveal);
    window.onload = reveal;

    // --- Modern theme: reveal sections slightly before they enter the viewport ---
    (function () {
        var items = document.querySelectorAll('[data-fh-reveal]');
        if (!items.length || !('IntersectionObserver' in window)) return;
        document.documentElement.classList.add('fh-js');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px 15% 0px' });
        items.forEach(function (el) { io.observe(el); });
    })();
</script>