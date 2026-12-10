(() => {
    const activeAnimations = new WeakMap();

    function animateCount(element, target, formatter) {
        const targetValue = Number(target);
        if (!Number.isFinite(targetValue)) return;

        if (activeAnimations.get(element)?.target === targetValue) return;

        const previousValue = Number(element.dataset.countCurrent);
        const startValue = Number.isFinite(previousValue) ? previousValue : 0;
        const animation = { target: targetValue };
        activeAnimations.set(element, animation);

        const setValue = value => {
            element.dataset.countCurrent = String(value);
            element.textContent = formatter(value);
        };

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || startValue === targetValue) {
            setValue(targetValue);
            activeAnimations.delete(element);
            return;
        }

        const startTime = performance.now();
        const duration = 850;
        const update = timestamp => {
            if (activeAnimations.get(element) !== animation) return;
            if (!element.isConnected) {
                activeAnimations.delete(element);
                return;
            }

            const progress = Math.min((timestamp - startTime) / duration, 1);
            const easedProgress = 1 - Math.pow(1 - progress, 3);
            setValue(startValue + (targetValue - startValue) * easedProgress);

            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                setValue(targetValue);
                activeAnimations.delete(element);
            }
        };

        setValue(startValue);
        requestAnimationFrame(update);
    }

    function animateInitialCounts() {
        document.querySelectorAll('[data-count-up]').forEach(element => {
            const target = Number(element.textContent.replace(/[^\d.-]/g, ''));
            const decimals = Number(element.dataset.countDecimals || 0);
            const prefix = element.dataset.countPrefix || '';
            const suffix = element.dataset.countSuffix || '';
            const formatter = value => `${prefix}${value.toLocaleString(undefined, {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            })}${suffix}`;

            animateCount(element, target, formatter);
        });
    }

    window.peopleSphereCountUp = { animateCount };
    animateInitialCounts();
})();
