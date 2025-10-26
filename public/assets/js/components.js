/**
 * Reusable UI Components JavaScript
 */

class UIComponents {
    constructor() {
        this.init();
    }

    init() {
        this.initializeDataTables();
        this.initializeFormValidation();
        this.initializeModals();
        this.initializeTooltips();
        this.initializeAlerts();
        this.bindEvents();
    }

    // Data Table Component
    initializeDataTables() {
        document.querySelectorAll('.data-table').forEach(table => {
            this.enhanceTable(table);
        });
    }

    enhanceTable(table) {
        const wrapper = document.createElement('div');
        wrapper.className = 'table-modern';
        
        // Create table controls
        const controls = this.createTableControls(table);
        wrapper.appendChild(controls);
        
        // Wrap the table
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
        
        // Add table classes
        table.classList.add('table', 'table-hover');
        
        // Create pagination
        const pagination = this.createTablePagination(table);
        wrapper.appendChild(pagination);
        
        // Initialize sorting
        this.initializeTableSorting(table);
        
        // Initialize filtering
        this.initializeTableFiltering(table);
    }

    createTableControls(table) {
        const controls = document.createElement('div');
        controls.className = 'table-controls';
        
        // Search input
        const searchGroup = document.createElement('div');
        searchGroup.className = 'table-search';
        searchGroup.innerHTML = `
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" class="form-control" placeholder="Search..." data-table-search>
            </div>
        `;
        
        // Action buttons
        const actions = document.createElement('div');
        actions.className = 'table-actions';
        
        // Add export button if data-export attribute exists
        if (table.hasAttribute('data-export')) {
            actions.innerHTML += `
                <button class="btn btn-outline-modern btn-sm" data-table-export="csv">
                    <i class="fas fa-download me-1"></i>Export CSV
                </button>
            `;
        }
        
        // Add refresh button if data-refresh attribute exists
        if (table.hasAttribute('data-refresh')) {
            actions.innerHTML += `
                <button class="btn btn-outline-modern btn-sm" data-table-refresh>
                    <i class="fas fa-sync-alt me-1"></i>Refresh
                </button>
            `;
        }
        
        controls.appendChild(searchGroup);
        controls.appendChild(actions);
        
        return controls;
    }

    createTablePagination(table) {
        const pagination = document.createElement('div');
        pagination.className = 'table-pagination';
        
        const info = document.createElement('div');
        info.className = 'pagination-info';
        info.innerHTML = 'Showing <span data-start>1</span> to <span data-end>10</span> of <span data-total>0</span> entries';
        
        const nav = document.createElement('nav');
        nav.innerHTML = `
            <ul class="pagination pagination-modern mb-0">
                <li class="page-item" data-page="prev">
                    <a class="page-link" href="#"><i class="fas fa-chevron-left"></i></a>
                </li>
                <li class="page-item active" data-page="1">
                    <a class="page-link" href="#">1</a>
                </li>
                <li class="page-item" data-page="next">
                    <a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a>
                </li>
            </ul>
        `;
        
        pagination.appendChild(info);
        pagination.appendChild(nav);
        
        return pagination;
    }

    initializeTableSorting(table) {
        const headers = table.querySelectorAll('thead th[data-sortable]');
        headers.forEach(header => {
            header.style.cursor = 'pointer';
            header.innerHTML += ' <i class="fas fa-sort ms-1"></i>';
            
            header.addEventListener('click', () => {
                this.sortTable(table, header);
            });
        });
    }

    sortTable(table, header) {
        const columnIndex = Array.from(header.parentNode.children).indexOf(header);
        const rows = Array.from(table.querySelectorAll('tbody tr'));
        const isAscending = !header.classList.contains('sort-asc');
        
        // Remove existing sort classes
        table.querySelectorAll('th').forEach(th => {
            th.classList.remove('sort-asc', 'sort-desc');
            const icon = th.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-sort ms-1';
            }
        });
        
        // Add sort class to current header
        header.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
        const icon = header.querySelector('i');
        if (icon) {
            icon.className = `fas fa-sort-${isAscending ? 'up' : 'down'} ms-1`;
        }
        
        // Sort rows
        rows.sort((a, b) => {
            const aValue = a.children[columnIndex].textContent.trim();
            const bValue = b.children[columnIndex].textContent.trim();
            
            // Try to parse as numbers
            const aNum = parseFloat(aValue);
            const bNum = parseFloat(bValue);
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            // String comparison
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });
        
        // Reorder rows in DOM
        const tbody = table.querySelector('tbody');
        rows.forEach(row => tbody.appendChild(row));
    }

    initializeTableFiltering(table) {
        const searchInput = table.closest('.table-modern').querySelector('[data-table-search]');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.filterTable(table, e.target.value);
            });
        }
    }

    filterTable(table, searchTerm) {
        const rows = table.querySelectorAll('tbody tr');
        const term = searchTerm.toLowerCase();
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(term) ? '' : 'none';
        });
        
        this.updatePaginationInfo(table);
    }

    updatePaginationInfo(table) {
        const visibleRows = table.querySelectorAll('tbody tr:not([style*="display: none"])');
        const totalRows = table.querySelectorAll('tbody tr');
        const pagination = table.closest('.table-modern').querySelector('.pagination-info');
        
        if (pagination) {
            pagination.querySelector('[data-total]').textContent = totalRows.length;
            pagination.querySelector('[data-end]').textContent = visibleRows.length;
        }
    }

    // Form Validation Component
    initializeFormValidation() {
        document.querySelectorAll('.needs-validation').forEach(form => {
            this.enhanceForm(form);
        });
    }

    enhanceForm(form) {
        form.addEventListener('submit', (e) => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });

        // Real-time validation
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', () => {
                this.validateField(input);
            });

            input.addEventListener('input', () => {
                if (input.classList.contains('is-invalid')) {
                    this.validateField(input);
                }
            });
        });
    }

    validateField(field) {
        const isValid = field.checkValidity();
        field.classList.remove('is-valid', 'is-invalid');
        field.classList.add(isValid ? 'is-valid' : 'is-invalid');

        // Update feedback messages
        const feedback = field.parentNode.querySelector('.invalid-feedback, .valid-feedback');
        if (feedback) {
            feedback.style.display = isValid ? 'none' : 'block';
        }
    }

    // Modal Component
    initializeModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.classList.add('modal-modern');
        });

        // Auto-focus first input in modals
        document.addEventListener('shown.bs.modal', (e) => {
            const firstInput = e.target.querySelector('input, select, textarea');
            if (firstInput) {
                firstInput.focus();
            }
        });
    }

    // Tooltip Component
    initializeTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    // Alert Component
    initializeAlerts() {
        // Auto-dismiss alerts
        document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
            const delay = parseInt(alert.getAttribute('data-auto-dismiss')) || 5000;
            setTimeout(() => {
                this.dismissAlert(alert);
            }, delay);
        });
    }

    dismissAlert(alert) {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        }, 500);
    }

    // Event Binding
    bindEvents() {
        // Table export functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-table-export]')) {
                const format = e.target.getAttribute('data-table-export');
                const table = e.target.closest('.table-modern').querySelector('table');
                this.exportTable(table, format);
            }
        });

        // Table refresh functionality
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-table-refresh]')) {
                const table = e.target.closest('.table-modern').querySelector('table');
                this.refreshTable(table);
            }
        });

        // Loading overlay
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-loading]')) {
                this.showLoading();
            }
        });
    }

    // Utility Methods
    exportTable(table, format) {
        if (format === 'csv') {
            this.exportTableToCSV(table);
        }
    }

    exportTableToCSV(table) {
        const rows = table.querySelectorAll('tr');
        const csv = [];
        
        rows.forEach(row => {
            const cols = row.querySelectorAll('td, th');
            const rowData = [];
            cols.forEach(col => {
                rowData.push('"' + col.textContent.trim().replace(/"/g, '""') + '"');
            });
            csv.push(rowData.join(','));
        });
        
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        
        const a = document.createElement('a');
        a.href = url;
        a.download = 'table-export.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }

    refreshTable(table) {
        const refreshUrl = table.getAttribute('data-refresh-url');
        if (refreshUrl) {
            this.showLoading();
            fetch(refreshUrl)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newTable = doc.querySelector('table');
                    if (newTable) {
                        table.innerHTML = newTable.innerHTML;
                        this.initializeTableSorting(table);
                        this.initializeTableFiltering(table);
                    }
                })
                .catch(error => {
                    console.error('Error refreshing table:', error);
                    this.showAlert('Failed to refresh table data', 'danger');
                })
                .finally(() => {
                    this.hideLoading();
                });
        } else {
            location.reload();
        }
    }

    showLoading(message = 'Loading...') {
        const overlay = document.createElement('div');
        overlay.className = 'loading-overlay';
        overlay.innerHTML = `
            <div class="text-center">
                <div class="loading-spinner-modern"></div>
                <div class="loading-text">${message}</div>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    hideLoading() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.remove();
        }
    }

    showAlert(message, type = 'info', autoClose = true) {
        const alertContainer = document.querySelector('.alert-container') || document.body;
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}-modern alert-dismissible fade show`;
        alert.innerHTML = `
            <i class="fas fa-${this.getAlertIcon(type)} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        if (autoClose) {
            alert.setAttribute('data-auto-dismiss', '5000');
        }
        
        alertContainer.insertBefore(alert, alertContainer.firstChild);
        
        if (autoClose) {
            setTimeout(() => this.dismissAlert(alert), 5000);
        }
    }

    getAlertIcon(type) {
        const icons = {
            'success': 'check-circle',
            'danger': 'exclamation-triangle',
            'warning': 'exclamation-circle',
            'info': 'info-circle',
            'primary': 'info-circle'
        };
        return icons[type] || 'info-circle';
    }

    // Public API methods
    static getInstance() {
        if (!window.uiComponents) {
            window.uiComponents = new UIComponents();
        }
        return window.uiComponents;
    }
}

// Initialize components when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    UIComponents.getInstance();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = UIComponents;
}