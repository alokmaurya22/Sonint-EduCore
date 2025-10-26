/**
 * Dashboard JavaScript Functions
 */

class DashboardManager {
    constructor() {
        this.charts = {};
        this.refreshInterval = null;
        this.init();
    }

    init() {
        this.initializeCharts();
        this.bindEvents();
        this.startAutoRefresh();
    }

    initializeCharts() {
        // Initialize charts when page loads
        document.addEventListener('DOMContentLoaded', () => {
            this.loadAttendanceChart();
            this.loadStudentStrengthChart();
            this.loadFeeCollectionChart();
        });
    }

    bindEvents() {
        // Refresh button handlers
        document.addEventListener('click', (e) => {
            if (e.target.matches('[data-refresh-chart]')) {
                const chartType = e.target.getAttribute('data-refresh-chart');
                this.refreshChart(chartType);
            }
        });

        // Quick action button analytics
        document.querySelectorAll('.quick-actions .btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const action = e.currentTarget.getAttribute('href');
                this.trackQuickAction(action);
            });
        });
    }

    async loadAttendanceChart() {
        try {
            const data = await this.fetchChartData('attendance_chart');
            const ctx = document.getElementById('attendanceChart');
            
            if (ctx) {
                this.charts.attendance = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.labels || [],
                        datasets: [{
                            label: 'Attendance %',
                            data: data.values || [],
                            borderColor: '#004aad',
                            backgroundColor: 'rgba(0, 74, 173, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Error loading attendance chart:', error);
            this.showChartError('attendanceChart', 'Failed to load attendance data');
        }
    }

    async loadStudentStrengthChart() {
        try {
            const data = await this.fetchChartData('student_strength_chart');
            const ctx = document.getElementById('studentStrengthChart');
            
            if (ctx) {
                this.charts.studentStrength = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: data.labels || ['Male', 'Female'],
                        datasets: [{
                            data: data.values || [0, 0],
                            backgroundColor: ['#004aad', '#dc3545'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Error loading student strength chart:', error);
            this.showChartError('studentStrengthChart', 'Failed to load student data');
        }
    }

    async loadFeeCollectionChart() {
        try {
            const data = await this.fetchChartData('fee_collection_chart');
            const ctx = document.getElementById('feeCollectionChart');
            
            if (ctx) {
                this.charts.feeCollection = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: data.labels || [],
                        datasets: [{
                            label: 'Collection (₹)',
                            data: data.values || [],
                            backgroundColor: 'rgba(0, 74, 173, 0.8)',
                            borderColor: '#004aad',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return '₹' + value.toLocaleString();
                                    }
                                }
                            }
                        }
                    }
                });
            }
        } catch (error) {
            console.error('Error loading fee collection chart:', error);
            this.showChartError('feeCollectionChart', 'Failed to load fee data');
        }
    }

    async fetchChartData(chartType) {
        const response = await fetch(`/dashboard/widget-data?widget=${chartType}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        return await response.json();
    }

    showChartError(canvasId, message) {
        const canvas = document.getElementById(canvasId);
        if (canvas) {
            const container = canvas.parentElement;
            container.innerHTML = `
                <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                        <p class="mb-0">${message}</p>
                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="location.reload()">
                            <i class="fas fa-refresh me-1"></i>Retry
                        </button>
                    </div>
                </div>
            `;
        }
    }

    refreshChart(chartType) {
        switch (chartType) {
            case 'attendance':
                if (this.charts.attendance) {
                    this.charts.attendance.destroy();
                }
                this.loadAttendanceChart();
                break;
            case 'student_strength':
                if (this.charts.studentStrength) {
                    this.charts.studentStrength.destroy();
                }
                this.loadStudentStrengthChart();
                break;
            case 'fee_collection':
                if (this.charts.feeCollection) {
                    this.charts.feeCollection.destroy();
                }
                this.loadFeeCollectionChart();
                break;
            default:
                location.reload();
        }
    }

    startAutoRefresh() {
        // Auto-refresh dashboard data every 5 minutes
        this.refreshInterval = setInterval(() => {
            this.refreshAllCharts();
        }, 300000); // 5 minutes
    }

    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    refreshAllCharts() {
        Object.keys(this.charts).forEach(chartKey => {
            if (this.charts[chartKey]) {
                this.charts[chartKey].destroy();
            }
        });
        
        this.loadAttendanceChart();
        this.loadStudentStrengthChart();
        this.loadFeeCollectionChart();
    }

    trackQuickAction(action) {
        // Track quick action clicks for analytics
        if (typeof gtag !== 'undefined') {
            gtag('event', 'quick_action_click', {
                'action': action,
                'page': 'dashboard'
            });
        }
    }

    // Utility method to format numbers
    formatNumber(num) {
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1) + 'M';
        } else if (num >= 1000) {
            return (num / 1000).toFixed(1) + 'K';
        }
        return num.toString();
    }

    // Utility method to format currency
    formatCurrency(amount) {
        return new Intl.NumberFormat('en-IN', {
            style: 'currency',
            currency: 'INR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.dashboardManager = new DashboardManager();
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (window.dashboardManager) {
        window.dashboardManager.stopAutoRefresh();
    }
});

// Global functions for backward compatibility
function refreshChart(type) {
    if (window.dashboardManager) {
        window.dashboardManager.refreshChart(type);
    }
}

function initializeCharts() {
    if (window.dashboardManager) {
        window.dashboardManager.refreshAllCharts();
    }
}