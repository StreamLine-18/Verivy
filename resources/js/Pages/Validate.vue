<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    isValid: Boolean,
    message: String,
    project: Object,
});

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <Head title="Document Validation" />

    <div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
            <Link href="/">
                <ApplicationLogo class="mx-auto h-12 w-auto fill-current text-gray-800" />
            </Link>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                Document Validation
            </h2>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white py-8 px-4 shadow-sm border border-gray-100 sm:rounded-3xl sm:px-10 text-center">
                
                <div v-if="isValid" class="space-y-6">
                    <div class="mx-auto flex items-center justify-center h-24 w-24 rounded-full bg-green-100">
                        <svg class="h-12 w-12 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    
                    <div>
                        <h3 class="text-2xl font-bold text-gray-900">Authentic Document</h3>
                        <p class="mt-1 text-sm text-green-600 font-medium">This document is officially approved and verified by our system.</p>
                    </div>

                    <div class="bg-gray-50 rounded-2xl p-6 text-left border border-gray-100 space-y-4">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Project Number</p>
                            <p class="mt-1 text-base font-medium text-gray-900">{{ project.project_number }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Project Title</p>
                            <p class="mt-1 text-base font-medium text-gray-900">{{ project.title }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Applicant</p>
                            <p class="mt-1 text-base font-medium text-gray-900">{{ project.applicant_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Approved On</p>
                            <p class="mt-1 text-base font-medium text-gray-900">{{ formatDate(project.approved_at) }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-6">
                    <div class="mx-auto flex items-center justify-center h-24 w-24 rounded-full bg-red-100">
                        <svg class="h-12 w-12 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    
                    <div>
                        <h3 class="text-2xl font-bold text-gray-900">Verification Failed</h3>
                        <p class="mt-1 text-base text-gray-500">{{ message }}</p>
                    </div>
                </div>

                <div class="mt-8">
                    <Link href="/" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">
                        &larr; Back to Home
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
