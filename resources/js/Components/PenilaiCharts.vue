<script setup>
import { Bar, Pie } from 'vue-chartjs';
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
  ArcElement
} from 'chart.js';

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement);

const props = defineProps({
    charts: Object
});

const monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

const monthlyApprovalsData = props.charts ? {
    labels: monthLabels,
    datasets: [{
        label: 'Approved Permohonan',
        backgroundColor: '#6366f1', // Indigo 500
        hoverBackgroundColor: '#4f46e5', // Indigo 600
        borderRadius: 6,
        data: props.charts.monthly_approvals
    }]
} : null;

const statusDistributionData = props.charts ? {
    labels: props.charts.status_labels,
    datasets: [{
        backgroundColor: [
            '#9ca3af', // Gray
            '#3b82f6', // Blue
            '#f97316', // Orange
            '#f59e0b', // Amber
            '#22c55e', // Green
            '#ef4444'  // Red
        ],
        borderWidth: 0,
        hoverOffset: 4,
        data: props.charts.status_distribution
    }]
} : null;

const barOptions = {
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false }
    },
    scales: {
        y: { 
            beginAtZero: true,
            grid: { color: '#f3f4f6', drawBorder: false },
            ticks: { stepSize: 1 }
        },
        x: {
            grid: { display: false, drawBorder: false }
        }
    }
};

const pieOptions = {
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
    },
    cutout: '60%' // Turns pie into a nice modern doughnut
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 transition-all duration-300 hover:shadow-lg hover:shadow-indigo-500/5">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Approval per Bulan</h3>
                    <p class="text-sm text-gray-500">Statistik permohonan yang disetujui tahun ini</p>
                </div>
                <div class="p-2 bg-indigo-50 rounded-xl">
                    <svg class="w-6 h-6 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                </div>
            </div>
            <div class="h-72">
                <Bar v-if="monthlyApprovalsData" :data="monthlyApprovalsData" :options="barOptions" />
            </div>
        </div>

        <div class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 transition-all duration-300 hover:shadow-lg hover:shadow-indigo-500/5">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h3 class="text-xl font-bold text-gray-800">Status Permohonan</h3>
                    <p class="text-sm text-gray-500">Distribusi seluruh status dokumen</p>
                </div>
                <div class="p-2 bg-purple-50 rounded-xl">
                    <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
                </div>
            </div>
            <div class="h-72 flex justify-center">
                <Pie v-if="statusDistributionData" :data="statusDistributionData" :options="pieOptions" />
            </div>
        </div>
    </div>
</template>
