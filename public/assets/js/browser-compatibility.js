/**
 * Browser Compatibility and Performance Optimization
 */

class BrowserCompatibility {
    constructor() {
        this.browserInfo = this.detectBrowser();
        this.init();
    }

    init() {
        this.addBrowserClasses();
        this.polyfillFeatures();
        this.optimizePerformance();
        this.handleLegacyBrowsers();
    }

    detectBrowser() {
        const userAgent = navigator.userAgent;
        const browser = {
            name: 'unknown',
            version: 0,
            isModern: true,
            supportsES6: true,
            supportsFetch: typeof fetch !== 'undefined',
            supportsIntersectionObserver: 'IntersectionObserver' in window,
            supportsWebP: false
        };

        // Detect browser
        if (userAgent.includes('Chrome')) {
            browser.name = 'chrome';
            browser.version = parseInt(userAgent.match(/Chrome\/(\d+)/)[1]);
        } else if (userAgent.includes('Firefox')) {
            browser.name = 'firefox';
            browser.version = parseInt(userAgent.match(/Firefox\/(\d+)/)[1]);
        } else if (userAgent.includes('Safari') && !userAgent.includes('Chrome')) {
            browser.name = 'safari';
            browser.version = parseInt(userAgent.match(/Version\/(\d+)/)[1]);
        } else if (userAgent.includes('Edge')) {
            browser.name = 'edge';
            browser.version = parseInt(userAgent.match(/Edge\/(\d+)/)[1]);
        } else if (userAgent.includes('MSIE') || userAgent.includes('Trident')) {
            browser.name = 'ie';
            const match = userAgent.match(/(?:MSIE |rv:)(\d+)/);
            browser.version = match ? parseInt(match[1]) : 11;
            browser.isModern = false;
            browser.supportsES6 = false;
        }

        // Check for modern browser features
        browser.isModern = browser.version >= this.getMinimumVersion(browser.name);
        
        // Test WebP support
        this.testWebPSupport().then(supported => {
            browser.supportsWebP = supported;
        });

        return browser;
    }

    getMinimumVersion(browserName) {
        const minimumVersions = {
            chrome: 60,
            firefox: 55,
            safari: 12,
            edge: 79,
            ie: 999 // IE is not supported
        };
        return minimumVersions[browserName] || 999;
    }

    addBrowserClasses() {
        const classes = [
            `browser-${this.browserInfo.name}`,
            `browser-version-${this.browserInfo.version}`,
            this.browserInfo.isModern ? 'modern-browser' : 'legacy-browser'
        ];

        if (!this.browserInfo.supportsFetch) {
            classes.push('no-fetch');
        }

        if (!this.browserInfo.supportsIntersectionObserver) {
            classes.push('no-intersection-observer');
        }

        document.documentElement.classList.add(...classes);
    }

    polyfillFeatures() {
        // Polyfill for fetch API
        if (!this.browserInfo.supportsFetch) {
            this.loadPolyfill('https://cdn.jsdelivr.net/npm/whatwg-fetch@3.6.2/dist/fetch.umd.js');
        }

        // Polyfill for IntersectionObserver
        if (!this.browserInfo.supportsIntersectionObserver) {
            this.loadPolyfill('https://cdn.jsdelivr.net/npm/intersection-observer@0.12.0/intersection-observer.js');
        }

        // Polyfill for CSS custom properties (IE)
        if (this.browserInfo.name === 'ie') {
            this.loadPolyfill('https://cdn.jsdelivr.net/npm/css-vars-ponyfill@2.4.7/dist/css-vars-ponyfill.min.js', () => {
                if (window.cssVars) {
                    window.cssVars();
                }
            });
        }

        // Polyfill for Object.assign
        if (!Object.assign) {
            this.polyfillObjectAssign();
        }

        // Polyfill for Array.from
        if (!Array.from) {
            this.polyfillArrayFrom();
        }
    }

    loadPolyfill(url, callback) {
        const script = document.createElement('script');
        script.src = url;
        script.onload = callback;
        script.onerror = () => {
            console.warn(`Failed to load polyfill: ${url}`);
        };
        document.head.appendChild(script);
    }

    polyfillObjectAssign() {
        Object.assign = function(target) {
            if (target == null) {
                throw new TypeError('Cannot convert undefined or null to object');
            }
            const to = Object(target);
            for (let index = 1; index < arguments.length; index++) {
                const nextSource = arguments[index];
                if (nextSource != null) {
                    for (const nextKey in nextSource) {
                        if (Object.prototype.hasOwnProperty.call(nextSource, nextKey)) {
                            to[nextKey] = nextSource[nextKey];
                        }
                    }
                }
            }
            return to;
        };
    }

    polyfillArrayFrom() {
        Array.from = function(arrayLike, mapFn, thisArg) {
            const C = this;
            const items = Object(arrayLike);
            if (arrayLike == null) {
                throw new TypeError('Array.from requires an array-like object - not null or undefined');
            }
            const mapFunction = mapFn === undefined ? undefined : mapFn;
            if (typeof mapFunction !== 'undefined' && typeof mapFunction !== 'function') {
                throw new TypeError('Array.from: when provided, the second argument must be a function');
            }
            const len = parseInt(items.length);
            const A = typeof C === 'function' ? Object(new C(len)) : new Array(len);
            let k = 0;
            while (k < len) {
                const kValue = items[k];
                const mappedValue = mapFunction ? mapFunction.call(thisArg, kValue, k) : kValue;
                A[k] = mappedValue;
                k += 1;
            }
            A.length = len;
            return A;
        };
    }

    optimizePerformance() {
        // Lazy load images
        this.setupLazyLoading();
        
        // Optimize animations for older browsers
        this.optimizeAnimations();
        
        // Debounce resize events
        this.debounceResizeEvents();
        
        // Optimize scroll performance
        this.optimizeScrolling();
    }

    setupLazyLoading() {
        if (this.browserInfo.supportsIntersectionObserver) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        observer.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img[data-src]').forEach(img => {
                img.classList.add('lazy');
                imageObserver.observe(img);
            });
        } else {
            // Fallback for browsers without IntersectionObserver
            document.querySelectorAll('img[data-src]').forEach(img => {
                img.src = img.dataset.src;
            });
        }
    }

    optimizeAnimations() {
        // Reduce animations for older browsers
        if (!this.browserInfo.isModern) {
            const style = document.createElement('style');
            style.textContent = `
                * {
                    animation-duration: 0.01ms !important;
                    animation-delay: 0.01ms !important;
                    transition-duration: 0.01ms !important;
                    transition-delay: 0.01ms !important;
                }
            `;
            document.head.appendChild(style);
        }

        // Respect user's motion preferences
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('reduce-motion');
        }
    }

    debounceResizeEvents() {
        let resizeTimeout;
        const originalAddEventListener = window.addEventListener;
        
        window.addEventListener = function(type, listener, options) {
            if (type === 'resize') {
                const debouncedListener = function(event) {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(() => listener(event), 250);
                };
                return originalAddEventListener.call(this, type, debouncedListener, options);
            }
            return originalAddEventListener.call(this, type, listener, options);
        };
    }

    optimizeScrolling() {
        // Use passive event listeners for scroll events
        let supportsPassive = false;
        try {
            const opts = Object.defineProperty({}, 'passive', {
                get: function() {
                    supportsPassive = true;
                }
            });
            window.addEventListener('testPassive', null, opts);
            window.removeEventListener('testPassive', null, opts);
        } catch (e) {}

        if (supportsPassive) {
            // Override scroll event listeners to use passive by default
            const originalAddEventListener = EventTarget.prototype.addEventListener;
            EventTarget.prototype.addEventListener = function(type, listener, options) {
                if (type === 'scroll' || type === 'touchstart' || type === 'touchmove') {
                    if (typeof options === 'boolean') {
                        options = { capture: options, passive: true };
                    } else if (typeof options === 'object' && options.passive === undefined) {
                        options.passive = true;
                    }
                }
                return originalAddEventListener.call(this, type, listener, options);
            };
        }
    }

    handleLegacyBrowsers() {
        if (!this.browserInfo.isModern) {
            this.showBrowserWarning();
            this.provideFallbacks();
        }
    }

    showBrowserWarning() {
        const warning = document.createElement('div');
        warning.className = 'browser-warning';
        warning.innerHTML = `
            <div class="alert alert-warning-modern" style="margin: 1rem; border-radius: 8px;">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Browser Compatibility Notice:</strong>
                You are using an outdated browser. Some features may not work correctly.
                Please consider updating to a modern browser for the best experience.
                <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;
        document.body.insertBefore(warning, document.body.firstChild);
    }

    provideFallbacks() {
        // Fallback for CSS Grid
        if (!this.supportsCSS('display', 'grid')) {
            document.documentElement.classList.add('no-css-grid');
        }

        // Fallback for Flexbox
        if (!this.supportsCSS('display', 'flex')) {
            document.documentElement.classList.add('no-flexbox');
        }

        // Fallback for CSS Custom Properties
        if (!this.supportsCSS('--test', 'test')) {
            document.documentElement.classList.add('no-css-variables');
        }
    }

    supportsCSS(property, value) {
        const element = document.createElement('div');
        element.style[property] = value;
        return element.style[property] === value;
    }

    async testWebPSupport() {
        return new Promise((resolve) => {
            const webP = new Image();
            webP.onload = webP.onerror = function() {
                resolve(webP.height === 2);
            };
            webP.src = 'data:image/webp;base64,UklGRjoAAABXRUJQVlA4IC4AAACyAgCdASoCAAIALmk0mk0iIiIiIgBoSygABc6WWgAA/veff/0PP8bA//LwYAAA';
        });
    }

    // Performance monitoring
    measurePerformance() {
        if ('performance' in window) {
            window.addEventListener('load', () => {
                setTimeout(() => {
                    const perfData = performance.getEntriesByType('navigation')[0];
                    const loadTime = perfData.loadEventEnd - perfData.loadEventStart;
                    const domContentLoaded = perfData.domContentLoadedEventEnd - perfData.domContentLoadedEventStart;
                    
                    console.log('Performance Metrics:', {
                        loadTime: loadTime + 'ms',
                        domContentLoaded: domContentLoaded + 'ms',
                        browser: this.browserInfo.name,
                        version: this.browserInfo.version
                    });
                }, 0);
            });
        }
    }

    // Public API
    static getInstance() {
        if (!window.browserCompatibility) {
            window.browserCompatibility = new BrowserCompatibility();
        }
        return window.browserCompatibility;
    }

    getBrowserInfo() {
        return this.browserInfo;
    }

    isFeatureSupported(feature) {
        const features = {
            fetch: this.browserInfo.supportsFetch,
            intersectionObserver: this.browserInfo.supportsIntersectionObserver,
            webp: this.browserInfo.supportsWebP,
            es6: this.browserInfo.supportsES6,
            modern: this.browserInfo.isModern
        };
        return features[feature] || false;
    }
}

// Initialize browser compatibility when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    BrowserCompatibility.getInstance();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = BrowserCompatibility;
}