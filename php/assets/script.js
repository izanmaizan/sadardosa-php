/**
 * Bank Sampah Sadar Dosa - Fully Responsive JavaScript
 * Enhanced for all device sizes with touch support
 */

// Global variables
let isMobile = false;
let isTablet = false;
let isDesktop = false;
let touchStartX = 0;
let touchEndX = 0;
let sidebar = null;
let sidebarToggle = null;
let mainContent = null;
let sidebarOverlay = null;
let stackedChart = null;

// Breakpoints (matching CSS)
const BREAKPOINTS = {
    mobile: 575.98,
    tablet: 767.98,
    desktop: 1023.98,
    large: 1199.98
}

// Export global functions
window.BankSampahApp = {
    showAlert,
    formatNumber,
    formatCurrency,
    formatWeight,
    openSidebar,
    closeSidebar,
    getDeviceType,
    BREAKPOINTS,
    initializeDashboardCharts,
    initializeTimeFilter
};;

// Document Ready
document.addEventListener("DOMContentLoaded", function() {
    initializeApp();
});

// Initialize Application
function initializeApp() {
    // Get DOM elements
    sidebar = document.getElementById("sidebar");
    sidebarToggle = document.getElementById("sidebarToggle");
    mainContent = document.querySelector(".main-content");
    
    // Initialize components
    detectDeviceType();
    initializeSidebar();
    initializeResponsiveHandlers();
    initializeAlerts();
    initializeForms();
    initializeTables();
    initializeTooltips();
    initializeAccessibility();
    initializeTouchGestures();
    
    // Update page title
    updatePageTitle();
    
    console.log("App initialized for device type:", getDeviceType());
}

// Detect device type based on screen size
function detectDeviceType() {
    const width = window.innerWidth;
    
    isMobile = width <= BREAKPOINTS.mobile;
    isTablet = width > BREAKPOINTS.mobile && width <= BREAKPOINTS.desktop;
    isDesktop = width > BREAKPOINTS.desktop;
    
    // Update body class for CSS targeting
    document.body.classList.remove('mobile', 'tablet', 'desktop');
    if (isMobile) {
        document.body.classList.add('mobile');
    } else if (isTablet) {
        document.body.classList.add('tablet');
    } else {
        document.body.classList.add('desktop');
    }
}

// Get current device type
function getDeviceType() {
    if (isMobile) return 'mobile';
    if (isTablet) return 'tablet';
    return 'desktop';
}

// Initialize Sidebar
function initializeSidebar() {
    if (!sidebar || !sidebarToggle) return;
    
    // Create overlay for mobile/tablet
    createSidebarOverlay();
    
    // Load saved state for desktop only
    if (isDesktop) {
        const isCollapsed = localStorage.getItem("sidebarCollapsed") === "true";
        if (isCollapsed) {
            sidebar.classList.add("collapsed");
            if (mainContent) mainContent.classList.add("expanded");
        }
    }
    
    // Add click event listener
    sidebarToggle.addEventListener("click", handleSidebarToggle);
    
    // Handle clicks outside sidebar on mobile/tablet
    document.addEventListener("click", handleOutsideClick);
    
    // Handle escape key
    document.addEventListener("keydown", function(e) {
        if (e.key === "Escape" && !isDesktop && sidebar.classList.contains("show")) {
            closeSidebar();
        }
    });
    
    console.log("Sidebar initialized for:", getDeviceType());
}

// Create sidebar overlay for mobile/tablet
function createSidebarOverlay() {
    if (!isDesktop && !sidebarOverlay) {
        sidebarOverlay = document.createElement("div");
        sidebarOverlay.className = "sidebar-overlay";
        sidebarOverlay.addEventListener("click", closeSidebar);
        document.body.appendChild(sidebarOverlay);
    }
}

// Handle sidebar toggle based on device type
function handleSidebarToggle(e) {
    e.preventDefault();
    e.stopPropagation();
    
    if (isDesktop) {
        // Desktop: collapse/expand
        toggleSidebarCollapse();
    } else {
        // Mobile/Tablet: show/hide
        toggleSidebarVisibility();
    }
}

// Toggle sidebar collapse (desktop only)
function toggleSidebarCollapse() {
    if (!isDesktop) return;
    
    sidebar.classList.toggle("collapsed");
    if (mainContent) {
        mainContent.classList.toggle("expanded");
    }
    
    // Save state
    const isCollapsed = sidebar.classList.contains("collapsed");
    localStorage.setItem("sidebarCollapsed", isCollapsed);
    
    // Trigger custom event
    window.dispatchEvent(new CustomEvent('sidebarToggled', {
        detail: { collapsed: isCollapsed }
    }));
}

// Toggle sidebar visibility (mobile/tablet)
function toggleSidebarVisibility() {
    if (isDesktop) return;
    
    const isVisible = sidebar.classList.contains("show");
    
    if (isVisible) {
        closeSidebar();
    } else {
        openSidebar();
    }
}

// Open sidebar (mobile/tablet)
function openSidebar() {
    if (isDesktop) return;
    
    sidebar.classList.add("show");
    if (sidebarOverlay) {
        sidebarOverlay.classList.add("show");
    }
    
    // Prevent body scroll
    document.body.style.overflow = "hidden";
    
    // Focus management
    const firstLink = sidebar.querySelector('.nav-link');
    if (firstLink) {
        firstLink.focus();
    }
    
    // Trigger custom event
    window.dispatchEvent(new CustomEvent('sidebarOpened'));
}

// Close sidebar (mobile/tablet)
function closeSidebar() {
    if (isDesktop) return;
    
    sidebar.classList.remove("show");
    if (sidebarOverlay) {
        sidebarOverlay.classList.remove("show");
    }
    
    // Restore body scroll
    document.body.style.overflow = "";
    
    // Return focus to toggle button
    if (sidebarToggle) {
        sidebarToggle.focus();
    }
    
    // Trigger custom event
    window.dispatchEvent(new CustomEvent('sidebarClosed'));
}

// Handle clicks outside sidebar
function handleOutsideClick(e) {
    if (isDesktop) return;
    
    const isClickInSidebar = sidebar && sidebar.contains(e.target);
    const isClickOnToggle = sidebarToggle && sidebarToggle.contains(e.target);
    const isSidebarVisible = sidebar && sidebar.classList.contains("show");
    
    if (!isClickInSidebar && !isClickOnToggle && isSidebarVisible) {
        closeSidebar();
    }
}

// Initialize responsive handlers
function initializeResponsiveHandlers() {
    // Window resize handler with debouncing
    let resizeTimeout;
    window.addEventListener("resize", function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(handleWindowResize, 150);
    });
    
    // Orientation change handler
    window.addEventListener("orientationchange", function() {
        setTimeout(handleOrientationChange, 100);
    });
    
    // Viewport meta tag for mobile
    ensureViewportMeta();
}

// Handle window resize
function handleWindowResize() {
    const oldDeviceType = getDeviceType();
    detectDeviceType();
    const newDeviceType = getDeviceType();
    
    // If device type changed
    if (oldDeviceType !== newDeviceType) {
        handleDeviceTypeChange(oldDeviceType, newDeviceType);
    }
    
    // Recalculate sidebar state
    updateSidebarForCurrentDevice();
    
    // Trigger custom event
    window.dispatchEvent(new CustomEvent('deviceTypeChanged', {
        detail: { 
            oldType: oldDeviceType, 
            newType: newDeviceType,
            width: window.innerWidth,
            height: window.innerHeight
        }
    }));
    
    console.log(`Device type changed: ${oldDeviceType} → ${newDeviceType}`);
}

// Handle device type change
function handleDeviceTypeChange(oldType, newType) {
    // Reset sidebar state
    sidebar.classList.remove("show", "collapsed");
    if (mainContent) {
        mainContent.classList.remove("expanded");
    }
    
    // Remove/restore body scroll
    document.body.style.overflow = "";
    
    // Handle overlay
    if (newType === 'desktop') {
        // Remove overlay for desktop
        if (sidebarOverlay) {
            sidebarOverlay.remove();
            sidebarOverlay = null;
        }
        
        // Restore collapsed state for desktop
        const isCollapsed = localStorage.getItem("sidebarCollapsed") === "true";
        if (isCollapsed) {
            sidebar.classList.add("collapsed");
            if (mainContent) mainContent.classList.add("expanded");
        }
    } else {
        // Create overlay for mobile/tablet
        createSidebarOverlay();
    }
}

// Handle orientation change
function handleOrientationChange() {
    // Close sidebar on orientation change for mobile/tablet
    if (!isDesktop && sidebar.classList.contains("show")) {
        closeSidebar();
    }
    
    // Recalculate after orientation change
    setTimeout(function() {
        detectDeviceType();
        updateSidebarForCurrentDevice();
    }, 500);
}

// Update sidebar for current device
function updateSidebarForCurrentDevice() {
    if (!sidebar) return;
    
    if (isDesktop) {
        // Desktop behavior
        sidebar.classList.remove("show");
        if (sidebarOverlay) {
            sidebarOverlay.classList.remove("show");
        }
        document.body.style.overflow = "";
    } else {
        // Mobile/tablet behavior
        sidebar.classList.remove("collapsed");
        if (mainContent) {
            mainContent.classList.remove("expanded");
        }
    }
}

// Initialize touch gestures
function initializeTouchGestures() {
    if (isDesktop) return;
    
    // Touch events for sidebar
    document.addEventListener("touchstart", handleTouchStart, { passive: true });
    document.addEventListener("touchend", handleTouchEnd, { passive: true });
    
    // Swipe to open/close sidebar
    sidebar.addEventListener("touchstart", handleSidebarTouchStart, { passive: true });
    sidebar.addEventListener("touchmove", handleSidebarTouchMove, { passive: false });
    sidebar.addEventListener("touchend", handleSidebarTouchEnd, { passive: true });
}

// Handle touch start
function handleTouchStart(e) {
    touchStartX = e.changedTouches[0].screenX;
}

// Handle touch end
function handleTouchEnd(e) {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipeGesture();
}

// Handle swipe gesture
function handleSwipeGesture() {
    const swipeThreshold = 50;
    const swipeDistance = touchEndX - touchStartX;
    
    // Swipe right to open sidebar (only from left edge)
    if (swipeDistance > swipeThreshold && touchStartX < 50 && !sidebar.classList.contains("show")) {
        openSidebar();
    }
    
    // Swipe left to close sidebar
    if (swipeDistance < -swipeThreshold && sidebar.classList.contains("show")) {
        closeSidebar();
    }
}

// Sidebar touch handlers
function handleSidebarTouchStart(e) {
    touchStartX = e.changedTouches[0].clientX;
}

function handleSidebarTouchMove(e) {
    // Prevent scrolling when swiping on sidebar
    if (Math.abs(e.changedTouches[0].clientX - touchStartX) > 10) {
        e.preventDefault();
    }
}

function handleSidebarTouchEnd(e) {
    touchEndX = e.changedTouches[0].clientX;
    const swipeDistance = touchEndX - touchStartX;
    
    // Close sidebar if swiped left significantly
    if (swipeDistance < -100) {
        closeSidebar();
    }
}

// Update page title
function updatePageTitle() {
    const currentPage = window.location.pathname.split("/").pop();
    const pageTitle = document.getElementById("pageTitle");
    
    const pageTitles = {
        "dashboard.php": "Dashboard",
        "input_transaksi.php": "Input Transaksi",
        "laporan.php": "Laporan",
        "manage_nasabah.php": "Kelola Nasabah",
        "profile.php": "Profil Admin",
        "buku_tabungan.php": "Buku Tabungan"
    };
    
    if (pageTitle && pageTitles[currentPage]) {
        pageTitle.textContent = pageTitles[currentPage];
    }
}

// Initialize alerts
function initializeAlerts() {
    // Auto dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll(".alert:not(.alert-permanent)");
        alerts.forEach(function(alert) {
            if (alert.querySelector(".btn-close")) {
                try {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                } catch (e) {
                    // Fallback if Bootstrap is not available
                    alert.style.display = "none";
                }
            }
        });
    }, 5000);
}

// Initialize forms
function initializeForms() {
    // Edit nasabah function
    window.editNasabah = function(id, username, nama, unit) {
        const editId = document.getElementById("edit_id");
        const editUsername = document.getElementById("edit_username");
        const editNama = document.getElementById("edit_nama_lengkap");
        const editUnit = document.getElementById("edit_unit_kerja");
        const editPassword = document.getElementById("edit_password");
        
        if (editId) editId.value = id;
        if (editUsername) editUsername.value = username;
        if (editNama) editNama.value = nama;
        if (editUnit) editUnit.value = unit;
        if (editPassword) editPassword.value = "";
    };
    
    // Delete nasabah function
    window.deleteNasabah = function(id, nama) {
        const deleteId = document.getElementById("delete_id");
        const deleteName = document.getElementById("delete_name");
        
        if (deleteId) deleteId.value = id;
        if (deleteName) deleteName.textContent = nama;
    };
    
    // Form validation enhancement
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                
                // Show first invalid field
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    showAlert('error', 'Mohon lengkapi semua field yang diperlukan');
                }
            }
            form.classList.add('was-validated');
        });
    });
}

// Initialize tables
function initializeTables() {
    // Make tables responsive
    const tables = document.querySelectorAll('.table');
    tables.forEach(function(table) {
        if (!table.closest('.table-responsive')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-responsive';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });
    
    // Export to CSV function
    window.exportToCSV = function() {
        const table = document.getElementById("tabunganTable") || 
                     document.getElementById("transactionsTable") ||
                     document.querySelector('.table');
        
        if (!table) {
            showAlert("error", "Tidak ada data untuk diekspor");
            return;
        }
        
        try {
            const csv = generateCSVFromTable(table);
            downloadCSV(csv, "data_" + new Date().toISOString().slice(0, 10) + ".csv");
            showAlert("success", "Data berhasil diekspor");
        } catch (error) {
            showAlert("error", "Gagal mengekspor data");
            console.error("Export error:", error);
        }
    };
}

// Generate CSV from table
function generateCSVFromTable(table) {
    let csv = [];
    
    // Add header info
    csv.push('Data Bank Sampah "Sadar Dosa"');
    csv.push('RSUD Mohammad Natsir Solok');
    csv.push('');
    
    // Table headers
    const headerRow = table.querySelector("thead tr:last-child");
    if (headerRow) {
        const headers = Array.from(headerRow.querySelectorAll("th")).map(th => 
            th.innerText.trim().replace(/"/g, '""')
        );
        csv.push(headers.join(","));
    }
    
    // Table data
    const rows = table.querySelectorAll("tbody tr");
    rows.forEach(function(row) {
        const rowData = [];
        const cols = row.querySelectorAll("td");
        
        cols.forEach(function(col) {
            let cellText = col.innerText.trim().replace(/"/g, '""');
            if (cellText.search(/("|,|\n)/g) >= 0) {
                cellText = '"' + cellText + '"';
            }
            rowData.push(cellText);
        });
        
        csv.push(rowData.join(","));
    });
    
    return csv.join("\n");
}

// Download CSV file
function downloadCSV(csvContent, filename) {
    const csvFile = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
    const downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

// Initialize tooltips
function initializeTooltips() {
    if (typeof bootstrap !== "undefined" && bootstrap.Tooltip) {
        const tooltipTriggerList = [].slice.call(
            document.querySelectorAll('[data-bs-toggle="tooltip"]')
        );
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
}

// Initialize accessibility
function initializeAccessibility() {
    // Add skip link
    if (!document.querySelector('.skip-link')) {
        const skipLink = document.createElement("a");
        skipLink.href = "#main-content";
        skipLink.textContent = "Skip to main content";
        skipLink.className = "skip-link visually-hidden-focusable btn btn-primary position-absolute";
        skipLink.style.cssText = "top: 10px; left: 10px; z-index: 9999;";
        document.body.insertBefore(skipLink, document.body.firstChild);
    }
    
    // Focus management
    const focusableElements = document.querySelectorAll(
        'a[href], button, textarea, input[type="text"], input[type="radio"], input[type="checkbox"], select'
    );
    
    focusableElements.forEach(function(element) {
        element.addEventListener("focus", function() {
            this.classList.add("focus-visible");
        });
        
        element.addEventListener("blur", function() {
            this.classList.remove("focus-visible");
        });
    });
    
    // Keyboard navigation for sidebar
    if (sidebar) {
        const navLinks = sidebar.querySelectorAll('.nav-link');
        navLinks.forEach(function(link, index) {
            link.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowDown' && index < navLinks.length - 1) {
                    e.preventDefault();
                    navLinks[index + 1].focus();
                } else if (e.key === 'ArrowUp' && index > 0) {
                    e.preventDefault();
                    navLinks[index - 1].focus();
                }
            });
        });
    }
}

// Ensure viewport meta tag exists
function ensureViewportMeta() {
    if (!document.querySelector('meta[name="viewport"]')) {
        const viewport = document.createElement('meta');
        viewport.name = 'viewport';
        viewport.content = 'width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes';
        document.getElementsByTagName('head')[0].appendChild(viewport);
    }
}

// Show alert function
function showAlert(type, message, container, autoDismiss) {
    container = container || null;
    autoDismiss = autoDismiss !== false;
    
    const alertTypes = {
        success: "alert-success",
        error: "alert-danger",
        warning: "alert-warning",
        info: "alert-info"
    };
    
    const alertClass = alertTypes[type] || "alert-info";
    const alertId = "alert-" + Date.now();
    
    const icons = {
        success: "bi-check-circle",
        error: "bi-exclamation-triangle",
        warning: "bi-exclamation-triangle",
        info: "bi-info-circle"
    };
    
    const icon = icons[type] || "bi-info-circle";
    
    const alertHtml = [
        '<div class="alert ', alertClass, ' alert-dismissible fade show" id="', alertId, '" role="alert">',
            '<i class="bi ', icon, ' me-2"></i>', message,
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>',
        '</div>'
    ].join('');
    
    const targetContainer = container || 
                           document.querySelector(".container-fluid") || 
                           document.querySelector(".container") ||
                           document.body;
    
    if (targetContainer) {
        targetContainer.insertAdjacentHTML("afterbegin", alertHtml);
        
        if (autoDismiss) {
            setTimeout(function() {
                const alertElement = document.getElementById(alertId);
                if (alertElement) {
                    try {
                        const bsAlert = new bootstrap.Alert(alertElement);
                        bsAlert.close();
                    } catch (e) {
                        alertElement.style.display = "none";
                    }
                }
            }, 5000);
        }
    }
}

// Utility functions
function formatNumber(number, decimals) {
    decimals = decimals || 0;
    return number.toLocaleString("id-ID", {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

function formatCurrency(amount) {
    return "Rp " + formatNumber(amount, 0);
}

function formatWeight(weight) {
    return formatNumber(weight, 1) + " kg";
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction() {
        const args = arguments;
        const later = function() {
            clearTimeout(timeout);
            func.apply(this, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Keyboard shortcuts
document.addEventListener("keydown", function(e) {
    // Ctrl+P for print
    if (e.ctrlKey && e.key === "p") {
        e.preventDefault();
        window.print();
    }
    
    // Ctrl+S for save
    if (e.ctrlKey && e.key === "s") {
        e.preventDefault();
        const submitBtn = document.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.click();
        }
    }
    
    // Escape to close modals and sidebar
    if (e.key === "Escape") {
        // Close modal first
        const openModal = document.querySelector(".modal.show");
        if (openModal) {
            try {
                const modal = bootstrap.Modal.getInstance(openModal);
                if (modal) modal.hide();
            } catch (e) {
                // Fallback
                openModal.style.display = "none";
            }
        }
        // Then close sidebar if no modal is open
        else if (!isDesktop && sidebar && sidebar.classList.contains("show")) {
            closeSidebar();
        }
    }
    
    // Alt+M to toggle sidebar (accessibility shortcut)
    if (e.altKey && e.key === "m") {
        e.preventDefault();
        if (sidebarToggle) {
            sidebarToggle.click();
        }
    }
});

// Performance monitoring
function logPerformance() {
    if (window.performance && window.performance.timing) {
        const timing = window.performance.timing;
        const loadTime = timing.loadEventEnd - timing.navigationStart;
        console.log("Page load time: " + loadTime + "ms");
    }
}

// Initialize performance logging
window.addEventListener("load", function() {
    setTimeout(logPerformance, 0);
});

// ===== DASHBOARD CHARTS =====
function initializeDashboardCharts() {
    initializeStackedAreaChart();
    initializePieChart();
}

// Initialize Time Filter
function initializeTimeFilter() {
    const timeFilters = document.querySelectorAll('.time-filter');
    const currentFilterSpan = document.getElementById('currentFilter');
    
    timeFilters.forEach(function(filter) {
        filter.addEventListener('click', function(e) {
            e.preventDefault();
            const filterValue = this.getAttribute('data-filter');
            const filterText = this.textContent;
            
            // Update current filter display
            if (currentFilterSpan) {
                currentFilterSpan.textContent = filterText;
            }
            
            // Update global filter
            window.currentFilter = filterValue;
            
            // Load new chart data
            loadChartData(filterValue);
        });
    });
}

// Load Chart Data via AJAX
function loadChartData(filter) {
    const chartLoading = document.getElementById('chartLoading');
    
    // Show loading
    if (chartLoading) {
        chartLoading.classList.remove('d-none');
    }
    
    // Create XMLHttpRequest for PHP 5.3.6 compatibility
    var xhr = new XMLHttpRequest();
    xhr.open('GET', window.location.pathname + '?ajax=chart_data&filter=' + encodeURIComponent(filter), true);
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            // Hide loading
            if (chartLoading) {
                chartLoading.classList.add('d-none');
            }
            
            if (xhr.status === 200) {
                try {
                    const newData = JSON.parse(xhr.responseText);
                    window.stackedData = newData;
                    updateStackedChart(newData);
                } catch (e) {
                    console.error('Error parsing chart data:', e);
                    showAlert('error', 'Gagal memuat data chart');
                }
            } else {
                console.error('Error loading chart data:', xhr.status);
                showAlert('error', 'Gagal memuat data chart');
            }
        }
    };
    
    xhr.send();
}

// Update Stacked Chart
function updateStackedChart(newData) {
    if (!stackedChart) {
        initializeStackedAreaChart();
        return;
    }
    
    const processedData = processStackedData(newData);
    
    if (!processedData.labels.length) {
        // No data available
        stackedChart.data.labels = [];
        stackedChart.data.datasets = [];
        stackedChart.update();
        return;
    }
    
    // Update chart data
    stackedChart.data.labels = processedData.labels;
    stackedChart.data.datasets = processedData.datasets.map(function(dataset, index) {
        const colors = [
            { bg: "rgba(40, 167, 69, 0.8)", border: "#28a745" },
            { bg: "rgba(255, 193, 7, 0.8)", border: "#ffc107" },
            { bg: "rgba(220, 53, 69, 0.8)", border: "#dc3545" },
            { bg: "rgba(0, 123, 255, 0.8)", border: "#007bff" },
            { bg: "rgba(111, 66, 193, 0.8)", border: "#6f42c1" },
            { bg: "rgba(253, 126, 20, 0.8)", border: "#fd7e14" },
            { bg: "rgba(32, 201, 151, 0.8)", border: "#20c997" },
            { bg: "rgba(232, 62, 140, 0.8)", border: "#e83e8c" }
        ];
        
        const color = colors[index % colors.length];
        return {
            label: dataset.label,
            data: dataset.data,
            backgroundColor: color.bg,
            borderColor: color.border,
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: color.border,
            pointBorderColor: "#ffffff",
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        };
    });
    
    stackedChart.update();
}

// Initialize Stacked Area Chart for daily trends
function initializeStackedAreaChart() {
    const ctx = document.getElementById("stackedAreaChart");
    if (!ctx || typeof Chart === "undefined" || typeof stackedData === "undefined") {
        console.warn("Stacked area chart cannot be initialized - missing element or data");
        return;
    }

    // Process stacked data
    const processedData = processStackedData(stackedData);
    
    if (!processedData.labels.length) {
        console.warn("No data available for stacked area chart");
        return;
    }

    // Color palette for different waste types
    const colors = [
        { bg: "rgba(40, 167, 69, 0.8)", border: "#28a745" },    // Green
        { bg: "rgba(255, 193, 7, 0.8)", border: "#ffc107" },    // Yellow
        { bg: "rgba(220, 53, 69, 0.8)", border: "#dc3545" },    // Red
        { bg: "rgba(0, 123, 255, 0.8)", border: "#007bff" },    // Blue
        { bg: "rgba(111, 66, 193, 0.8)", border: "#6f42c1" },   // Purple
        { bg: "rgba(253, 126, 20, 0.8)", border: "#fd7e14" },   // Orange
        { bg: "rgba(32, 201, 151, 0.8)", border: "#20c997" },   // Teal
        { bg: "rgba(232, 62, 140, 0.8)", border: "#e83e8c" }    // Pink
    ];

    // Create datasets for each waste type
    const datasets = processedData.datasets.map(function(dataset, index) {
        const color = colors[index % colors.length];
        return {
            label: dataset.label,
            data: dataset.data,
            backgroundColor: color.bg,
            borderColor: color.border,
            borderWidth: 2,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: color.border,
            pointBorderColor: "#ffffff",
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        };
    });

    // Create chart
    stackedChart = new Chart(ctx, {
        type: "line",
        data: {
            labels: processedData.labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: "index",
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: "top",
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    backgroundColor: "rgba(0, 0, 0, 0.8)",
                    titleColor: "#ffffff",
                    bodyColor: "#ffffff",
                    borderColor: "#dee2e6",
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ": " + context.parsed.y.toFixed(1) + " kg";
                        },
                        footer: function(tooltipItems) {
                            let total = 0;
                            tooltipItems.forEach(function(item) {
                                total += item.parsed.y;
                            });
                            return "Total: " + total.toFixed(1) + " kg";
                        }
                    }
                }
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: "Tanggal",
                        font: {
                            weight: "bold"
                        }
                    },
                    grid: {
                        display: false
                    }
                },
                y: {
                    type: "linear",
                    display: true,
                    stacked: true,
                    title: {
                        display: true,
                        text: "Berat (kg)",
                        font: {
                            weight: "bold"
                        }
                    },
                    grid: {
                        color: "rgba(0, 0, 0, 0.1)"
                    },
                    ticks: {
                        callback: function(value) {
                            return value + " kg";
                        }
                    }
                }
            },
            elements: {
                line: {
                    borderWidth: 2
                }
            }
        }
    });
}

// Process stacked data for chart (daily format)
function processStackedData(rawData) {
    if (!rawData || !rawData.length) {
        return { labels: [], datasets: [] };
    }

    // Get unique dates and waste types
    const dates = [];
    const seenDates = {};
    rawData.forEach(function(item) {
        if (!seenDates[item.tanggal]) {
            dates.push(item.tanggal);
            seenDates[item.tanggal] = true;
        }
    });
    dates.sort();
    
    const wasteTypes = [];
    const seenTypes = {};
    rawData.forEach(function(item) {
        if (!seenTypes[item.nama_jenis]) {
            wasteTypes.push(item.nama_jenis);
            seenTypes[item.nama_jenis] = true;
        }
    });

    // Format date labels based on current filter
    const labels = dates.map(function(dateStr) {
        const date = new Date(dateStr + "T00:00:00");
        
        if (window.currentFilter === '7days') {
            return date.toLocaleDateString("id-ID", {
                day: "2-digit",
                month: "short"
            });
        } else if (window.currentFilter === '6months' || window.currentFilter === '1year') {
            return date.toLocaleDateString("id-ID", {
                day: "2-digit",
                month: "short",
                year: "2-digit"
            });
        } else {
            return date.toLocaleDateString("id-ID", {
                day: "2-digit",
                month: "short"
            });
        }
    });

    // Create datasets for each waste type
    const datasets = wasteTypes.map(function(wasteType) {
        const data = dates.map(function(dateStr) {
            const item = rawData.find(function(d) {
                return d.tanggal === dateStr && d.nama_jenis === wasteType;
            });
            return item ? parseFloat(item.total_berat) || 0 : 0;
        });

        return {
            label: wasteType,
            data: data
        };
    });

    return {
        labels: labels,
        datasets: datasets
    };
}

// Initialize Pie Chart for waste types
function initializePieChart() {
    const ctx = document.getElementById("pieChart");
    if (!ctx || typeof Chart === "undefined" || typeof jenisData === "undefined") {
        console.warn("Pie chart cannot be initialized - missing element or data");
        return;
    }

    // Prepare data
    const labels = jenisData.map(function(item) {
        return item.nama_jenis;
    });

    const data = jenisData.map(function(item) {
        return parseFloat(item.total_berat) || 0;
    });

    // Color palette
    const colors = [
        "#28a745", // Green
        "#ffc107", // Yellow
        "#dc3545", // Red
        "#007bff", // Blue
        "#6f42c1", // Purple
        "#fd7e14", // Orange
        "#20c997", // Teal
        "#e83e8c", // Pink
        "#6c757d", // Gray
        "#17a2b8"  // Cyan
    ];

    const backgroundColors = colors.slice(0, jenisData.length);
    const borderColors = backgroundColors.map(function(color) {
        return color;
    });

    // Create chart
    new Chart(ctx, {
        type: "doughnut",
        data: {
            labels: labels,
            datasets: [
                {
                    data: data,
                    backgroundColor: backgroundColors,
                    borderColor: borderColors,
                    borderWidth: 2,
                    hoverOffset: 10
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: "bottom",
                    labels: {
                        padding: 15,
                        usePointStyle: true,
                        font: {
                            size: 11
                        },
                        generateLabels: function(chart) {
                            const data = chart.data;
                            if (data.labels.length && data.datasets.length) {
                                return data.labels.map(function(label, i) {
                                    const dataset = data.datasets[0];
                                    const value = dataset.data[i];
                                    const total = dataset.data.reduce(function(sum, val) {
                                        return sum + val;
                                    }, 0);
                                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : "0";
                                    
                                    return {
                                        text: label + " (" + percentage + "%)",
                                        fillStyle: dataset.backgroundColor[i],
                                        strokeStyle: dataset.borderColor[i],
                                        lineWidth: dataset.borderWidth,
                                        pointStyle: "circle",
                                        hidden: false,
                                        index: i
                                    };
                                });
                            }
                            return [];
                        }
                    }
                },
                tooltip: {
                    backgroundColor: "rgba(0, 0, 0, 0.8)",
                    titleColor: "#ffffff",
                    bodyColor: "#ffffff",
                    borderColor: "#dee2e6",
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || "";
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce(function(sum, val) {
                                return sum + val;
                            }, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : "0";
                            return label + ": " + value.toFixed(1) + " kg (" + percentage + "%)";
                        }
                    }
                }
            },
            cutout: "50%",
            radius: "90%"
        }
    });
}

// Debug helper
window.BankSampahDebug = {
    sidebar: sidebar,
    sidebarToggle: sidebarToggle,
    mainContent: mainContent,
    isMobile: isMobile,
    isTablet: isTablet,
    isDesktop: isDesktop,
    detectDeviceType: detectDeviceType,
    getDeviceType: getDeviceType,
    stackedChart: stackedChart
};

console.log("Bank Sampah App loaded successfully!");
console.log("Current device type:", getDeviceType());
console.log("Screen size:", window.innerWidth + "x" + window.innerHeight);