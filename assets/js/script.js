/**
 * Modern JavaScript for Nanas Segar Website
 * Enhanced dropdown functionality and smooth interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    // =============================================
    // Account Dropdown Functionality
    // =============================================
    const dropdownToggle = document.getElementById('accountDropdown');
    const dropdownMenu = document.getElementById('accountDropdownMenu');
    const dropdownAccount = document.querySelector('.dropdown-account');
    
    if (dropdownToggle && dropdownMenu && dropdownAccount) {
        // Toggle dropdown on click
        dropdownToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Close other dropdowns if any
            document.querySelectorAll('.dropdown-account.active').forEach(dropdown => {
                if (dropdown !== dropdownAccount) {
                    dropdown.classList.remove('active');
                }
            });
            
            // Toggle current dropdown
            dropdownAccount.classList.toggle('active');
            
            // Add focus management
            if (dropdownAccount.classList.contains('active')) {
                dropdownToggle.setAttribute('aria-expanded', 'true');
                // Focus first dropdown item
                setTimeout(() => {
                    const firstItem = dropdownMenu.querySelector('.dropdown-item');
                    if (firstItem) firstItem.focus();
                }, 100);
            } else {
                dropdownToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!dropdownAccount.contains(e.target)) {
                dropdownAccount.classList.remove('active');
                dropdownToggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (dropdownAccount.classList.contains('active')) {
                const items = dropdownMenu.querySelectorAll('.dropdown-item');
                const currentFocus = document.activeElement;
                const currentIndex = Array.from(items).indexOf(currentFocus);
                
                switch (e.key) {
                    case 'Escape':
                        dropdownAccount.classList.remove('active');
                        dropdownToggle.setAttribute('aria-expanded', 'false');
                        dropdownToggle.focus();
                        break;
                        
                    case 'ArrowDown':
                        e.preventDefault();
                        if (currentIndex < items.length - 1) {
                            items[currentIndex + 1].focus();
                        } else {
                            items[0].focus();
                        }
                        break;
                        
                    case 'ArrowUp':
                        e.preventDefault();
                        if (currentIndex > 0) {
                            items[currentIndex - 1].focus();
                        } else {
                            items[items.length - 1].focus();
                        }
                        break;
                        
                    case 'Tab':
                        // Close dropdown on tab
                        dropdownAccount.classList.remove('active');
                        dropdownToggle.setAttribute('aria-expanded', 'false');
                        break;
                }
            }
        });
        
        // Enhanced hover effects
        dropdownToggle.addEventListener('mouseenter', function() {
            if (!dropdownAccount.classList.contains('active')) {
                this.style.transform = 'translateY(-2px) scale(1.02)';
                this.style.boxShadow = '0 8px 25px rgba(46, 139, 87, 0.4)';
            }
        });
        
        dropdownToggle.addEventListener('mouseleave', function() {
            if (!dropdownAccount.classList.contains('active')) {
                this.style.transform = 'translateY(0) scale(1)';
                this.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.15)';
            }
        });
        
        // Smooth dropdown item animations
        const dropdownItems = dropdownMenu.querySelectorAll('.dropdown-item');
        dropdownItems.forEach((item, index) => {
            item.addEventListener('mouseenter', function() {
                this.style.transform = 'translateX(6px) scale(1.02)';
                this.style.boxShadow = '0 4px 12px rgba(46, 139, 87, 0.2)';
            });
            
            item.addEventListener('mouseleave', function() {
                this.style.transform = 'translateX(0) scale(1)';
                this.style.boxShadow = 'none';
            });
        });
    }
    
    // =============================================
    // Mobile Menu Enhancement
    // =============================================
    const mobileToggle = document.querySelector('.mobile-menu-toggle');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileToggle && navMenu) {
        mobileToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.style.overflow = 'hidden';
                navMenu.style.transform = 'translateX(0)';
            } else {
                document.body.style.overflow = '';
                navMenu.style.transform = 'translateX(100%)';
            }
        });
        
        // Close mobile menu when clicking nav links
        const navLinks = navMenu.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                mobileToggle.checked = false;
                document.body.style.overflow = '';
                navMenu.style.transform = 'translateX(100%)';
            });
        });
    }
    
    // =============================================
    // Smooth Scrolling for Anchor Links
    // =============================================
    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href === '#') return;
            
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // =============================================
    // Header Scroll Effect
    // =============================================
    const header = document.querySelector('.header');
    if (header) {
        let lastScrollY = window.scrollY;
        
        window.addEventListener('scroll', function() {
            const currentScrollY = window.scrollY;
            
            if (currentScrollY > 100) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
            
            // Hide/show header on scroll
            if (currentScrollY > lastScrollY && currentScrollY > 200) {
                header.style.transform = 'translateY(-100%)';
            } else {
                header.style.transform = 'translateY(0)';
            }
            
            lastScrollY = currentScrollY;
        });
    }
    
    // =============================================
    // Form Enhancements
    // =============================================
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            // Add focus effects
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
            
            // Check if input has value on load
            if (input.value) {
                input.parentElement.classList.add('focused');
            }
        });
    });
    
    // =============================================
    // Button Ripple Effect
    // =============================================
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function(e) {
            const ripple = document.createElement('span');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.classList.add('ripple');
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // =============================================
    // Loading States
    // =============================================
    const submitButtons = document.querySelectorAll('button[type="submit"], input[type="submit"]');
    submitButtons.forEach(button => {
        button.addEventListener('click', function() {
            const form = this.closest('form');
            if (form && form.checkValidity()) {
                this.classList.add('loading');
                this.disabled = true;
                
                // Re-enable after 3 seconds (fallback)
                setTimeout(() => {
                    this.classList.remove('loading');
                    this.disabled = false;
                }, 3000);
            }
        });
    });
    
    console.log('🍍 Nanas Segar JavaScript loaded successfully!');
});

// =============================================
// CSS for additional effects
// =============================================
const additionalStyles = `
    .ripple {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.6);
        transform: scale(0);
        animation: ripple-animation 0.6s linear;
        pointer-events: none;
    }
    
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    .loading {
        position: relative;
        pointer-events: none;
    }
    
    .loading::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 20px;
        height: 20px;
        margin: -10px 0 0 -10px;
        border: 2px solid transparent;
        border-top: 2px solid currentColor;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    
    .form-group.focused label {
        color: var(--primary-color);
        transform: translateY(-20px) scale(0.85);
    }
    
    @media (max-width: 768px) {
        .nav-menu {
            transition: transform 0.3s ease;
        }
    }
`;

// Inject additional styles
const styleSheet = document.createElement('style');
styleSheet.textContent = additionalStyles;
document.head.appendChild(styleSheet);

// =============================================
// Mobile Menu Toggle
// =============================================
const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
const navMenu = document.querySelector('.nav-menu');

if (mobileMenuToggle && navMenu) {
    // Close menu when clicking on nav links
    document.querySelectorAll('.nav-menu .nav-link').forEach(link => {
        link.addEventListener('click', () => {
            mobileMenuToggle.checked = false;
        });
    });

    // Close menu when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.nav-container')) {
            mobileMenuToggle.checked = false;
        }
    });
}