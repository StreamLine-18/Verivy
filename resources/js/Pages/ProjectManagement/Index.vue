<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    projects: Object,
    filters: Object,
});

const isModalOpen = ref(false);
const isEditing = ref(false);
const editingProjectId = ref(null);

const isDocumentModalOpen = ref(false);
const activeProjectForDocs = ref(null);
const documentForm = useForm({
    document: null,
});

watch(() => props.projects, (newProjects) => {
    if (activeProjectForDocs.value && newProjects && newProjects.data) {
        const updated = newProjects.data.find(p => p.id === activeProjectForDocs.value.id);
        if (updated) {
            activeProjectForDocs.value = updated;
        }
    }
}, { deep: true });

// Filters
const searchYear = ref(props.filters.year || '');
const searchStatus = ref(props.filters.status || '');
const searchKeyword = ref(props.filters.keyword || '');

const currentYear = new Date().getFullYear();
const years = Array.from({ length: 10 }, (_, i) => currentYear - 5 + i);

const form = useForm({
    title: '',
    description: '',
    year: currentYear,
});

const applyFilters = () => {
    router.get(route('projects.index'), {
        year: searchYear.value,
        status: searchStatus.value,
        keyword: searchKeyword.value,
    }, { preserveState: true, replace: true });
};

// Auto-apply filters when changed (debounce for keyword if needed, but manual for now or on input)
let timeout = null;
const debouncedFilter = () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => applyFilters(), 300);
};

const openCreateModal = () => {
    isEditing.value = false;
    editingProjectId.value = null;
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
};

const openEditModal = (project) => {
    isEditing.value = true;
    editingProjectId.value = project.id;
    form.clearErrors();
    form.title = project.title;
    form.description = project.description;
    form.year = project.year;
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
};

const submit = () => {
    if (isEditing.value) {
        form.put(route('projects.update', editingProjectId.value), {
            onSuccess: () => closeModal(),
        });
    } else {
        form.post(route('projects.store'), {
            onSuccess: () => closeModal(),
        });
    }
};

const deleteProject = (project) => {
    if (confirm(`Are you sure you want to delete project: ${project.title}?`)) {
        router.delete(route('projects.destroy', project.id));
    }
};

// Permission Helpers
const canEdit = (project) => {
    return project.status === 'Draft' || project.status === 'Revision';
};

const canDelete = (project) => {
    return project.status === 'Draft';
};

// Document Helpers
const openDocumentModal = (project) => {
    activeProjectForDocs.value = project;
    documentForm.clearErrors();
    documentForm.reset();
    isDocumentModalOpen.value = true;
};

const closeDocumentModal = () => {
    isDocumentModalOpen.value = false;
    activeProjectForDocs.value = null;
    documentForm.reset();
};

const submitDocument = () => {
    documentForm.post(route('documents.store', activeProjectForDocs.value.id), {
        onSuccess: () => {
            documentForm.reset();
            // Inertia automatically refreshes data, so the new document will appear
        },
    });
};

const downloadDocument = (document) => {
    // Just trigger a standard browser download navigation
    window.location.href = route('documents.download', document.id);
};

const deleteDocument = (document) => {
    if (confirm(`Are you sure you want to delete ${document.file_name}?`)) {
        useForm({}).delete(route('documents.destroy', document.id));
    }
};

const submitProject = (project) => {
    if (project.documents && project.documents.length === 0) {
        alert("You must upload at least one document before submitting.");
        return;
    }
    
    if (confirm(`Are you sure you want to submit project: ${project.title}? Once submitted, you cannot edit or delete it until reviewed.`)) {
        useForm({}).post(route('projects.submit', project.id), {
            preserveScroll: true,
            onError: (errors) => {
                if(errors.error) alert(errors.error);
            }
        });
    }
};

const formatFileSize = (bytes) => {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
};
</script>

<template>
    <Head title="Project Management" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-extrabold tracking-tight text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-600">
                        Project Management
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Manage your projects, submit for review, and track status.
                    </p>
                </div>
                <div class="flex space-x-3">
                    <a :href="route('projects.export', { year: searchYear, status: searchStatus, keyword: searchKeyword })" target="_blank" class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-all hover:-translate-y-0.5">
                        <svg class="mr-2 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        Export CSV
                    </a>
                    <button v-if="$page.props.auth.user.role === 'Pemohon'" @click="openCreateModal" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-xl text-white bg-blue-600 hover:bg-blue-700 shadow-sm shadow-blue-600/30 transition-all hover:-translate-y-0.5">
                        <svg class="mr-2 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Create Project
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8 bg-gray-50 min-h-screen">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Filters -->
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex flex-wrap gap-4 items-end">
                    <div class="w-full sm:w-auto flex-1">
                        <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">Search Keyword</label>
                        <input v-model="searchKeyword" @input="debouncedFilter" type="text" placeholder="Title, Number, or Description..." class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                    </div>
                    <div class="w-full sm:w-48">
                        <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">Filter Year</label>
                        <select v-model="searchYear" @change="applyFilters" class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                            <option value="">All Years</option>
                            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                        </select>
                    </div>
                    <div class="w-full sm:w-48">
                        <label class="block text-xs font-medium text-gray-500 mb-1 uppercase tracking-wider">Filter Status</label>
                        <select v-model="searchStatus" @change="applyFilters" class="w-full rounded-xl border-gray-200 focus:ring-blue-500 focus:border-blue-500 text-sm">
                            <option value="">All Statuses</option>
                            <option value="Draft">Draft</option>
                            <option value="Submitted">Submitted</option>
                            <option value="Revision">Revision</option>
                            <option value="Approved">Approved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <!-- Projects List -->
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr>
                                    <th class="py-4 px-6 bg-gray-50 font-semibold text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">Project Details</th>
                                    <th class="py-4 px-6 bg-gray-50 font-semibold text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">Year</th>
                                    <th class="py-4 px-6 bg-gray-50 font-semibold text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">Owner</th>
                                    <th class="py-4 px-6 bg-gray-50 font-semibold text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100">Status</th>
                                    <th class="py-4 px-6 bg-gray-50 font-semibold text-gray-500 text-xs uppercase tracking-wider border-b border-gray-100 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="project in projects.data" :key="project.id" class="hover:bg-blue-50/50 transition-colors duration-200">
                                    <td class="py-4 px-6">
                                        <div class="font-bold text-gray-900">{{ project.title }}</div>
                                        <div class="text-xs text-gray-500 font-mono mt-0.5">#{{ project.project_number }}</div>
                                    </td>
                                    <td class="py-4 px-6 text-gray-700 font-medium">{{ project.year }}</td>
                                    <td class="py-4 px-6 text-gray-600">{{ project.user.name }}</td>
                                    <td class="py-4 px-6">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            :class="{
                                                'bg-gray-100 text-gray-800': project.status === 'Draft',
                                                'bg-blue-100 text-blue-800': project.status === 'Submitted',
                                                'bg-yellow-100 text-yellow-800': project.status === 'Revision',
                                                'bg-green-100 text-green-800': project.status === 'Approved',
                                                'bg-red-100 text-red-800': project.status === 'Rejected',
                                            }">
                                            {{ project.status }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6 text-right space-x-2 flex justify-end">
                                        <button v-if="canEdit(project) && $page.props.auth.user.role === 'Pemohon'" @click="submitProject(project)" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 rounded-lg text-sm font-medium transition-colors mr-1">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            Submit
                                        </button>
                                        <Link :href="route('projects.show', project.id)" class="inline-flex items-center px-3 py-1.5 bg-gray-50 text-gray-700 hover:bg-gray-100 rounded-lg text-sm font-medium transition-colors mr-1">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            View Details
                                        </Link>
                                        <button @click="openDocumentModal(project)" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition-colors">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                            Docs <span class="bg-blue-200 text-blue-800 text-xs px-2 py-0.5 rounded-full ml-1.5">{{ project.documents ? project.documents.length : 0 }}</span>
                                        </button>
                                        <button v-if="canEdit(project) && $page.props.auth.user.role === 'Pemohon'" @click="openEditModal(project)" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-sm font-medium transition-colors ml-1">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                            Edit
                                        </button>
                                        <button v-if="canDelete(project) && $page.props.auth.user.role === 'Pemohon'" @click="deleteProject(project)" class="inline-flex items-center px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 rounded-lg text-sm font-medium transition-colors ml-1">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="projects.data.length === 0">
                                    <td colspan="5" class="py-12 text-center text-gray-500">
                                        <div class="flex flex-col items-center justify-center">
                                            <svg class="h-12 w-12 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <p>No projects found matching your criteria.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div v-if="projects.links && projects.links.length > 3" class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex items-center justify-between">
                        <!-- Standard inertia pagination -->
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, p) in projects.links" :key="p">
                                <div v-if="link.url === null" class="mr-1 mb-1 px-3 py-1 text-sm leading-4 text-gray-400 border rounded" v-html="link.label" />
                                <Link v-else class="mr-1 mb-1 px-3 py-1 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500" :class="{ 'bg-white font-bold': link.active }" :href="link.url" v-html="link.label" />
                            </template>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Create/Edit Project Modal -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm" @click="closeModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-gray-100">
                    <form @submit.prevent="submit">
                        <div class="bg-white px-8 pt-8 pb-6">
                            <h3 class="text-2xl leading-6 font-bold text-gray-900 mb-6" id="modal-title">
                                {{ isEditing ? 'Edit Project' : 'Create New Project' }}
                            </h3>
                            
                            <div class="space-y-5">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Project Title</label>
                                    <input v-model="form.title" type="text" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2.5 px-4 transition-all" required>
                                    <div v-if="form.errors.title" class="text-red-500 text-xs mt-1">{{ form.errors.title }}</div>
                                </div>
                                <div class="grid grid-cols-1 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                                        <select v-model="form.year" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2.5 px-4 transition-all">
                                            <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                                        </select>
                                        <div v-if="form.errors.year" class="text-red-500 text-xs mt-1">{{ form.errors.year }}</div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                    <textarea v-model="form.description" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm py-2.5 px-4 transition-all"></textarea>
                                    <div v-if="form.errors.description" class="text-red-500 text-xs mt-1">{{ form.errors.description }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-8 py-5 sm:flex sm:flex-row-reverse border-t border-gray-100">
                            <button type="submit" :disabled="form.processing" class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-sm px-6 py-2.5 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 transition-colors">
                                {{ isEditing ? 'Save Changes' : 'Create Project' }}
                            </button>
                            <button type="button" @click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-6 py-2.5 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Document Modal -->
        <div v-if="isDocumentModalOpen" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="document-modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm" @click="closeDocumentModal"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full border border-gray-100">
                    <div class="bg-white px-8 pt-8 pb-6">
                        <div class="flex justify-between items-center mb-6">
                            <h3 class="text-2xl leading-6 font-bold text-gray-900" id="document-modal-title">
                                Project Documents
                            </h3>
                            <button @click="closeDocumentModal" class="text-gray-400 hover:text-gray-500">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>
                        
                        <div class="mb-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                            <h4 class="font-bold text-gray-800">{{ activeProjectForDocs.title }}</h4>
                            <p class="text-xs text-gray-500 font-mono mt-1">#{{ activeProjectForDocs.project_number }} &bull; Status: {{ activeProjectForDocs.status }}</p>
                        </div>

                        <!-- Document List -->
                        <div class="space-y-3 mb-8">
                            <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Uploaded Files</h4>
                            
                            <div v-if="!activeProjectForDocs.documents || activeProjectForDocs.documents.length === 0" class="text-center py-6 bg-gray-50 rounded-xl border border-dashed border-gray-300">
                                <p class="text-sm text-gray-500">No documents uploaded yet.</p>
                            </div>

                            <div v-for="doc in activeProjectForDocs.documents" :key="doc.id" class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-xl shadow-sm hover:border-blue-300 transition-colors">
                                <div class="flex items-center space-x-3 overflow-hidden">
                                    <div class="flex-shrink-0 w-10 h-10 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                    </div>
                                    <div class="truncate">
                                        <p class="text-sm font-medium text-gray-900 truncate">{{ doc.file_name }}</p>
                                        <p class="text-xs text-gray-500">{{ formatFileSize(doc.file_size) }}</p>
                                    </div>
                                </div>
                                <div class="flex space-x-2 flex-shrink-0">
                                    <button @click="downloadDocument(doc)" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Download">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    </button>
                                    <button v-if="$page.props.auth.user.role === 'Pemohon' && canEdit(activeProjectForDocs)" @click="deleteDocument(doc)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Delete">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Upload Form -->
                        <div v-if="$page.props.auth.user.role === 'Pemohon' && canEdit(activeProjectForDocs)">
                            <h4 class="text-sm font-semibold text-gray-700 uppercase tracking-wider mb-3">Upload New File</h4>
                            <form @submit.prevent="submitDocument">
                                <div class="flex items-start space-x-4">
                                    <div class="flex-1">
                                        <input type="file" @input="documentForm.document = $event.target.files[0]" accept=".pdf" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors border border-gray-200 rounded-xl cursor-pointer" required>
                                        <div v-if="documentForm.errors.document" class="text-red-500 text-xs mt-1">{{ documentForm.errors.document }}</div>
                                        <p class="text-xs text-gray-500 mt-2">Accepted formats: PDF only (Max: 10MB)</p>
                                    </div>
                                    <button type="submit" :disabled="documentForm.processing" class="inline-flex justify-center rounded-xl border border-transparent shadow-sm px-6 py-2.5 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:text-sm disabled:opacity-50 transition-colors">
                                        Upload
                                    </button>
                                </div>
                                <div v-if="documentForm.progress" class="mt-4">
                                    <div class="w-full bg-gray-200 rounded-full h-2.5">
                                        <div class="bg-blue-600 h-2.5 rounded-full transition-all duration-300" :style="{ width: documentForm.progress.percentage + '%' }"></div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
