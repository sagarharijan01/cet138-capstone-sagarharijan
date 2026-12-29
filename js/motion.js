// SwasthyaCare 3D depth and motion effects (plain JS, no libraries)

document.addEventListener('DOMContentLoaded', function () {
    // Respect user setting to reduce motion
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) {
        return;
    }

    // Only apply mouse tilt on devices with a real mouse/pointer (not touch screens)
    const hasFinePointer = window.matchMedia('(pointer: fine)').matches;

    // 1. Hero 3D token stack: gentle float + mouse tilt (max 10deg)
    const heroStack = document.getElementById('heroTokenStack');
    if (heroStack) {
        heroStack.style.animation = 'tokenFloat 6s ease-in-out infinite';

        if (hasFinePointer) {
            const heroSection = heroStack.closest('.hero-section');
            if (heroSection) {
                heroSection.addEventListener('mousemove', function (e) {
                    const rect = heroStack.getBoundingClientRect();
                    const centerX = rect.left + rect.width / 2;
                    const centerY = rect.top + rect.height / 2;

                    const percentX = Math.max(-1, Math.min(1, (e.clientX - centerX) / 260));
                    const percentY = Math.max(-1, Math.min(1, (e.clientY - centerY) / 260));

                    const rotateY = -14 + percentX * 10;
                    const rotateX = 6 - percentY * 10;
                    heroStack.style.transform =
                        'rotateY(' + rotateY.toFixed(1) + 'deg) rotateX(' + rotateX.toFixed(1) + 'deg)';
                });

                heroSection.addEventListener('mouseleave', function () {
                    heroStack.style.transform = 'rotateY(-14deg) rotateX(6deg)';
                });
            }
        }
    }

    // 2. After booking: flip the new token slip in once
    const newToken = document.getElementById('newTokenSlip');
    if (newToken) {
        newToken.style.animation = 'tokenFlipIn 0.7s ease-out both';
    }

    // 3. Login page: soft scale-in for the arched window motif
    const loginArch = document.getElementById('loginArch');
    if (loginArch) {
        loginArch.style.animation = 'archOpen 0.65s ease-out both';
    }

    // 4. Doctor cards: subtle tilt on mouse hover (no tilt on touch screens)
    if (hasFinePointer) {
        const doctorCards = document.querySelectorAll('.doctor-card');
        doctorCards.forEach(function (card) {
            card.addEventListener('mousemove', function (e) {
                const rect = card.getBoundingClientRect();
                const x = (e.clientX - rect.left) / rect.width - 0.5;
                const y = (e.clientY - rect.top) / rect.height - 0.5;
                card.style.transform =
                    'perspective(700px) translateY(-4px) rotateY(' + (x * 6).toFixed(1) + 'deg) rotateX(' + (-y * 6).toFixed(1) + 'deg)';
            });
            card.addEventListener('mouseleave', function () {
                card.style.transform = '';
            });
        });
    }

    // 5. Sections fade and rise once when scrolled into view
    // Content starts visible in CSS, so it still shows if JavaScript is disabled
    const revealSections = document.querySelectorAll('.reveal-section');
    if (revealSections.length > 0 && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealSections.forEach(function (sec) {
            sec.style.opacity = '0';
            sec.style.transform = 'translateY(18px)';
            observer.observe(sec);
        });
    }

    // 6. Dashboard: count stat numbers up once
    const statNumbers = document.querySelectorAll('[data-count]');
    statNumbers.forEach(function (el) {
        const target = parseInt(el.getAttribute('data-count'), 10);
        if (isNaN(target) || target === 0) return;

        let current = 0;
        const step = Math.max(1, Math.ceil(target / 20));
        const timer = setInterval(function () {
            current += step;
            if (current >= target) {
                el.textContent = String(target);
                clearInterval(timer);
            } else {
                el.textContent = String(current);
            }
        }, 30);
    });

    // 7. Dashboard: grow department bars from 0 to their PHP width
    const deptBars = document.querySelectorAll('.dept-bar-fill[data-width]');
    deptBars.forEach(function (bar) {
        const finalWidth = bar.getAttribute('data-width');
        bar.style.width = '0%';
        setTimeout(function () {
            bar.style.width = finalWidth;
        }, 80);
    });

    // 8. Live queue: flip the 'Now serving' block and slide the strip when token changes
    window.animateQueueChange = function () {
        const block = document.getElementById('nowServingBlock');
        const strip = document.getElementById('queueStrip');

        if (block) {
            block.style.animation = 'tokenFlipIn 0.55s ease-out';
        }
        if (strip) {
            strip.style.transition = 'transform 0.35s ease';
            strip.style.transform = 'translateX(-10px)';
            setTimeout(function () {
                strip.style.transform = 'translateX(0)';
            }, 350);
        }
    };
});
