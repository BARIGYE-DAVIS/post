/**
 * Responsive JavaScript for AI Social Content Generator Dashboard
 * Handles mobile navigation, sidebar toggling, and responsive behaviors
 */

class ResponsiveManager {
    constructor() {
        this.isMobile = window.innerWidth <= 767;
        this.isTablet = window.innerWidth > 767 && window.innerWidth <= 1024;
        this.isDesktop = window.innerWidth > 1024;
        
        this.sidebar = document.getElementById('sidebar');
        this.mobileToggle = document.getElementById('mobileToggle');
        this.mobileOverlay = document.getElementById('mobileOverlay');
        this.content = document.getElementById('content');
        
        this.sidebarOpen = false;
        this.currentSection = 'generator';
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.setupMenuNavigation();
        this.handleResize();
        this.setupToastSystem();
        this.setupKeyboardNavigation();
        this.setupToggleButtonAccessibility();
        
        console.log('✅ Responsive Manager initialized');
        console.log(`📱 Device type: ${this.getDeviceType()}`);
        console.log(`📐 Window size: ${window.innerWidth}x${window.innerHeight}`);
    }
    
    setupEventListeners() {
        // Mobile toggle button
        if (this.mobileToggle) {
            this.mobileToggle.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.toggleSidebar();
            });
        }
        
        // Mobile overlay click to close sidebar
        if (this.mobileOverlay) {
            this.mobileOverlay.addEventListener('click', () => {
                this.closeSidebar();
            });
        }
        
        // Window resize handler
        window.addEventListener('resize', this.debounce(() => {
            this.handleResize();
        }, 250));
        
        // Escape key to close sidebar on mobile
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isMobile && this.sidebarOpen) {
                this.closeSidebar();
            }
        });
        
        // Click outside sidebar to close on mobile
        document.addEventListener('click', (e) => {
            if (this.isMobile && this.sidebarOpen) {
                const isInsideSidebar = this.sidebar && this.sidebar.contains(e.target);
                const isToggleButton = this.mobileToggle && this.mobileToggle.contains(e.target);
                
                if (!isInsideSidebar && !isToggleButton) {
                    this.closeSidebar();
                }
            }
        });
        
        // Prevent sidebar close when clicking inside sidebar
        if (this.sidebar) {
            this.sidebar.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }
    }
    
    setupMenuNavigation() {
        const menuItems = document.querySelectorAll('.menu-item[data-section]');
        
        menuItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                const section = item.getAttribute('data-section');
                this.navigateToSection(section);
                
                // Close sidebar on mobile after navigation
                if (this.isMobile) {
                    this.closeSidebar();
                }
            });
        });
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', (e) => {
            const section = e.state?.section || 'generator';
            this.navigateToSection(section, false);
        });
        
        // Set initial state
        const hash = window.location.hash.substring(1) || 'generator';
        this.navigateToSection(hash, false);
    }
    
    navigateToSection(sectionName, updateHistory = true) {
        // Remove active class from all menu items and sections
        document.querySelectorAll('.menu-item').forEach(item => {
            item.classList.remove('active');
        });
        
        document.querySelectorAll('.content-section').forEach(section => {
            section.classList.remove('active');
        });
        
        // Add active class to current menu item and section
        const menuItem = document.querySelector(`.menu-item[data-section="${sectionName}"]`);
        const section = document.getElementById(sectionName);
        
        if (menuItem) {
            menuItem.classList.add('active');
        }
        
        if (section) {
            section.classList.add('active');
            section.style.animation = 'fadeIn 0.3s ease-in-out';
        }
        
        // Update URL and browser history
        if (updateHistory) {
            const newUrl = `${window.location.pathname}#${sectionName}`;
            history.pushState({ section: sectionName }, '', newUrl);
        }
        
        this.currentSection = sectionName;
        
        // Scroll to top of content
        if (this.content) {
            this.content.scrollTop = 0;
        }
        
        console.log(`📄 Navigated to section: ${sectionName}`);
    }
    
    toggleSidebar() {
        if (this.sidebarOpen) {
            this.closeSidebar();
        } else {
            this.openSidebar();
        }
    }
    
    openSidebar() {
        if (!this.isMobile) return;
        
        this.sidebarOpen = true;
        
        if (this.sidebar) {
            this.sidebar.classList.add('active');
        }
        
        if (this.mobileToggle) {
            this.mobileToggle.classList.add('active');
            // Update toggle button appearance and accessibility
            this.mobileToggle.setAttribute('aria-label', 'Close menu');
            this.mobileToggle.setAttribute('aria-expanded', 'true');
            // Add visual indication that it can close the menu
            const icon = this.mobileToggle.querySelector('i, svg, .icon');
            if (icon) {
                icon.style.transform = 'rotate(90deg)';
                icon.style.transition = 'transform 0.3s ease';
            }
        }
        
        if (this.mobileOverlay) {
            this.mobileOverlay.classList.add('active');
        }
        
        // Prevent body scroll when sidebar is open
        document.body.style.overflow = 'hidden';
        
        console.log('📱 Sidebar opened');
    }
    
    closeSidebar() {
        if (!this.isMobile) return;
        
        this.sidebarOpen = false;
        
        if (this.sidebar) {
            this.sidebar.classList.remove('active');
        }
        
        if (this.mobileToggle) {
            this.mobileToggle.classList.remove('active');
            // Reset toggle button appearance and accessibility
            this.mobileToggle.setAttribute('aria-label', 'Open menu');
            this.mobileToggle.setAttribute('aria-expanded', 'false');
            // Reset icon rotation
            const icon = this.mobileToggle.querySelector('i, svg, .icon');
            if (icon) {
                icon.style.transform = 'rotate(0deg)';
                icon.style.transition = 'transform 0.3s ease';
            }
        }
        
        if (this.mobileOverlay) {
            this.mobileOverlay.classList.remove('active');
        }
        
        // Restore body scroll
        document.body.style.overflow = '';
        
        console.log('📱 Sidebar closed');
    }
    
    handleResize() {
        const oldIsMobile = this.isMobile;
        const oldIsTablet = this.isTablet;
        const oldIsDesktop = this.isDesktop;
        
        this.isMobile = window.innerWidth <= 767;
        this.isTablet = window.innerWidth > 767 && window.innerWidth <= 1024;
        this.isDesktop = window.innerWidth > 1024;
        
        // Log device type changes
        if (oldIsMobile !== this.isMobile || oldIsTablet !== this.isTablet || oldIsDesktop !== this.isDesktop) {
            console.log(`📐 Device type changed to: ${this.getDeviceType()}`);
            console.log(`📏 New window size: ${window.innerWidth}x${window.innerHeight}`);
        }
        
        // Handle transition from mobile to desktop
        if (oldIsMobile && !this.isMobile) {
            this.closeSidebar();
            document.body.style.overflow = '';
            
            if (this.sidebar) {
                this.sidebar.classList.remove('active');
            }
            
            if (this.mobileToggle) {
                this.mobileToggle.classList.remove('active');
            }
            
            if (this.mobileOverlay) {
                this.mobileOverlay.classList.remove('active');
            }
        }
        
        // Update CSS custom properties for dynamic calculations
        document.documentElement.style.setProperty('--window-width', `${window.innerWidth}px`);
        document.documentElement.style.setProperty('--window-height', `${window.innerHeight}px`);
        
        // Dispatch custom resize event for other components
        const customEvent = new CustomEvent('responsiveResize', {
            detail: {
                isMobile: this.isMobile,
                isTablet: this.isTablet,
                isDesktop: this.isDesktop,
                width: window.innerWidth,
                height: window.innerHeight
            }
        });
        
        document.dispatchEvent(customEvent);
    }
    
    getDeviceType() {
        if (this.isMobile) return 'Mobile';
        if (this.isTablet) return 'Tablet';
        if (this.isDesktop) return 'Desktop';
        return 'Unknown';
    }
    
    setupToastSystem() {
        // Create toast container if it doesn't exist
        if (!document.getElementById('toast-container')) {
            const toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.style.cssText = `
                position: fixed;
                top: 80px;
                right: 1rem;
                z-index: 9999;
                pointer-events: none;
            `;
            document.body.appendChild(toastContainer);
        }
        
        // Make showToast globally available
        window.showToast = this.showToast.bind(this);
    }
    
    showToast(message, type = 'info', duration = 3000) {
        const toastContainer = document.getElementById('toast-container');
        if (!toastContainer) return;
        
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.style.cssText = `
            background: ${this.getToastColor(type)};
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s ease-in-out;
            pointer-events: auto;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            max-width: 300px;
            word-wrap: break-word;
        `;
        
        // Add close button
        const closeBtn = document.createElement('span');
        closeBtn.innerHTML = '&times;';
        closeBtn.style.cssText = `
            float: right;
            margin-left: 10px;
            font-size: 1.2rem;
            cursor: pointer;
            opacity: 0.8;
        `;
        
        closeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.removeToast(toast);
        });
        
        toast.appendChild(document.createTextNode(message));
        toast.appendChild(closeBtn);
        toastContainer.appendChild(toast);
        
        // Animate in
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        });
        
        // Auto remove after duration
        setTimeout(() => {
            this.removeToast(toast);
        }, duration);
        
        // Click to dismiss
        toast.addEventListener('click', () => {
            this.removeToast(toast);
        });
        
        console.log(`🔔 Toast shown: ${message} (${type})`);
    }
    
    removeToast(toast) {
        if (!toast || !toast.parentNode) return;
        
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        
        setTimeout(() => {
            if (toast && toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }
    
    getToastColor(type) {
        const colors = {
            success: '#10b981',
            error: '#ef4444',
            warning: '#f59e0b',
            info: '#3b82f6'
        };
        return colors[type] || colors.info;
    }
    
    setupKeyboardNavigation() {
        document.addEventListener('keydown', (e) => {
            // Only handle keyboard navigation when not in input fields
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.contentEditable === 'true') {
                return;
            }
            
            // Alt + number keys for quick section navigation
            if (e.altKey && e.key >= '1' && e.key <= '9') {
                e.preventDefault();
                const sectionIndex = parseInt(e.key) - 1;
                const menuItems = document.querySelectorAll('.menu-item[data-section]');
                
                if (menuItems[sectionIndex]) {
                    const section = menuItems[sectionIndex].getAttribute('data-section');
                    this.navigateToSection(section);
                }
            }
            
            // Ctrl/Cmd + K for quick search (if search exists)
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                const searchInput = document.querySelector('input[type="search"], input[placeholder*="search"]');
                if (searchInput) {
                    searchInput.focus();
                }
            }
            
            // Arrow keys for section navigation
            if ((e.key === 'ArrowLeft' || e.key === 'ArrowRight') && e.altKey) {
                e.preventDefault();
                this.navigateWithArrows(e.key === 'ArrowRight');
            }
        });
    }
    
    navigateWithArrows(forward = true) {
        const menuItems = Array.from(document.querySelectorAll('.menu-item[data-section]'));
        const currentIndex = menuItems.findIndex(item => item.classList.contains('active'));
        
        let nextIndex;
        if (forward) {
            nextIndex = currentIndex + 1 >= menuItems.length ? 0 : currentIndex + 1;
        } else {
            nextIndex = currentIndex - 1 < 0 ? menuItems.length - 1 : currentIndex - 1;
        }
        
        const nextSection = menuItems[nextIndex]?.getAttribute('data-section');
        if (nextSection) {
            this.navigateToSection(nextSection);
        }
    }
    
    // Utility function for debouncing
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Public methods for external use
    getCurrentSection() {
        return this.currentSection;
    }
    
    isSidebarOpen() {
        return this.sidebarOpen;
    }
    
    getDeviceInfo() {
        return {
            isMobile: this.isMobile,
            isTablet: this.isTablet,
            isDesktop: this.isDesktop,
            width: window.innerWidth,
            height: window.innerHeight,
            type: this.getDeviceType()
        };
    }
    
    // Force update device detection (useful for testing)
    forceUpdate() {
        this.handleResize();
    }
    
    // Add smooth scrolling to elements
    smoothScrollTo(element, duration = 300) {
        if (!element) return;
        
        const start = element.scrollTop;
        const startTime = performance.now();
        
        const animateScroll = (currentTime) => {
            const timeElapsed = currentTime - startTime;
            const progress = Math.min(timeElapsed / duration, 1);
            
            // Easing function
            const easeInOutCubic = progress => 
                progress < 0.5 
                    ? 4 * progress * progress * progress 
                    : (progress - 1) * (2 * progress - 2) * (2 * progress - 2) + 1;
            
            element.scrollTop = start * (1 - easeInOutCubic(progress));
            
            if (progress < 1) {
                requestAnimationFrame(animateScroll);
            }
        };
        
        requestAnimationFrame(animateScroll);
    }
    
    // Initialize focus management for accessibility
    initializeFocusManagement() {
        // Trap focus in sidebar when open on mobile
        if (this.sidebar) {
            this.sidebar.addEventListener('keydown', (e) => {
                if (e.key === 'Tab' && this.isMobile && this.sidebarOpen) {
                    const focusableElements = this.sidebar.querySelectorAll(
                        'a, button, input, textarea, select, [tabindex]:not([tabindex="-1"])'
                    );
                    
                    const firstElement = focusableElements[0];
                    const lastElement = focusableElements[focusableElements.length - 1];
                    
                    if (e.shiftKey && document.activeElement === firstElement) {
                        e.preventDefault();
                        lastElement.focus();
                    } else if (!e.shiftKey && document.activeElement === lastElement) {
                        e.preventDefault();
                        firstElement.focus();
                    }
                }
            });
        }
    }
    
    // Setup toggle button accessibility and visual feedback
    setupToggleButtonAccessibility() {
        if (this.mobileToggle) {
            // Set initial accessibility attributes
            this.mobileToggle.setAttribute('aria-label', 'Open menu');
            this.mobileToggle.setAttribute('aria-expanded', 'false');
            this.mobileToggle.setAttribute('role', 'button');
            
            // Add visual feedback on hover/focus
            this.mobileToggle.addEventListener('mouseenter', () => {
                if (this.isMobile) {
                    this.mobileToggle.style.transform = 'scale(1.1)';
                    this.mobileToggle.style.transition = 'transform 0.2s ease';
                }
            });
            
            this.mobileToggle.addEventListener('mouseleave', () => {
                if (this.isMobile) {
                    this.mobileToggle.style.transform = 'scale(1)';
                }
            });
            
            // Add focus styles for keyboard navigation
            this.mobileToggle.addEventListener('focus', () => {
                if (this.isMobile) {
                    this.mobileToggle.style.outline = '2px solid #3b82f6';
                    this.mobileToggle.style.outlineOffset = '2px';
                }
            });
            
            this.mobileToggle.addEventListener('blur', () => {
                if (this.isMobile) {
                    this.mobileToggle.style.outline = 'none';
                }
            });
            
            // Add ripple effect on click
            this.mobileToggle.addEventListener('click', (e) => {
                if (this.isMobile) {
                    this.createRippleEffect(e);
                }
            });
        }
    }
    
    // Create ripple effect for toggle button
    createRippleEffect(event) {
        const button = event.currentTarget;
        const rect = button.getBoundingClientRect();
        const ripple = document.createElement('span');
        
        const size = Math.max(rect.width, rect.height);
        const x = event.clientX - rect.left - size / 2;
        const y = event.clientY - rect.top - size / 2;
        
        ripple.style.cssText = `
            position: absolute;
            width: ${size}px;
            height: ${size}px;
            left: ${x}px;
            top: ${y}px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            transform: scale(0);
            animation: ripple 0.6s linear;
            pointer-events: none;
        `;
        
        // Add ripple animation styles if not already present
        if (!document.getElementById('ripple-styles')) {
            const style = document.createElement('style');
            style.id = 'ripple-styles';
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
        
        // Ensure button has relative positioning for ripple
        const originalPosition = button.style.position;
        if (!originalPosition || originalPosition === 'static') {
            button.style.position = 'relative';
        }
        
        button.appendChild(ripple);
        
        // Remove ripple after animation
        setTimeout(() => {
            if (ripple && ripple.parentNode) {
                ripple.parentNode.removeChild(ripple);
            }
        }, 600);
    }
    
    // Destroy method for cleanup
    destroy() {
        // Remove event listeners
        window.removeEventListener('resize', this.handleResize);
        document.removeEventListener('keydown', this.setupKeyboardNavigation);
        
        // Remove toast container
        const toastContainer = document.getElementById('toast-container');
        if (toastContainer) {
            toastContainer.remove();
        }
        
        // Reset body styles
        document.body.style.overflow = '';
        
        console.log('🗑️ Responsive Manager destroyed');
    }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.responsiveManager = new ResponsiveManager();
    });
} else {
    window.responsiveManager = new ResponsiveManager();
}

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ResponsiveManager;
}