/**
 * Fit & Finish E-commerce JavaScript
 * Contains all interactive functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    // ============================================
    // 1. CART FUNCTIONALITY
    // ============================================
    
    // Update cart quantity with debounce
    let updateCartTimeout;
    function updateCartQuantity(input, cartId) {
        clearTimeout(updateCartTimeout);
        
        updateCartTimeout = setTimeout(function() {
            const quantity = parseInt(input.value);
            if (quantity < 1) {
                if (confirm('Remove this item from cart?')) {
                    // Remove item via form submission
                    const form = input.closest('form');
                    const removeBtn = form.querySelector('button[name="remove_item"]');
                    if (removeBtn) {
                        removeBtn.click();
                    }
                } else {
                    input.value = 1;
                }
                return;
            }
            
            // You could add AJAX here for live updates
            // For now, the form will submit on button click
            console.log('Cart item', cartId, 'updated to quantity:', quantity);
        }, 500);
    }
    
    // Attach cart quantity listeners
    document.querySelectorAll('input[name^="quantity"]').forEach(function(input) {
        input.addEventListener('change', function() {
            const cartId = this.name.match(/\[(\d+)\]/)?.[1];
            if (cartId) {
                updateCartQuantity(this, cartId);
            }
        });
    });
    
    // ============================================
    // 2. IMAGE GALLERY FOR PRODUCT PAGES
    // ============================================
    
    function initImageGallery() {
        const thumbnails = document.querySelectorAll('.thumbnails img');
        const mainImage = document.querySelector('.main-image img');
        
        if (thumbnails.length > 0 && mainImage) {
            thumbnails.forEach(function(thumb) {
                thumb.addEventListener('click', function() {
                    // Update main image
                    mainImage.src = this.src;
                    
                    // Update active thumbnail
                    thumbnails.forEach(function(t) {
                        t.style.borderColor = '#ddd';
                    });
                    this.style.borderColor = '#3498db';
                });
                
                // Add hover effect
                thumb.addEventListener('mouseenter', function() {
                    mainImage.style.opacity = '0.7';
                    setTimeout(() => {
                        mainImage.src = this.src;
                        mainImage.style.opacity = '1';
                    }, 150);
                });
            });
            
            // Set first thumbnail as active
            thumbnails[0].style.borderColor = '#3498db';
        }
    }
    initImageGallery();
    
    // ============================================
    // 3. FORM VALIDATION
    // ============================================
    
    function initFormValidation() {
        // Registration form validation
        const registerForm = document.querySelector('form[action*="register"]');
        if (registerForm) {
            const password = registerForm.querySelector('input[name="password"]');
            const confirmPassword = registerForm.querySelector('input[name="confirm_password"]');
            
            if (password && confirmPassword) {
                function validatePasswords() {
                    if (password.value !== confirmPassword.value) {
                        confirmPassword.setCustomValidity('Passwords do not match');
                        confirmPassword.style.borderColor = '#e74c3c';
                    } else {
                        confirmPassword.setCustomValidity('');
                        confirmPassword.style.borderColor = '#ddd';
                    }
                }
                
                password.addEventListener('input', validatePasswords);
                confirmPassword.addEventListener('input', validatePasswords);
            }
        }
        
        // Checkout form validation
        const checkoutForm = document.querySelector('form[action*="checkout"]');
        if (checkoutForm) {
            const phoneInput = checkoutForm.querySelector('input[name="phone"]');
            if (phoneInput) {
                phoneInput.addEventListener('input', function() {
                    // Remove non-numeric characters
                    this.value = this.value.replace(/\D/g, '');
                    
                    // Format phone number (basic)
                    if (this.value.length > 3 && this.value.length <= 6) {
                        this.value = this.value.replace(/(\d{3})(\d+)/, '$1-$2');
                    } else if (this.value.length > 6) {
                        this.value = this.value.replace(/(\d{3})(\d{3})(\d+)/, '$1-$2-$3');
                    }
                });
            }
        }
        
        // Product form validation (price)
        const productForms = document.querySelectorAll('form[action*="add-product"], form[action*="edit-product"]');
        productForms.forEach(function(form) {
            const priceInput = form.querySelector('input[name="price"]');
            if (priceInput) {
                priceInput.addEventListener('input', function() {
                    if (parseFloat(this.value) < 0) {
                        this.value = 0;
                    }
                    if (parseFloat(this.value) > 99999.99) {
                        this.value = 99999.99;
                    }
                });
            }
            
            const stockInput = form.querySelector('input[name="stock_quantity"]');
            if (stockInput) {
                stockInput.addEventListener('input', function() {
                    if (parseInt(this.value) < 0) {
                        this.value = 0;
                    }
                });
            }
        });
    }
    initFormValidation();
    
    // ============================================
    // 4. DROPDOWN MENUS
    // ============================================
    
    function initDropdowns() {
        // User dropdown
        const dropdowns = document.querySelectorAll('.dropdown');
        dropdowns.forEach(function(dropdown) {
            const toggle = dropdown.querySelector('a');
            const content = dropdown.querySelector('.dropdown-content');
            
            if (toggle && content) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    content.style.display = content.style.display === 'block' ? 'none' : 'block';
                });
                
                // Close when clicking outside
                document.addEventListener('click', function(e) {
                    if (!dropdown.contains(e.target)) {
                        content.style.display = 'none';
                    }
                });
            }
        });
        
        // Mobile menu toggle (if you add mobile menu later)
        const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', function() {
                const navMenu = document.querySelector('.nav-menu');
                navMenu.classList.toggle('show');
            });
        }
    }
    initDropdowns();
    
    // ============================================
    // 5. SEARCH AUTOCOMPLETE
    // ============================================
    
    function initSearchAutocomplete() {
        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput && window.innerWidth > 768) {
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                
                if (this.value.length < 2) return;
                
                searchTimeout = setTimeout(function() {
                    // You could add AJAX search suggestions here
                    // For now, we'll just log it
                    console.log('Searching for:', searchInput.value);
                }, 300);
            });
            
            // Clear search on escape
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    this.value = '';
                }
            });
        }
    }
    initSearchAutocomplete();
    
    // ============================================
    // 6. PRICE RANGE SLIDER (if you add one)
    // ============================================
    
    function initPriceRange() {
        const minPriceInput = document.querySelector('input[name="min_price"]');
        const maxPriceInput = document.querySelector('input[name="max_price"]');
        
        if (minPriceInput && maxPriceInput) {
            // Validate range
            function validateRange() {
                const min = parseFloat(minPriceInput.value) || 0;
                const max = parseFloat(maxPriceInput.value) || 0;
                
                if (max > 0 && min > max) {
                    minPriceInput.setCustomValidity('Min price cannot be greater than max price');
                    minPriceInput.style.borderColor = '#e74c3c';
                } else {
                    minPriceInput.setCustomValidity('');
                    minPriceInput.style.borderColor = '#ddd';
                }
            }
            
            minPriceInput.addEventListener('input', validateRange);
            maxPriceInput.addEventListener('input', validateRange);
        }
    }
    initPriceRange();
    
    // ============================================
    // 7. ORDER STATUS UPDATES
    // ============================================
    
    function initOrderStatus() {
        // Auto-submit status dropdowns
        document.querySelectorAll('select[name="status"]').forEach(function(select) {
            select.addEventListener('change', function() {
                // Check if this is a vendor order status update
                if (this.closest('form') && this.closest('form').action.includes('orders.php')) {
                    if (confirm('Update order status?')) {
                        this.form.submit();
                    } else {
                        this.value = this.dataset.previousValue || this.value;
                    }
                }
                this.dataset.previousValue = this.value;
            });
        });
    }
    initOrderStatus();
    
    // ============================================
    // 8. IMAGE UPLOAD PREVIEW
    // ============================================
    
    function initImageUploadPreview() {
        const imageInputs = document.querySelectorAll('input[name="images[]"]');
        
        imageInputs.forEach(function(input) {
            input.addEventListener('change', function(e) {
                const previewContainer = document.getElementById('preview-container') || 
                                       this.closest('.form-group').nextElementSibling;
                
                if (!previewContainer) return;
                
                previewContainer.innerHTML = '';
                
                if (this.files.length > 0) {
                    const previewTitle = document.createElement('h4');
                    previewTitle.textContent = 'Selected Images:';
                    previewTitle.style.marginBottom = '1rem';
                    previewContainer.prepend(previewTitle);
                    
                    for (let i = 0; i < this.files.length; i++) {
                        const file = this.files[i];
                        const reader = new FileReader();
                        
                        reader.onload = function(e) {
                            const imgContainer = document.createElement('div');
                            imgContainer.style.position = 'relative';
                            imgContainer.style.marginRight = '10px';
                            imgContainer.style.marginBottom = '10px';
                            
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.width = '100px';
                            img.style.height = '100px';
                            img.style.objectFit = 'cover';
                            img.style.borderRadius = '4px';
                            img.style.border = '2px solid #3498db';
                            
                            const badge = document.createElement('div');
                            badge.textContent = `#${i + 1}`;
                            badge.style.position = 'absolute';
                            badge.style.top = '5px';
                            badge.style.right = '5px';
                            badge.style.background = 'rgba(52, 152, 219, 0.9)';
                            badge.style.color = 'white';
                            badge.style.padding = '2px 6px';
                            badge.style.borderRadius = '3px';
                            badge.style.fontSize = '0.8rem';
                            
                            if (i === 0) {
                                const primaryBadge = document.createElement('div');
                                primaryBadge.textContent = 'Primary';
                                primaryBadge.style.position = 'absolute';
                                primaryBadge.style.top = '5px';
                                primaryBadge.style.left = '5px';
                                primaryBadge.style.background = 'rgba(46, 204, 113, 0.9)';
                                primaryBadge.style.color = 'white';
                                primaryBadge.style.padding = '2px 6px';
                                primaryBadge.style.borderRadius = '3px';
                                primaryBadge.style.fontSize = '0.8rem';
                                imgContainer.appendChild(primaryBadge);
                            }
                            
                            imgContainer.appendChild(img);
                            imgContainer.appendChild(badge);
                            previewContainer.appendChild(imgContainer);
                        }
                        
                        reader.readAsDataURL(file);
                    }
                }
            });
        });
    }
    initImageUploadPreview();
    
    // ============================================
    // 9. CONFIRMATION DIALOGS
    // ============================================
    
    function initConfirmationDialogs() {
        // Confirm delete actions
        document.querySelectorAll('a[href*="delete"], a[href*="remove"], button[onclick*="confirm"]').forEach(function(element) {
            if (!element.onclick) {
                element.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    const onclick = this.getAttribute('onclick');
                    
                    if (!onclick && href && (href.includes('delete') || href.includes('remove'))) {
                        e.preventDefault();
                        const message = this.getAttribute('data-confirm') || 
                                       'Are you sure you want to delete this?';
                        
                        if (confirm(message)) {
                            window.location.href = href;
                        }
                    }
                });
            }
        });
        
        // Clear cart confirmation
        const clearCartBtn = document.querySelector('button[name="clear_cart"]');
        if (clearCartBtn && !clearCartBtn.onclick) {
            clearCartBtn.addEventListener('click', function(e) {
                if (!confirm('Clear your entire shopping cart?')) {
                    e.preventDefault();
                }
            });
        }
    }
    initConfirmationDialogs();
    
    // ============================================
    // 10. RESPONSIVE BEHAVIOR
    // ============================================
    
    function initResponsiveBehavior() {
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                // Reinitialize components if needed
                initDropdowns();
                initSearchAutocomplete();
            }, 250);
        });
        
        // Mobile menu toggle (if you add the HTML)
        const menuToggle = document.querySelector('.menu-toggle');
        const navMenu = document.querySelector('.nav-menu');
        
        if (menuToggle && navMenu) {
            menuToggle.addEventListener('click', function() {
                navMenu.classList.toggle('active');
                this.classList.toggle('active');
            });
        }
    }
    initResponsiveBehavior();
    
    // ============================================
    // 11. LOADING STATES
    // ============================================
    
    function initLoadingStates() {
        // Add loading state to form submissions
        const forms = document.querySelectorAll('form:not(.no-loading)');
        forms.forEach(function(form) {
            form.addEventListener('submit', function() {
                const submitBtn = this.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    
                    // Re-enable after 10 seconds (in case of error)
                    setTimeout(function() {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = submitBtn.dataset.originalText || 'Submit';
                    }, 10000);
                }
            });
            
            // Store original button text
            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn && submitBtn.innerHTML) {
                submitBtn.dataset.originalText = submitBtn.innerHTML;
            }
        });
    }
    initLoadingStates();
    
    // ============================================
    // 12. NOTIFICATIONS/ALERTS
    // ============================================
    
    function initNotifications() {
        // Auto-hide success messages after 5 seconds
        const successAlerts = document.querySelectorAll('.alert-success');
        successAlerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            }, 5000);
        });
        
        // Add close button to alerts
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            if (!alert.querySelector('.close-alert')) {
                const closeBtn = document.createElement('button');
                closeBtn.innerHTML = '&times;';
                closeBtn.className = 'close-alert';
                closeBtn.style.background = 'none';
                closeBtn.style.border = 'none';
                closeBtn.style.fontSize = '1.5rem';
                closeBtn.style.cursor = 'pointer';
                closeBtn.style.float = 'right';
                closeBtn.style.lineHeight = '1';
                closeBtn.style.color = 'inherit';
                
                closeBtn.addEventListener('click', function() {
                    alert.style.transition = 'opacity 0.3s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 300);
                });
                
                alert.insertBefore(closeBtn, alert.firstChild);
            }
        });
    }
    initNotifications();
    
    // ============================================
    // 13. MODAL WINDOWS
    // ============================================
    
    window.showTrackingForm = function(orderId, currentTracking) {
        document.getElementById('modalOrderId').value = orderId;
        document.getElementById('modalTrackingNumber').value = currentTracking || '';
        document.getElementById('trackingModal').style.display = 'flex';
    };
    
    window.hideTrackingForm = function() {
        document.getElementById('trackingModal').style.display = 'none';
    };
    
    // Close modal when clicking outside
    const trackingModal = document.getElementById('trackingModal');
    if (trackingModal) {
        trackingModal.addEventListener('click', function(e) {
            if (e.target === this) {
                hideTrackingForm();
            }
        });
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && trackingModal.style.display === 'flex') {
                hideTrackingForm();
            }
        });
    }
    
    // ============================================
    // 14. SORTING TABLES
    // ============================================
    
    function initTableSorting() {
        // Make table headers sortable (admin pages)
        const tableHeaders = document.querySelectorAll('th[data-sort]');
        tableHeaders.forEach(function(header) {
            header.style.cursor = 'pointer';
            header.addEventListener('click', function() {
                const table = this.closest('table');
                const columnIndex = Array.from(this.parentElement.children).indexOf(this);
                const sortKey = this.dataset.sort;
                const currentOrder = this.dataset.order || 'asc';
                const newOrder = currentOrder === 'asc' ? 'desc' : 'asc';
                
                // Update sort indicator
                table.querySelectorAll('th').forEach(function(th) {
                    th.innerHTML = th.innerHTML.replace(' ↑', '').replace(' ↓', '');
                });
                this.innerHTML += newOrder === 'asc' ? ' ↑' : ' ↓';
                this.dataset.order = newOrder;
                
                // Sort table rows (simple client-side sort)
                const tbody = table.querySelector('tbody');
                const rows = Array.from(tbody.querySelectorAll('tr'));
                
                rows.sort(function(a, b) {
                    const aVal = a.children[columnIndex].textContent.trim();
                    const bVal = b.children[columnIndex].textContent.trim();
                    
                    // Try to parse as number
                    const aNum = parseFloat(aVal.replace(/[^0-9.-]+/g, ''));
                    const bNum = parseFloat(bVal.replace(/[^0-9.-]+/g, ''));
                    
                    if (!isNaN(aNum) && !isNaN(bNum)) {
                        return newOrder === 'asc' ? aNum - bNum : bNum - aNum;
                    } else {
                        // String comparison
                        return newOrder === 'asc' 
                            ? aVal.localeCompare(bVal)
                            : bVal.localeCompare(aVal);
                    }
                });
                
                // Reappend sorted rows
                rows.forEach(function(row) {
                    tbody.appendChild(row);
                });
            });
        });
    }
    initTableSorting();
    
    // ============================================
    // 15. PRODUCT QUANTITY INCREMENT/DECREMENT
    // ============================================
    
    function initQuantityControls() {
        // Add +/- buttons to quantity inputs
        const quantityInputs = document.querySelectorAll('input[type="number"][name="quantity"]');
        
        quantityInputs.forEach(function(input) {
            // Only add controls if not in a table cell (cart page has its own)
            if (!input.closest('td')) {
                const wrapper = document.createElement('div');
                wrapper.style.display = 'flex';
                wrapper.style.alignItems = 'center';
                wrapper.style.gap = '0.5rem';
                
                const decrementBtn = document.createElement('button');
                decrementBtn.type = 'button';
                decrementBtn.innerHTML = '−';
                decrementBtn.style.width = '30px';
                decrementBtn.style.height = '30px';
                decrementBtn.style.border = '1px solid #ddd';
                decrementBtn.style.background = 'white';
                decrementBtn.style.borderRadius = '4px';
                decrementBtn.style.cursor = 'pointer';
                decrementBtn.style.fontSize = '1.2rem';
                
                const incrementBtn = document.createElement('button');
                incrementBtn.type = 'button';
                incrementBtn.innerHTML = '+';
                incrementBtn.style.width = '30px';
                incrementBtn.style.height = '30px';
                incrementBtn.style.border = '1px solid #ddd';
                incrementBtn.style.background = 'white';
                incrementBtn.style.borderRadius = '4px';
                incrementBtn.style.cursor = 'pointer';
                incrementBtn.style.fontSize = '1.2rem';
                
                // Wrap the input
                input.parentNode.insertBefore(wrapper, input);
                wrapper.appendChild(decrementBtn);
                wrapper.appendChild(input);
                wrapper.appendChild(incrementBtn);
                
                // Set input styles
                input.style.width = '60px';
                input.style.textAlign = 'center';
                
                // Add button functionality
                decrementBtn.addEventListener('click', function() {
                    const min = parseInt(input.min) || 1;
                    const newValue = parseInt(input.value) - 1;
                    input.value = newValue >= min ? newValue : min;
                    input.dispatchEvent(new Event('change'));
                });
                
                incrementBtn.addEventListener('click', function() {
                    const max = parseInt(input.max) || Infinity;
                    const newValue = parseInt(input.value) + 1;
                    input.value = newValue <= max ? newValue : max;
                    input.dispatchEvent(new Event('change'));
                });
            }
        });
    }
    initQuantityControls();
    
    // ============================================
    // 16. PASSWORD VISIBILITY TOGGLE
    // ============================================
    
    function initPasswordToggle() {
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        
        passwordInputs.forEach(function(input) {
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.innerHTML = '👁️';
            toggleBtn.style.background = 'none';
            toggleBtn.style.border = 'none';
            toggleBtn.style.position = 'absolute';
            toggleBtn.style.right = '10px';
            toggleBtn.style.top = '50%';
            toggleBtn.style.transform = 'translateY(-50%)';
            toggleBtn.style.cursor = 'pointer';
            toggleBtn.style.fontSize = '1.2rem';
            
            const wrapper = document.createElement('div');
            wrapper.style.position = 'relative';
            wrapper.style.display = 'inline-block';
            wrapper.style.width = '100%';
            
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);
            wrapper.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                if (input.type === 'password') {
                    input.type = 'text';
                    this.innerHTML = '👁️‍🗨️';
                } else {
                    input.type = 'password';
                    this.innerHTML = '👁️';
                }
            });
        });
    }
    initPasswordToggle();
});

// ============================================
// UTILITY FUNCTIONS
// ============================================

// Format currency
function formatCurrency(amount) {
    return '$' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Show toast notification
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.textContent = message;
    toast.style.position = 'fixed';
    toast.style.bottom = '20px';
    toast.style.right = '20px';
    toast.style.padding = '1rem 1.5rem';
    toast.style.borderRadius = '4px';
    toast.style.color = 'white';
    toast.style.zIndex = '10000';
    toast.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
    
    if (type === 'success') {
        toast.style.background = '#28a745';
    } else if (type === 'error') {
        toast.style.background = '#dc3545';
    } else if (type === 'warning') {
        toast.style.background = '#ffc107';
        toast.style.color = '#212529';
    } else {
        toast.style.background = '#17a2b8';
    }
    
    document.body.appendChild(toast);
    
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.5s';
        setTimeout(function() {
            document.body.removeChild(toast);
        }, 500);
    }, 3000);
    
    return toast;
}

// Debounce function for performance
function debounce(func, wait) {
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

// Throttle function for performance
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Add to cart animation
function addToCartAnimation(productId, productName) {
    const cartBtn = document.querySelector('a[href="cart.php"]');
    if (cartBtn) {
        // Animate cart count
        const countSpan = cartBtn.querySelector('.cart-count');
        if (countSpan) {
            let count = parseInt(countSpan.textContent) || 0;
            countSpan.textContent = count + 1;
            countSpan.style.transform = 'scale(1.5)';
            setTimeout(() => {
                countSpan.style.transform = 'scale(1)';
            }, 300);
        }
        
        // Show success toast
        showToast(`Added ${productName} to cart!`, 'success');
    }
}