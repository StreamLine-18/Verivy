<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, onMounted, nextTick, watch, markRaw } from 'vue';

const props = defineProps({
    project: Object,
});

const form = useForm({
    note: '',
    stamps: [], // Array of { document_id, x, y, page }
});

const currentDocIndex = ref(0);
const pdfDocs = ref({}); // { docId: PDFDocumentProxy }
const pdfPages = ref({}); // { docId: totalPages }
const currentPages = ref({}); // { docId: currentPageNumber }
const zoomLevels = ref({}); // { docId: scale }
const renderScales = ref({}); // { docId: actualRenderScale }
const qrPositions = ref({}); // { docId: { x: %, y: %, page: number } }
const isSubmitting = ref(false);

const getQrVisualSize = (docId) => {
    // 30mm physical size. 1 inch = 25.4mm = 72 PDF points.
    const physicalPts = (30 / 25.4) * 72; 
    const scale = renderScales.value[docId] || 1;
    return physicalPts * scale;
};

const renderPage = async (docId, pageNumber) => {
    try {
        const pdf = pdfDocs.value[docId];
        if (!pdf) return;

        const page = await pdf.getPage(pageNumber);
        
        // Base scale and zoom factor
        const baseScale = 1.0;
        const viewport = page.getViewport({ scale: baseScale });
        
        const canvas = document.getElementById(`pdf-canvas-${docId}`);
        if (!canvas) return;
        
        const context = canvas.getContext('2d');
        const container = canvas.parentElement;
        const scrollArea = container?.parentElement;
        
        // Ensure container exists
        if (!container || !scrollArea) return;

        const currentZoom = zoomLevels.value[docId] || 1.0;
        
        // Calculate a responsive base scale based on the scroll area width, minus some padding
        const targetWidth = scrollArea.clientWidth - 64; // subtract padding (p-8 = 32px * 2)
        const renderScale = (targetWidth / viewport.width) * currentZoom;
        renderScales.value[docId] = renderScale;
        const scaledViewport = page.getViewport({ scale: renderScale });

        canvas.height = scaledViewport.height;
        canvas.width = scaledViewport.width;

        const renderContext = {
            canvasContext: context,
            viewport: scaledViewport,
        };

        await page.render(renderContext).promise;

    } catch (error) {
        console.error('Error rendering page:', error);
    }
};

const loadPdf = async (url, docId) => {
    try {
        const loadingTask = window.pdfjsLib.getDocument(url);
        const pdf = await loadingTask.promise;
        
        pdfDocs.value[docId] = markRaw(pdf);
        pdfPages.value[docId] = pdf.numPages;
        currentPages.value[docId] = 1;
        zoomLevels.value[docId] = 1.0; // 1.0 = fit to width
        
        await renderPage(docId, 1);
        
        // Initialize position to bottom right if not set
        if (!qrPositions.value[docId]) {
            qrPositions.value[docId] = {
                x: 80, // 80% from left
                y: 80, // 80% from top
                page: 1,
            };
        }
    } catch (error) {
        console.error('Error loading PDF:', error);
    }
};

const initPdfs = async () => {
    if (!window.pdfjsLib) {
        console.error("PDF.js not loaded");
        return;
    }
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.worker.min.js';

    for (let i = 0; i < props.project.documents.length; i++) {
        const doc = props.project.documents[i];
        const url = route('documents.download', doc.id);
        await loadPdf(url, doc.id);
    }
};

onMounted(() => {
    // Dynamically load PDF.js
    const script = document.createElement('script');
    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js';
    script.onload = () => {
        nextTick(() => {
            initPdfs();
        });
    };
    document.head.appendChild(script);
});

// Watch for tab changes to re-render the canvas properly (sometimes hidden canvases get cleared)
watch(currentDocIndex, (newIndex) => {
    const doc = props.project.documents[newIndex];
    if (doc && currentPages.value[doc.id]) {
        nextTick(() => {
            renderPage(doc.id, currentPages.value[doc.id]);
        });
    }
});

// Pagination Controls
const prevPage = (docId) => {
    if (currentPages.value[docId] > 1) {
        currentPages.value[docId]--;
        if (qrPositions.value[docId]) {
            qrPositions.value[docId].page = currentPages.value[docId];
        }
        renderPage(docId, currentPages.value[docId]);
    }
};

const nextPage = (docId) => {
    if (currentPages.value[docId] < pdfPages.value[docId]) {
        currentPages.value[docId]++;
        if (qrPositions.value[docId]) {
            qrPositions.value[docId].page = currentPages.value[docId];
        }
        renderPage(docId, currentPages.value[docId]);
    }
};

// Zoom Controls
const zoomIn = (docId) => {
    if (zoomLevels.value[docId] < 3.0) {
        zoomLevels.value[docId] += 0.2;
        renderPage(docId, currentPages.value[docId]);
    }
};

const zoomOut = (docId) => {
    if (zoomLevels.value[docId] > 0.4) {
        zoomLevels.value[docId] -= 0.2;
        renderPage(docId, currentPages.value[docId]);
    }
};

let dragOffsetX = 0;
let dragOffsetY = 0;

const onDragStart = (e, docId) => {
    e.dataTransfer.setData('text/plain', docId);
    
    // Calculate exactly where the user grabbed the QR code
    const rect = e.target.getBoundingClientRect();
    dragOffsetX = e.clientX - rect.left;
    dragOffsetY = e.clientY - rect.top;
};

const onDragOver = (e) => {
    e.preventDefault();
};

const onDrop = (e, docId) => {
    e.preventDefault();
    const container = document.getElementById(`pdf-container-${docId}`);
    const rect = container.getBoundingClientRect();
    
    const visualSize = getQrVisualSize(docId);
    
    let x = e.clientX - rect.left - dragOffsetX;
    let y = e.clientY - rect.top - dragOffsetY;
    
    x = Math.max(0, Math.min(x, rect.width - visualSize));
    y = Math.max(0, Math.min(y, rect.height - visualSize));
    
    const xPercent = (x / rect.width) * 100;
    const yPercent = (y / rect.height) * 100;
    
    // Record coordinates and the exact page it was dropped on
    qrPositions.value[docId] = { 
        x: xPercent, 
        y: yPercent, 
        page: currentPages.value[docId] 
    };
};

const submitApproval = () => {
    isSubmitting.value = true;
    
    form.stamps = props.project.documents.map(doc => ({
        document_id: doc.id,
        x: qrPositions.value[doc.id]?.x || 80,
        y: qrPositions.value[doc.id]?.y || 80,
        page: qrPositions.value[doc.id]?.page || 1, // Include the page number for backend
    }));

    form.post(route('reviews.approveStamp', props.project.id), {
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};
</script>

<template>
    <Head :title="'Digitally Sign Project ' + project.project_number" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-extrabold tracking-tight text-gray-900">
                        Digital Signature Placement
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Use the tools to zoom and turn pages. Drag and drop the QR code to sign each document.
                    </p>
                </div>
                <div>
                    <Link :href="route('projects.show', project.id)" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                        Cancel
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8 bg-gray-50 min-h-screen">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                
                <div v-if="project.documents.length === 0" class="bg-white p-12 text-center rounded-3xl shadow-sm border border-gray-100">
                    <p class="text-gray-500">No documents attached to this project. Cannot proceed with digital signature.</p>
                    <Link :href="route('projects.show', project.id)" class="mt-4 inline-block text-blue-600 hover:underline">Go back</Link>
                </div>

                <div v-else class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                    
                    <!-- Left Sidebar: Documents List & Note -->
                    <div class="lg:col-span-1 space-y-6">
                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <h4 class="text-lg font-bold text-gray-900">Documents</h4>
                                <p class="text-xs text-gray-500 mt-1">Select a document to place its signature.</p>
                            </div>
                            <div class="p-2">
                                <button v-for="(doc, index) in project.documents" :key="doc.id" 
                                    @click="currentDocIndex = index"
                                    class="w-full text-left p-3 rounded-xl mb-1 transition-colors flex items-center justify-between"
                                    :class="currentDocIndex === index ? 'bg-blue-50 text-blue-700 font-medium border border-blue-200' : 'hover:bg-gray-50 text-gray-600 border border-transparent'">
                                    <span class="truncate pr-2">{{ doc.file_name }}</span>
                                    <svg v-if="qrPositions[doc.id]" class="w-4 h-4 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </button>
                            </div>
                        </div>

                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                            <div class="p-6">
                                <label class="block text-sm font-bold text-gray-900 mb-2">Approval Note (Optional)</label>
                                <textarea v-model="form.note" rows="3" class="w-full rounded-xl border-gray-300 shadow-sm focus:border-green-500 focus:ring-green-500 text-sm py-2.5 px-4" placeholder="Enter an approval note..."></textarea>
                                
                                <button @click="submitApproval" :disabled="isSubmitting" class="mt-4 w-full inline-flex justify-center items-center px-4 py-3 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors disabled:opacity-50">
                                    <svg v-if="isSubmitting" class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <svg v-else class="mr-2 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    {{ isSubmitting ? 'Stamping & Approving...' : 'Finalize Approval' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Right Main: PDF Viewer & Tools -->
                    <div class="lg:col-span-3">
                        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full min-h-[700px]">
                            
                            <!-- Toolbar -->
                            <div class="p-3 border-b border-gray-100 bg-white flex flex-wrap justify-between items-center gap-4">
                                <h4 class="font-bold text-gray-800 text-sm truncate max-w-[200px]" :title="project.documents[currentDocIndex]?.file_name">
                                    {{ project.documents[currentDocIndex]?.file_name }}
                                </h4>
                                
                                <div v-if="project.documents[currentDocIndex]" class="flex items-center space-x-6">
                                    
                                    <!-- Zoom Controls -->
                                    <div class="flex items-center bg-gray-100 rounded-lg p-1">
                                        <button @click="zoomOut(project.documents[currentDocIndex].id)" class="p-1 text-gray-600 hover:text-gray-900 hover:bg-gray-200 rounded" title="Zoom Out">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM13 10H7"></path></svg>
                                        </button>
                                        <span class="px-3 text-xs font-medium text-gray-600 w-16 text-center">{{ Math.round((zoomLevels[project.documents[currentDocIndex].id] || 1) * 100) }}%</span>
                                        <button @click="zoomIn(project.documents[currentDocIndex].id)" class="p-1 text-gray-600 hover:text-gray-900 hover:bg-gray-200 rounded" title="Zoom In">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path></svg>
                                        </button>
                                    </div>
                                    
                                    <!-- Pagination Controls -->
                                    <div class="flex items-center space-x-3">
                                        <button @click="prevPage(project.documents[currentDocIndex].id)" :disabled="currentPages[project.documents[currentDocIndex].id] <= 1" class="p-1.5 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-30 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                        </button>
                                        <span class="text-sm font-medium text-gray-700 w-16 text-center">
                                            Page {{ currentPages[project.documents[currentDocIndex].id] || 1 }} / {{ pdfPages[project.documents[currentDocIndex].id] || 1 }}
                                        </span>
                                        <button @click="nextPage(project.documents[currentDocIndex].id)" :disabled="currentPages[project.documents[currentDocIndex].id] >= pdfPages[project.documents[currentDocIndex].id]" class="p-1.5 rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 disabled:opacity-30 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </button>
                                    </div>
                                    
                                </div>
                            </div>
                            
                            <!-- PDF Canvas Area -->
                            <div class="p-8 bg-gray-200 overflow-auto flex-1 flex justify-center items-start relative custom-scrollbar">
                                
                                <div v-for="(doc, index) in project.documents" :key="doc.id" 
                                     v-show="currentDocIndex === index"
                                     :id="`pdf-container-${doc.id}`"
                                     class="relative shadow-xl bg-white pdf-container mb-10 inline-block mx-auto"
                                     @dragover="onDragOver"
                                     @drop="e => onDrop(e, doc.id)">
                                    
                                    <canvas :id="`pdf-canvas-${doc.id}`" class="block"></canvas>
                                    
                                    <!-- Draggable QR Overlay (Only show if placed on THIS page) -->
                                    <div v-if="qrPositions[doc.id] && qrPositions[doc.id].page === currentPages[doc.id]"
                                         draggable="true"
                                         @dragstart="e => onDragStart(e, doc.id)"
                                         class="absolute border-2 border-green-500 bg-white/80 cursor-move flex items-center justify-center shadow-lg qr-overlay"
                                         :style="{
                                             width: `${getQrVisualSize(doc.id)}px`,
                                             height: `${getQrVisualSize(doc.id)}px`,
                                             left: `calc(${qrPositions[doc.id].x}%)`,
                                             top: `calc(${qrPositions[doc.id].y}%)`
                                         }"
                                         title="Drag to position digital signature">
                                        <div class="text-center p-1">
                                            <svg class="w-10 h-10 mx-auto text-gray-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                            <span class="text-[10px] font-bold text-green-600 block mt-1">DRAG ME</span>
                                        </div>
                                    </div>

                                </div>

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

<style scoped>
.pdf-container {
    max-width: 100%;
}
.qr-overlay {
    transition: transform 0.1s ease;
}
.qr-overlay:hover {
    transform: scale(1.05);
    background-color: white;
}

/* Custom Scrollbar for PDF Viewer */
.custom-scrollbar::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #e5e7eb; 
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #9ca3af; 
    border-radius: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #6b7280; 
}
</style>
