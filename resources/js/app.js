import $ from 'jquery';
window.$ = window.jQuery = $;

import Chart from 'chart.js/auto';
window.Chart = Chart;


import './bootstrap';
import Alpine from 'alpinejs';

import 'datatables.net-dt/css/dataTables.dataTables.min.css';
import DataTable from 'datatables.net-dt';
import Swal from 'sweetalert2';


window.Alpine = Alpine;
Alpine.start();

window.Swal = Swal;

window.showToast = function (type, message) {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: type,
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
    });
};


$(document).ready(function () {
    const flashMessage = document.getElementById('flash-message');
    if (flashMessage) {
        const type = flashMessage.dataset.type;
        const message = flashMessage.dataset.message;

        if (type && message) {
            window.showToast(type, message);
        }
    }else {
        console.log('Flash message not found.');
    }

    // DataTable
    $('#usersTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: false,
        language: {
            searchPlaceholder: 'Cari...',
            search: '',
        },
    });

    $('#productsTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: false,
        language: {
            searchPlaceholder: 'Cari...',
            search: '',
        },
    });

    $('#consumersTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: false,
        language: {
            searchPlaceholder: 'Cari...',
            search: '',
        },
    });

    $('#transactionsTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: false,
        language: {
            searchPlaceholder: 'Cari...',
            search: '',
        },
    });

    $('#detailsTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthChange: false,
        language: {
            searchPlaceholder: 'Cari...',
            search: '',
        },
    });

});

document.addEventListener('DOMContentLoaded', () => {
    const makeChart = (id, type, labels, data, label, color = '#3b82f6') => {
        const el = document.getElementById(id);
        if (!el) return;

        // pastikan labels & data berupa array dan tidak kosong
        if (!Array.isArray(labels) || !Array.isArray(data) || !labels.length || !data.length) {
            return;
        }

        const isPie = type === 'pie' || type === 'doughnut';

        // bisa pakai string atau array warna
        const bgColor = Array.isArray(color) ? color : color;
        const borderColor = Array.isArray(color) ? color : color;

        new Chart(el, {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: label,
                    data: data,
                    backgroundColor: bgColor,
                    borderColor: borderColor,
                    fill: !isPie && (type === 'line' || type === 'bar'),
                    tension: type === 'line' ? 0.3 : 0,
                }]
            },
            options: {
                responsive: true,
                // untuk pie/doughnut kita mau ngikutin tinggi container
                maintainAspectRatio: !isPie ? true : false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        // untuk chart biasa pakai tooltip default,
                        // untuk pie/doughnut pakai tooltip dengan persen
                        callbacks: isPie ? {
                            label: (ctx) => {
                                // dataset.data adalah array angka/teks angka
                                const rawData = ctx.dataset.data.map(v => Number(v) || 0);
                                const total = rawData.reduce((sum, v) => sum + v, 0);

                                // nilai slice sekarang
                                const rawValue = Number(ctx.raw ?? ctx.parsed ?? 0);
                                const percentage = total ? (rawValue / total) * 100 : 0;

                                const valueStr = rawValue.toLocaleString('id-ID');
                                const percentStr = percentage.toFixed(1).replace('.', ',');

                                return `${ctx.label}: Rp ${valueStr} (${percentStr}%)`;
                            }
                        } : {}
                    }
                },
                // pie/doughnut tidak pakai axis
                scales: isPie ? {} : {
                    y: { beginAtZero: true }
                }
            }
        });
    };



    makeChart('dailyRevenueChart', 'bar', window.dailyLabels, window.dailyData, 'Pendapatan Harian', '#3b82f6');
    makeChart('weeklyRevenueChart', 'line', window.weeklyLabels, window.weeklyData, 'Pendapatan Mingguan', '#f59e0b');
    makeChart('monthlyRevenueChart', 'bar', window.monthlyLabels, window.monthlyData, 'Pendapatan Bulanan', '#10b981');
    makeChart('bestProductChart', 'doughnut', window.productNames, window.productSales, 'Produk Terlaris', [
        '#3b82f6', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6'
    ]);

    // 1) Omzet bulanan (line chart)
    makeChart(
        'dwMonthlyRevenueChart',
        'line',
        window.dwMonthlyLabels,
        window.dwMonthlyData,
        'Total Omzet Bulanan',
        '#3b82f6'
    );

    // 2) Total qty terjual per produk (column chart)
    makeChart(
        'dwQtyPerProductChart',
        'bar',
        window.dwQtyProductLabels,
        window.dwQtyProductData,
        'Total Qty Terjual',
        '#10b981'
    );

    // 3) Omzet per produk (pie chart)
    makeChart(
        'dwRevenuePerProductChart',
        'pie',
        window.dwRevenueProductLabels,
        window.dwRevenueProductData,
        'Omzet per Produk',
        [
            '#3b82f6', '#f59e0b', '#10b981', '#ef4444',
            '#8b5cf6', '#ec4899', '#22c55e', '#a855f7',
            '#f97316', '#4b5563'
        ]
    );
});


