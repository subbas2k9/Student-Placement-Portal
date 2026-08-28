/**
 * Placement Analytics & Visual Charts
 * Student Placement Portal
 */

document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------------------------------------
    // Monthly Applications & Placements Trend Chart (Admin Dashboard)
    // ------------------------------------------------------------------------
    const monthlyTrendCanvas = document.getElementById('monthlyTrendChart');
    if (monthlyTrendCanvas && typeof Chart !== 'undefined') {
        const ctx = monthlyTrendCanvas.getContext('2d');
        
        // Gradient for applications
        const gradApps = ctx.createLinearGradient(0, 0, 0, 300);
        gradApps.addColorStop(0, 'rgba(37, 99, 235, 0.4)');
        gradApps.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

        // Gradient for placements
        const gradPlace = ctx.createLinearGradient(0, 0, 0, 300);
        gradPlace.addColorStop(0, 'rgba(16, 185, 129, 0.4)');
        gradPlace.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar', 'Apr'],
                datasets: [
                    {
                        label: 'Applications',
                        data: [12, 28, 45, 80, 140, 210, 195, 260, 310, 340, 290, 380],
                        borderColor: '#2563eb',
                        backgroundColor: gradApps,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#2563eb'
                    },
                    {
                        label: 'Placements Confirmed',
                        data: [2, 5, 14, 25, 48, 85, 110, 145, 180, 210, 235, 268],
                        borderColor: '#10b981',
                        backgroundColor: gradPlace,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#10b981'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: 'Plus Jakarta Sans', weight: '600', size: 12 },
                            usePointStyle: true,
                            boxWidth: 8
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { family: 'Outfit', size: 13 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' }
                    }
                }
            }
        });
    }

    // ------------------------------------------------------------------------
    // Department-wise Placements Distribution (Admin Dashboard)
    // ------------------------------------------------------------------------
    const deptPlacementsCanvas = document.getElementById('deptPlacementsChart');
    if (deptPlacementsCanvas && typeof Chart !== 'undefined') {
        const ctxDept = deptPlacementsCanvas.getContext('2d');
        new Chart(ctxDept, {
            type: 'doughnut',
            data: {
                labels: ['Computer Science', 'Information Tech', 'Electronics (ECE)', 'Mechanical', 'MBA / Management'],
                datasets: [{
                    data: [115, 68, 42, 25, 18],
                    backgroundColor: [
                        '#2563eb', // Blue
                        '#6366f1', // Indigo
                        '#0ea5e9', // Sky
                        '#10b981', // Emerald
                        '#f59e0b'  // Amber
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { family: 'Plus Jakarta Sans', weight: '500', size: 11 },
                            usePointStyle: true,
                            padding: 14
                        }
                    }
                }
            }
        });
    }

    // ------------------------------------------------------------------------
    // Recruiter Applicant Pipeline Breakdown (Recruiter Dashboard)
    // ------------------------------------------------------------------------
    const pipelineCanvas = document.getElementById('recruiterPipelineChart');
    if (pipelineCanvas && typeof Chart !== 'undefined') {
        const ctxPipe = pipelineCanvas.getContext('2d');
        new Chart(ctxPipe, {
            type: 'bar',
            data: {
                labels: ['Applied', 'Under Review', 'Shortlisted', 'Interview', 'Selected', 'Rejected'],
                datasets: [{
                    label: 'Candidates',
                    data: [28, 14, 10, 6, 3, 5],
                    backgroundColor: [
                        'rgba(37, 99, 235, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(14, 165, 233, 0.85)',
                        'rgba(139, 92, 246, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(239, 68, 68, 0.85)'
                    ],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } }
                }
            }
        });
    }
});
