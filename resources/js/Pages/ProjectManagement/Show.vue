<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    project: Object,
});

const isReviewModalOpen = ref(false);
const reviewAction = ref('');
const form = useForm({
    note: '',
});

const formatFileSize = (bytes) => {
    if (!bytes) return '0 Bytes';
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const openReviewModal = (action) => {
    reviewAction.value = action;
    form.reset();
    form.clearErrors();
    isReviewModalOpen.value = true;
};

const closeReviewModal = () => {
    isReviewModalOpen.value = false;
    form.reset();
};

const submitReview = () => {
    let url = '';
    if (reviewAction.value === 'Approve') {
        url = route('reviews.approve', props.project.id);
    } else if (reviewAction.value === 'Reject') {
        url = route('reviews.reject', props.project.id);
    } else if (reviewAction.value === 'Revision') {
        url = route('reviews.revision', props.project.id);
    }

    form.post(url, {
        onSuccess: () => closeReviewModal(),
    });
};

const downloadDocument = (document) => {
    window.location.href = route('documents.download', document.id);
};
</script>

<template>
    <Head :title="'Project ' + project.project_number" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-extrabold tracking-tight text-gray-900">
                        Project Details
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        View comprehensive project information and history.
                    </p>
                </div>
                <div>
                    <Link :href="route('projects.index')" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                        &larr; Back to List
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8 bg-gray-50 min-h-screen">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Left Column: Info & Documents -->
                    <div class="lg:col-span-2 space-y-6">
                        
                        <!-- Project Info Card -->
                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-8">
                                <div class="flex justify-between items-start mb-6">
                                    <div>
                                        <h3 class="text-2xl font-bold text-gray-900">{{ project.title }}</h3>
                                        <div class="flex flex-wrap items-center gap-y-2 gap-x-4 mt-2 text-sm text-gray-500">
                                            <span class="flex items-center"><span class="font-semibold text-gray-700 mr-1.5">Project ID:</span> <span class="bg-gray-100 text-gray-700 px-2.5 py-0.5 rounded-md font-mono text-xs">#{{ project.project_number }}</span></span>
                                            <span class="hidden sm:inline">&bull;</span>
                                            <span><span class="font-semibold text-gray-700 mr-1">Applicant:</span> {{ project.user.name }}</span>
                                            <span class="hidden sm:inline">&bull;</span>
                                            <span><span class="font-semibold text-gray-700 mr-1">Year:</span> {{ project.year }}</span>
                                        </div>
                                    </div>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold shadow-sm"
                                        :class="{
                                            'bg-gray-100 text-gray-800': project.status === 'Draft',
                                            'bg-blue-100 text-blue-800': project.status === 'Submitted',
                                            'bg-orange-100 text-orange-800': project.status === 'Revision',
                                            'bg-green-100 text-green-800': project.status === 'Approved',
                                            'bg-red-100 text-red-800': project.status === 'Rejected',
                                        }">
                                        {{ project.status }}
                                    </span>
                                </div>

                                <div class="prose prose-sm max-w-none text-gray-600">
                                    <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-2">Description</h4>
                                    <p class="whitespace-pre-wrap break-words overflow-hidden">{{ project.description || 'No description provided.' }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Documents Card -->
                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <h4 class="text-lg font-bold text-gray-900">Documents</h4>
                            </div>
                            <div class="p-6">
                                <div v-if="!project.documents || project.documents.length === 0" class="text-center py-6 text-gray-500 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                                    No documents attached.
                                </div>
                                <div v-else class="space-y-3">
                                    <div v-for="doc in project.documents" :key="doc.id" class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-xl hover:border-blue-300 transition-colors">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center">
                                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900">{{ doc.file_name }}</p>
                                                <p class="text-xs text-gray-500">{{ formatFileSize(doc.file_size) }}</p>
                                            </div>
                                        </div>
                                        <button @click="downloadDocument(doc)" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition-colors">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                            Download
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column: Timeline & Actions -->
                    <div class="space-y-6">
                        
                        <!-- Review Actions (Only for Penilai on Submitted/Revision) -->
                        <div v-if="$page.props.auth.user.role === 'Penilai' && (project.status === 'Submitted' || project.status === 'Revision')" class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <h4 class="text-lg font-bold text-gray-900">Review Actions</h4>
                            </div>
                            <div v-if="project.status === 'Revision'" class="p-6 bg-orange-50 border-b border-orange-100">
                                <p class="text-sm text-orange-700">This project is currently in <strong>Revision</strong>. Actions are disabled until the applicant resubmits the project.</p>
                            </div>
                            <div class="p-6 space-y-3">
                                <Link :href="route('projects.stamp', project.id)" :class="{'pointer-events-none opacity-50': project.status !== 'Submitted'}" class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors">
                                    <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    Approve Project
                                </Link>
                                <button @click="openReviewModal('Revision')" :disabled="project.status !== 'Submitted'" class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                    <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                    Request Revision
                                </button>
                                <button @click="openReviewModal('Reject')" :disabled="project.status !== 'Submitted'" class="w-full inline-flex justify-center items-center px-4 py-2.5 border border-transparent rounded-xl shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                                    <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    Reject Project
                                </button>
                            </div>
                        </div>

                        <!-- History Timeline -->
                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <h4 class="text-lg font-bold text-gray-900">Approval History</h4>
                            </div>
                            <div class="p-6">
                                <div v-if="!project.approval_histories || project.approval_histories.length === 0" class="text-sm text-gray-500 text-center py-4">
                                    No history recorded yet.
                                </div>
                                <div v-else class="flow-root">
                                    <ul role="list" class="-mb-8">
                                        <li v-for="(history, index) in project.approval_histories" :key="history.id">
                                            <div class="relative pb-8">
                                                <span v-if="index !== project.approval_histories.length - 1" class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                                <div class="relative flex space-x-3">
                                                    <div>
                                                        <span class="h-8 w-8 rounded-full flex items-center justify-center ring-8 ring-white"
                                                            :class="{
                                                                'bg-green-500': history.status === 'Approved',
                                                                'bg-red-500': history.status === 'Rejected',
                                                                'bg-orange-500': history.status === 'Revision',
                                                                'bg-gray-400': !['Approved', 'Rejected', 'Revision'].includes(history.status)
                                                            }">
                                                            <svg v-if="history.status === 'Approved'" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                            <svg v-else-if="history.status === 'Rejected'" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                            <svg v-else-if="history.status === 'Revision'" class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                                            <svg v-else class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                                                        </span>
                                                    </div>
                                                    <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                                        <div>
                                                            <p class="text-sm text-gray-500">
                                                                <span class="font-medium text-gray-900">{{ history.reviewer?.name || 'System' }}</span>
                                                                marked as <span class="font-bold text-gray-900">{{ history.status }}</span>
                                                            </p>
                                                            <p v-if="history.note" class="mt-2 text-sm text-gray-600 bg-gray-50 p-3 rounded-xl border border-gray-100">
                                                                {{ history.note }}
                                                            </p>
                                                        </div>
                                                        <div class="text-right text-xs whitespace-nowrap text-gray-500">
                                                            <time :datetime="history.created_at">{{ formatDate(history.created_at) }}</time>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </div>

        <!-- Review Modal -->
        <div v-if="isReviewModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm" @click="closeReviewModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-100">
                    <form @submit.prevent="submitReview">
                        <div class="bg-white px-8 pt-8 pb-6">
                            <h3 class="text-2xl leading-6 font-bold text-gray-900 mb-6" id="modal-title">
                                {{ reviewAction }} Project
                            </h3>
                            
                            <div class="space-y-5">
                                <p class="text-sm text-gray-500">
                                    You are about to <strong>{{ reviewAction.toLowerCase() }}</strong> this project.
                                    <span v-if="reviewAction !== 'Approve'">Please provide a reason or note below (Required).</span>
                                    <span v-else>You may optionally provide a note below.</span>
                                </p>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                                    <textarea v-model="form.note" rows="4" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2.5 px-4 transition-all" :required="reviewAction !== 'Approve'" placeholder="Enter your review notes here..."></textarea>
                                    <div v-if="form.errors.note" class="text-red-500 text-xs mt-1">{{ form.errors.note }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-8 py-5 sm:flex sm:flex-row-reverse border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-6 py-2.5 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 transition-colors"
                                :class="{
                                    'bg-green-600 hover:bg-green-700 focus:ring-green-500': reviewAction === 'Approve',
                                    'bg-red-600 hover:bg-red-700 focus:ring-red-500': reviewAction === 'Reject',
                                    'bg-orange-500 hover:bg-orange-600 focus:ring-orange-500': reviewAction === 'Revision',
                                }">
                                Confirm {{ reviewAction }}
                            </button>
                            <button type="button" @click="closeReviewModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-6 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
