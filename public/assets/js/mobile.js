/**
 * Mobile-specific JavaScript functionality
 */

class MobileOptimizer {
    constructor() {
        this.isMobile = window.innerWidth <= 768;
        this.isTouch = 'ontouchstart' in window;
        this.init();
    }

    init() {
        this.detectDevice();
        this.optimizeForTouch();
        this.handleOrientationChange();
        this.optimizeScrolling();
        this.handleKeyboard();
        this.optimizeTables();
        this.bindMobileEvents();
    }

    detectDevice() {
        // Add device classes to body
        document.body.classList.add(this.isMobile ? 'mobile-device' : 'desktop-device');
        document.body.classList.add(this.isTouch ? 'touch-device' : 'no-touch');
        
        // Detect iOS
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent);
        if (isIOS) {
            document.body.classList.add('ios-device');
        }
        
        // Detect Android
        const isAndroid = /Android/.test(navigator.userAgent);
        if (isAndroid) {
            document.body.classList.add('android-device');
        }
    }

    optimizeForTouch() {
        if (!this.isTouch) return;

        // Add touch-friendly classes
        document.querySelectorAll('.btn, .nav-link, .dropdown-item').forEach(element => {
            element.classList.add('touch-optimized');
        });

        // Improve touch scrolling
        document.querySelectorAll('.table-responsive, .modal-body, .sidebar').forEach(element => {
            element.style.webkitOverflowScrolling = 'touch';
        });

        // Add touch feedback
        this.addTouchFeedback();
    }

    addTouchFeedback() {
        document.addEventListener('touchstart', (e) => {
            if (e.target.matches('.btn, .nav-link, .card-modern')) {
                e.target.classList.add('touch-active');
            }
        });

        document.addEventListener('touchend', (e) => {
            if (e.target.matches('.btn, .nav-link, .card-modern')) {
                setTimeout(() => {
                    e.target.classList.remove('touch-active');
                }, 150);
            }
        });
    }

    handleOrientationChange() {
        window.addEventListener('orientationchange', () => {
            // Delay to allow for orientation change to complete
            setTimeout(() => {
                this.isMobile = window.innerWidth <= 768;
                this.optimizeTables();
                this.adjustModalSizes();
                
                // Close mobile sidebar on orientation change
                if (this.isMobile) {
                    this.closeMobileSidebar();
                }
            }, 100);
        });

        // Also handle resize events
        let resizeTimeout;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                this.isMobile = window.innerWidth <= 768;
                this.optimizeTables();
            }, 250);
        });
    }

    optimizeScrolling() {
        // Prevent body scroll when modal is open on mobile
        document.addEventListener('shown.bs.modal', () => {
            if (this.isMobile) {
                document.body.style.overflow = 'hidden';
            }
        });

        document.addEventListener('hidden.bs.modal', () => {
            if (this.isMobile) {
                document.body.style.overflow = '';
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                e.preventDefault();
                const target = document.querySelector(anchor.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }

    handleKeyboard() {
        if (!this.isMobile) return;

        // Handle virtual keyboard on mobile
        let initialViewportHeight = window.innerHeight;
        
        window.addEventListener('resize', () => {
            const currentHeight = window.innerHeight;
            const heightDifference = initialViewportHeight - currentHeight;
            
            // If height decreased significantly, keyboard is likely open
            if (heightDifference > 150) {
                document.body.classList.add('keyboard-open');
                this.adjustForKeyboard();
            } else {
                document.body.classList.remove('keyboard-open');
            }
        });

        // Focus management for form inputs
        document.querySelectorAll('input, textarea, select').forEach(input => {
            input.addEventListener('focus', () => {
                if (this.isMobile) {
                    setTimeout(() => {
                        input.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }, 300);
                }
            });
        });
    }

    adjustForKeyboard() {
        // Adjust modal positioning when keyboard is open
        const activeModal = document.querySelector('.modal.show');
        if (activeModal) {
            activeModal.style.paddingTop = '1rem';
        }

        // Adjust fixed elements
        const fixedElements = document.querySelectorAll('.top-navbar, .sidebar');
        fixedElements.forEach(element => {
            element.style.position = 'absolute';
        });
    }

    optimizeTables() {
        document.querySelectorAll('.table-responsive').forEach(container => {
            const table = container.querySelector('table');
            if (!table) return;

            if (this.isMobile) {
                // Add horizontal scroll indicator
                this.addScrollIndicator(container);
                
                // Optimize table for mobile
                this.makeTableMobileFriendly(table);
            }
        });
    }

    addScrollIndicator(container) {
        // Remove existing indicator
        const existingIndicator = container.querySelector('.scroll-indicator');
        if (existingIndicator) {
            existingIndicator.remove();
        }

        const table = container.querySelector('table');
        if (table.scrollWidth > container.clientWidth) {
            const indicator = document.createElement('div');
            indicator.className = 'scroll-indicator';
            indicator.innerHTML = '<i class="fas fa-arrows-alt-h"></i> Scroll horizontally to see more';
            indicator.style.cssText = `
                position: absolute;
                top: 10px;
                right: 10px;
                background: rgba(0, 74, 173, 0.9);
                color: white;
                padding: 0.25rem 0.5rem;
                border-radius: 4px;
                font-size: 0.75rem;
                z-index: 10;
                animation: fadeInOut 3s ease-in-out;
            `;
            
            container.style.position = 'relative';
            container.appendChild(indicator);
            
            // Remove indicator after animation
            setTimeout(() => {
                if (indicator.parentNode) {
                    indicator.remove();
                }
            }, 3000);
        }
    }

    makeTableMobileFriendly(table) {
        // Add mobile-friendly classes
        table.classList.add('mobile-optimized');
        
        // Make action buttons more touch-friendly
        table.querySelectorAll('.btn-group-sm .btn').forEach(btn => {
            btn.style.minWidth = '36px';
            btn.style.minHeight = '36px';
        });
        
        // Optimize dropdown menus in tables
        table.querySelectorAll('.dropdown-menu').forEach(menu => {
            menu.classList.add('dropdown-menu-end');
        });
    }

    adjustModalSizes() {
        document.querySelectorAll('.modal').forEach(modal => {
            const dialog = modal.querySelector('.modal-dialog');
            if (this.isMobile) {
                dialog.style.margin = '1rem';
                dialog.style.maxWidth = 'calc(100% - 2rem)';
            } else {
                dialog.style.margin = '';
                dialog.style.maxWidth = '';
            }
        });
    }

    closeMobileSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');
        
        if (sidebar) {
            sidebar.classList.remove('show');
        }
        if (overlay) {
            overlay.classList.remove('show');
        }
    }

    bindMobileEvents() {
        // Handle mobile menu toggle
        document.addEventListener('click', (e) => {
            if (e.target.matches('.mobile-menu-toggle')) {
                this.toggleMobileSidebar();
            }
        });

        // Handle mobile overlay click
        document.addEventListener('click', (e) => {
            if (e.target.matches('.mobile-overlay')) {
                this.closeMobileSidebar();
            }
        });

        // Handle swipe gestures for sidebar
        if (this.isTouch) {
            this.addSwipeGestures();
        }

        // Handle double-tap to zoom prevention
        this.preventDoubleTabZoom();
    }

    toggleMobileSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');
        
        if (sidebar && overlay) {
            sidebar.classList.toggle('show');
            overlay.classList.toggle('show');
        }
    }

    addSwipeGestures() {
        let startX = 0;
        let startY = 0;
        let isSwipe = false;

        document.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            isSwipe = false;
        });

        document.addEventListener('touchmove', (e) => {
            if (!startX || !startY) return;

            const currentX = e.touches[0].clientX;
            const currentY = e.touches[0].clientY;
            const diffX = startX - currentX;
            const diffY = startY - currentY;

            // Check if it's a horizontal swipe
            if (Math.abs(diffX) > Math.abs(diffY) && Math.abs(diffX) > 50) {
                isSwipe = true;
                
                // Swipe right to open sidebar (from left edge)
                if (diffX < 0 && startX < 50) {
                    this.toggleMobileSidebar();
                }
                
                // Swipe left to close sidebar
                if (diffX > 0 && document.querySelector('.sidebar.show')) {
                    this.closeMobileSidebar();
                }
            }
        });

        document.addEventListener('touchend', () => {
            startX = 0;
            startY = 0;
            isSwipe = false;
        });
    }

    preventDoubleTabZoom() {
        let lastTouchEnd = 0;
        
        document.addEventListener('touchend', (e) => {
            const now = new Date().getTime();
            if (now - lastTouchEnd <= 300) {
                e.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    }

    // Public methods
    static getInstance() {
        if (!window.mobileOptimizer) {
            window.mobileOptimizer = new MobileOptimizer();
        }
        return window.mobileOptimizer;
    }

    // Utility methods
    showMobileAlert(message, type = 'info') {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}-modern mobile-alert`;
        alert.innerHTML = `
            <i class="fas fa-${this.getAlertIcon(type)} me-2"></i>
            ${message}
            <button type="button" class="btn-close" onclick="this.parentElement.remove()"></button>
        `;
        
        alert.style.cssText = `
            position: fixed;
            top: 70px;
            left: 1rem;
            right: 1rem;
            z-index: 1060;
            animation: slideInDown 0.3s ease;
        `;
        
        document.body.appendChild(alert);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.style.animation = 'slideOutUp 0.3s ease';
                setTimeout(() => alert.remove(), 300);
            }
        }, 5000);
    }

    getAlertIcon(type) {
        const icons = {
            'success': 'check-circle',
            'danger': 'exclamation-triangle',
            'warning': 'exclamation-circle',
            'info': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeInOut {
        0%, 100% { opacity: 0; }
        50% { opacity: 1; }
    }
    
    @keyframes slideInDown {
        from { transform: translateY(-100%); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    @keyframes slideOutUp {
        from { transform: translateY(0); opacity: 1; }
        to { transform: translateY(-100%); opacity: 0; }
    }
    
    .touch-active {
        opacity: 0.7;
        transform: scale(0.98);
    }
    
    .keyboard-open .modal-dialog {
        margin-top: 1rem !important;
    }
    
    .mobile-optimized .btn-group-sm .btn {
        min-width: 36px !important;
        min-height: 36px !important;
    }
`;
document.head.appendChild(style);

// Initialize mobile optimizer when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    MobileOptimizer.getInstance();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MobileOptimizer;
}