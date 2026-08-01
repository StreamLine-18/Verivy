<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentProjects: {
        type: Array,
        required: true,
    },
    charts: {
        type: Object,
        required: false,
    }
});

import { computed } from 'vue';
import { Chart as ChartJS, Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement } from 'chart.js'
import { Bar, Doughnut, Pie } from 'vue-chartjs'

ChartJS.register(Title, Tooltip, Legend, BarElement, CategoryScale, LinearScale, ArcElement)

const barData = computed(() => {
    if (!props.charts) return null;
    return {
        labels: props.charts.projectsPerYear.map(item => item.year),
        datasets: [{
            label: 'Projects',
            backgroundColor: '#3b82f6',
            borderRadius: 6,
            data: props.charts.projectsPerYear.map(item => item.total)
        }]
    };
});

const barOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 20
            }
        }
    }
};

const statusData = computed(() => {
    if (!props.charts) return null;
    const colors = {
        'Draft': '#9ca3af',
        'Submitted': '#3b82f6',
        'Revision': '#f97316',
        'Approved': '#22c55e',
        'Rejected': '#ef4444'
    };
    return {
        labels: props.charts.statusDistribution.map(item => item.status),
        datasets: [{
            backgroundColor: props.charts.statusDistribution.map(item => colors[item.status] || '#cbd5e1'),
            data: props.charts.statusDistribution.map(item => item.total)
        }]
    };
});

const roleData = computed(() => {
    if (!props.charts) return null;
    return {
        labels: props.charts.usersByRole.map(item => item.role),
        datasets: [{
            backgroundColor: ['#8b5cf6', '#ec4899', '#14b8a6'],
            data: props.charts.usersByRole.map(item => item.total)
        }]
    };
});
</script>

<template>

    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <!-- <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
        </template> -->

        <div class="py-12 bg-gray-50 min-h-screen">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

                <!-- Welcome Section -->
                <div class="glass-header overflow-hidden shadow-sm sm:rounded-2xl relative">
                    <div
                        class="animated-blob absolute top-0 right-0 w-64 h-64 bg-blue-400 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob">
                    </div>
                    <div
                        class="animated-blob absolute top-0 right-32 w-64 h-64 bg-purple-400 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-2000">
                    </div>
                    <div class="p-8 text-gray-900 relative z-10 flex items-center justify-between">
                        <div>
                            <h3 class="text-3xl font-bold text-gray-800 mb-2">Welcome back, {{
                                $page.props.auth.user.name }}! 👋
                            </h3>
                            <p class="text-gray-600">Here's a quick overview of your project submissions and activity.
                            </p>
                        </div>
                        <div v-if="$page.props.auth.user.role === 'Pemohon'" class="hidden md:block">
                            <Link :href="route('projects.index')" class="create-btn">
                                Manage Projects
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Total Projects -->
                    <div class="stat-card">
                        <div class="flex items-center space-x-4">
                            <div class="stat-icon bg-blue-100 text-blue-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Projects</p>
                                <p class="text-3xl font-bold text-gray-900">{{ stats.total }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Submitted -->
                    <div class="stat-card">
                        <div class="flex items-center space-x-4">
                            <div class="stat-icon bg-yellow-100 text-yellow-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500">Pending Review</p>
                                <p class="text-3xl font-bold text-gray-900">{{ stats.submitted }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Accepted -->
                    <div class="stat-card">
                        <div class="flex items-center space-x-4">
                            <div class="stat-icon bg-green-100 text-green-600">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500">Accepted</p>
                                <p class="text-3xl font-bold text-gray-900">{{ stats.accepted }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Secondary Stats -->
                <div class="grid grid-cols-1 gap-6" :class="$page.props.auth.user.role === 'Pemohon' ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                    <div v-if="$page.props.auth.user.role === 'Pemohon'" class="mini-stat-card border-l-4 border-gray-400">
                        <p class="text-sm text-gray-500">Drafts</p>
                        <p class="text-xl font-bold text-gray-800">{{ stats.draft }}</p>
                    </div>
                    <div class="mini-stat-card border-l-4 border-orange-400">
                        <p class="text-sm text-gray-500">Need Revision</p>
                        <p class="text-xl font-bold text-gray-800">{{ stats.revision }}</p>
                    </div>
                    <div class="mini-stat-card border-l-4 border-red-400">
                        <p class="text-sm text-gray-500">Rejected</p>
                        <p class="text-xl font-bold text-gray-800">{{ stats.rejected }}</p>
                    </div>
                </div>

                <!-- Statistics Charts (Admin/Penilai Only) -->
                <div v-if="charts" class="mt-8 space-y-6">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xl font-bold text-gray-800">System Analytics</h4>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        
                        <!-- Projects Per Year -->
                        <div class="glass-card p-6 rounded-3xl shadow-sm lg:col-span-2 border border-gray-100 flex flex-col">
                            <h5 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-6">Projects Per Year</h5>
                            <div class="flex-1 h-72 w-full relative">
                                <Bar :data="barData" :options="barOptions" v-if="barData" />
                            </div>
                        </div>

                        <div class="space-y-6 lg:col-span-1">
                            <!-- Status Distribution -->
                            <div class="glass-card p-6 rounded-3xl shadow-sm border border-gray-100 flex flex-col">
                                <h5 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-6">Approval Rate</h5>
                                <div class="h-48 w-full relative flex justify-center">
                                    <Doughnut :data="statusData" :options="barOptions" v-if="statusData" />
                                </div>
                            </div>

                            <!-- Users by Role -->
                            <div class="glass-card p-6 rounded-3xl shadow-sm border border-gray-100 flex flex-col">
                                <h5 class="text-sm font-bold uppercase tracking-wider text-gray-500 mb-6">User Distribution</h5>
                                <div class="h-48 w-full relative flex justify-center">
                                    <Pie :data="roleData" :options="barOptions" v-if="roleData" />
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Recent Activity Table -->
                <div class="glass-card mt-8 overflow-hidden rounded-2xl shadow-sm">
                    <div class="p-6 border-b border-gray-100/50 flex justify-between items-center">
                        <h4 class="text-lg font-bold text-gray-800">Recent Projects</h4>
                        <Link :href="route('projects.index')"
                            class="text-blue-500 hover:text-blue-700 text-sm font-medium transition-colors">
                            View All →
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table v-if="recentProjects.length > 0" class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-gray-50/50">
                                    <th
                                        class="py-4 px-6 font-semibold text-sm text-gray-600 border-b border-gray-100/50">
                                        Project Title</th>
                                    <th
                                        class="py-4 px-6 font-semibold text-sm text-gray-600 border-b border-gray-100/50">
                                        Number
                                    </th>
                                    <th
                                        class="py-4 px-6 font-semibold text-sm text-gray-600 border-b border-gray-100/50">
                                        Pemohon</th>
                                    <th
                                        class="py-4 px-6 font-semibold text-sm text-gray-600 border-b border-gray-100/50">
                                        Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="project in recentProjects" :key="project.id"
                                    class="hover:bg-gray-50/50 transition-colors border-b border-gray-50/50 last:border-0">
                                    <td class="py-4 px-6 font-medium text-gray-800">{{ project.title }}</td>
                                    <td class="py-4 px-6 text-gray-500 text-sm">{{ project.project_number }}</td>
                                    <td class="py-4 px-6 text-gray-500 text-sm">{{ project.user?.name }}</td>
                                    <td class="py-4 px-6">
                                        <span class="px-3 py-1 text-xs font-semibold rounded-full" :class="{
                                            'bg-gray-100 text-gray-600': project.status === 'Draft',
                                            'bg-blue-100 text-blue-600': project.status === 'Submitted',
                                            'bg-orange-100 text-orange-600': project.status === 'Revision',
                                            'bg-green-100 text-green-600': project.status === 'Accepted',
                                            'bg-red-100 text-red-600': project.status === 'Rejected',
                                        }">
                                            {{ project.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div v-else class="p-8 text-center text-gray-500">
                            No projects found.
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Glassmorphism Classes */
.glass-header {
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.6));
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.4);
}

.glass-card {
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.5);
}

/* Stat Cards */
.stat-card {
    background: white;
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
    border: 1px solid rgba(243, 244, 246, 1);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
}

.mini-stat-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.25rem;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.02);
}

.stat-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 4rem;
    height: 4rem;
    border-radius: 1rem;
}

/* Animations */
@keyframes blob {
    0% {
        transform: translate(0px, 0px) scale(1);
    }

    33% {
        transform: translate(30px, -50px) scale(1.1);
    }

    66% {
        transform: translate(-20px, 20px) scale(0.9);
    }

    100% {
        transform: translate(0px, 0px) scale(1);
    }
}

.animate-blob {
    animation: blob 7s infinite;
}

.animation-delay-2000 {
    animation-delay: 2s;
}

/* Custom Button */
.create-btn {
    background: linear-gradient(135deg, #3b82f6, #4f46e5);
    color: white;
    padding: 0.75rem 1.5rem;
    border-radius: 9999px;
    font-weight: 600;
    font-size: 0.875rem;
    display: inline-block;
    transition: all 0.2s ease;
    box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.3);
}

.create-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 8px -1px rgba(59, 130, 246, 0.4);
}
</style>
