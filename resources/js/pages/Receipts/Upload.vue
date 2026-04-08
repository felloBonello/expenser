<script setup lang="ts">
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import StoreReceipt from '@/actions/App/Http/Controllers/ReceiptController';
import { computed, ref } from 'vue';

interface Receipt {
    id: number;
    image_path: string;
    parsed_data: Record<string, unknown>;
}

interface Job {
    id: number;
    name: string;
    receipts: Receipt[];
}

const props = defineProps<{
    job?: Job;
    receipts?: Receipt[];
}>();

const form = useForm({
    job_id: props.job?.id || null,
    images: [] as File[],
});

const deletingReceiptId = ref<number | null>(null);
const expandedReceiptId = ref<number | null>(null);

const toggleReceiptExpand = (receiptId: number) => {
    if (expandedReceiptId.value === receiptId) {
        expandedReceiptId.value = null;
    } else {
        expandedReceiptId.value = receiptId;
    }
};

const isEditingJob = computed(() => !!props.job?.id);

const imagePreviews = ref<string[]>([]);

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const files = Array.from(target.files || []);

    if (files.length > 0) {
        form.images = files;
        imagePreviews.value = [];

        files.forEach((file) => {
            const reader = new FileReader();
            reader.onload = (e) => {
                imagePreviews.value.push(e.target?.result as string);
            };
            reader.readAsDataURL(file);
        });
    }
};

const handleSubmit = () => {
    form.submit(StoreReceipt(), {
        preserveScroll: true,
    });
};

const hasResult = computed(() => props.receipts !== undefined && props.receipts.length > 0);

const fillFormCommand = computed(() => {
    if (!props.job?.id) return '';
    return `php artisan expense:fill-form ${props.job.id}`;
});

const copyCommand = async () => {
    if (!fillFormCommand.value) return;

    try {
        await navigator.clipboard.writeText(fillFormCommand.value);
        alert('Command copied to clipboard!');
    } catch (err) {
        alert('Failed to copy command');
    }
};

const deleteReceipt = (receiptId: number) => {
    if (confirm('Are you sure you want to delete this receipt? This action cannot be undone.')) {
        deletingReceiptId.value = receiptId;
        router.delete(`/receipts/${receiptId}`, {
            preserveScroll: true,
            onFinish: () => {
                deletingReceiptId.value = null;
            },
        });
    }
};

const getImageUrl = (imagePath: string) => {
    return `/storage/${imagePath}`;
};
</script>

<template>
    <Head :title="isEditingJob ? `Edit Job: ${job?.name}` : 'Upload Receipts'">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div class="min-h-screen bg-[#FDFDFC] p-6 text-[#1b1b18] lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <div class="mx-auto max-w-7xl">
            <div class="mb-8">
                <div class="mb-4">
                    <Link
                        href="/jobs"
                        class="inline-flex items-center gap-2 text-sm text-[#706f6c] hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Back to Jobs
                    </Link>
                </div>
                <h1 class="text-3xl font-semibold">
                    {{ isEditingJob ? job?.name : 'Receipt Scanner' }}
                </h1>
                <p class="mt-2 text-[#706f6c] dark:text-[#A1A09A]">
                    {{
                        isEditingJob
                            ? `${receipts?.length || 0} receipt${receipts?.length !== 1 ? 's' : ''} in this job`
                            : "Upload receipt images and we'll extract the details for you."
                    }}
                </p>
            </div>

            <div class="flex flex-col gap-6">
                <!-- Results Section -->
                <div
                    class="rounded-lg bg-white p-6 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <h2 class="mb-4 text-lg font-medium">Extracted Data</h2>

                    <!-- Auto-fill Form Button for entire job -->
                    <div v-if="job?.id" class="my-4 rounded-lg border-2 border-[#f53003] bg-[#fff2f2] p-4 dark:border-[#FF4433] dark:bg-[#1D0002]">
                        <div class="mb-2 flex items-center gap-2">
                            <svg class="h-5 w-5 text-[#f53003] dark:text-[#FF4433]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                            <h3 class="font-medium text-[#f53003] dark:text-[#FF4433]">Auto-Fill Google Forms</h3>
                        </div>
                        <p class="mb-3 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                            Run this command to automatically fill {{ receipts.length }} expense form{{ receipts.length > 1 ? 's' : '' }} in separate
                            tabs:
                        </p>
                        <div class="flex gap-2">
                            <code class="flex-1 overflow-x-auto rounded bg-[#1b1b18] px-3 py-2 font-mono text-sm text-white dark:bg-black">
                                {{ fillFormCommand }}
                            </code>
                            <button
                                @click="copyCommand"
                                type="button"
                                class="rounded-lg border border-[#f53003] bg-white px-4 py-2 text-sm font-medium text-[#f53003] transition-colors hover:bg-[#fff2f2] dark:border-[#FF4433] dark:bg-[#161615] dark:text-[#FF4433] dark:hover:bg-[#1D0002]"
                            >
                                Copy
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-[#706f6c] dark:text-[#A1A09A]">
                            Each receipt will be processed sequentially. Receipt images will be copied to your Desktop for easy manual upload.
                        </p>
                    </div>

                    <div v-if="!hasResult" class="text-center text-[#706f6c] dark:text-[#A1A09A]">
                        <svg class="mx-auto mb-3 h-12 w-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            />
                        </svg>
                        <p class="text-sm">Upload a receipt to see the extracted data</p>
                    </div>

                    <div v-else class="space-y-4">
                        <!-- Display results for each receipt in the job -->
                        <div v-if="receipts && receipts.length > 0">
                            <div class="space-y-4">
                                <div
                                    v-for="(receipt, index) in receipts"
                                    :key="receipt.id"
                                    class="overflow-hidden rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A]"
                                    :class="{ 'opacity-50': deletingReceiptId === receipt.id }"
                                >
                                    <!-- Header -->
                                    <div
                                        class="flex items-center justify-between border-b border-[#e3e3e0] bg-[#FDFDFC] px-4 py-3 dark:border-[#3E3E3A] dark:bg-[#0a0a0a]"
                                    >
                                        <div class="font-medium">Receipt #{{ index + 1 }}</div>
                                        <button
                                            v-if="isEditingJob"
                                            @click.stop="deleteReceipt(receipt.id)"
                                            :disabled="deletingReceiptId === receipt.id"
                                            class="inline-flex items-center gap-1 rounded-lg border border-red-600 bg-white px-3 py-1.5 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-[#161615] dark:hover:bg-red-950"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                />
                                            </svg>
                                            {{ deletingReceiptId === receipt.id ? 'Deleting...' : 'Delete' }}
                                        </button>
                                    </div>

                                    <!-- Main Content: Two-column layout -->
                                    <div
                                        @click="toggleReceiptExpand(receipt.id)"
                                        class="cursor-pointer p-4 transition-colors hover:bg-[#FDFDFC] dark:hover:bg-[#0f0f0f]"
                                    >
                                        <div class="flex justify-between">
                                            <!-- Left: Details -->
                                            <div class="space-y-3">
                                                <div v-if="receipt.parsed_data.vendor">
                                                    <div class="text-xs font-medium text-[#706f6c] uppercase dark:text-[#A1A09A]">Vendor</div>
                                                    <div class="mt-1 font-medium">{{ receipt.parsed_data.vendor }}</div>
                                                </div>

                                                <div v-if="receipt.parsed_data.date">
                                                    <div class="text-xs font-medium text-[#706f6c] uppercase dark:text-[#A1A09A]">Date</div>
                                                    <div class="mt-1">{{ receipt.parsed_data.date }}</div>
                                                </div>

                                                <div v-if="receipt.parsed_data.total">
                                                    <div class="text-xs font-medium text-[#706f6c] uppercase dark:text-[#A1A09A]">Total</div>
                                                    <div class="mt-1 text-xl font-semibold">${{ Number(receipt.parsed_data.total).toFixed(2) }}</div>
                                                </div>
                                            </div>

                                            <!-- Right: Image -->
                                            <div class="flex items-start">
                                                <img
                                                    :src="getImageUrl(receipt.image_path)"
                                                    :alt="`Receipt from ${receipt.parsed_data.vendor || 'vendor'}`"
                                                    class="h-48 w-32 rounded-lg border border-[#e3e3e0] object-cover dark:border-[#3E3E3A]"
                                                />
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Expanded Content: Full Image + Raw JSON -->
                                    <div
                                        v-if="expandedReceiptId === receipt.id"
                                        class="flex gap-4 border-t border-[#e3e3e0] bg-[#FDFDFC] p-4 dark:border-[#3E3E3A] dark:bg-[#0a0a0a]"
                                        @click.stop
                                    >
                                        <!-- Raw JSON -->
                                        <div class="flex-1">
                                            <div class="mb-2 text-xs font-medium text-[#706f6c] uppercase dark:text-[#A1A09A]">Raw JSON</div>
                                            <pre class="overflow-auto rounded-lg bg-white p-4 text-xs dark:bg-[#161615]">{{
                                                JSON.stringify(receipt.parsed_data, null, 2)
                                            }}</pre>
                                        </div>

                                        <!-- Full Size Image -->
                                        <div>
                                            <div class="mb-2 text-xs font-medium text-[#706f6c] uppercase dark:text-[#A1A09A]">Full Image</div>
                                            <img
                                                :src="getImageUrl(receipt.image_path)"
                                                :alt="`Receipt from ${receipt.parsed_data.vendor || 'vendor'}`"
                                                class="w-full max-w-2xl rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A]"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload Section -->
                <div
                    class="rounded-lg bg-white p-6 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <h2 class="mb-4 text-lg font-medium">
                        {{ isEditingJob ? 'Add More Receipts' : 'Upload Receipts' }}
                    </h2>

                    <form @submit.prevent="handleSubmit">
                        <div class="mb-4">
                            <label
                                class="mb-2 block cursor-pointer rounded-lg border-2 border-dashed border-[#e3e3e0] bg-[#FDFDFC] p-8 text-center transition-colors hover:border-[#f53003] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:hover:border-[#FF4433]"
                            >
                                <input type="file" accept="image/*" multiple class="hidden" @change="handleFileChange" />
                                <svg
                                    class="mx-auto mb-3 h-12 w-12 text-[#706f6c] dark:text-[#A1A09A]"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"
                                    />
                                </svg>
                                <span class="text-sm font-medium">Click to upload receipt images</span>
                                <span class="mt-1 block text-xs text-[#706f6c] dark:text-[#A1A09A]"
                                    >Select one or more images (JPEG, PNG, or WebP - Max 10MB each)</span
                                >
                            </label>

                            <div v-if="form.errors.images" class="mt-2 text-sm text-red-600 dark:text-red-400">
                                {{ form.errors.images }}
                            </div>
                        </div>

                        <!-- Image Previews -->
                        <div v-if="imagePreviews.length > 0" class="mb-4">
                            <div class="mb-2 text-sm font-medium">
                                {{ imagePreviews.length }} image{{ imagePreviews.length > 1 ? 's' : '' }} selected
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <img
                                    v-for="(preview, index) in imagePreviews"
                                    :key="index"
                                    :src="preview"
                                    :alt="`Receipt preview ${index + 1}`"
                                    class="w-full rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A]"
                                />
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.images.length === 0 || form.processing"
                            class="w-full rounded-lg border border-black bg-[#1b1b18] px-5 py-2.5 text-sm leading-normal font-medium text-white transition-colors hover:bg-black disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:border-white dark:hover:bg-white"
                        >
                            <span v-if="form.processing">Processing {{ form.images.length }} receipt{{ form.images.length > 1 ? 's' : '' }}...</span>
                            <span v-else
                                >Scan {{ form.images.length > 0 ? form.images.length : '' }} Receipt{{ form.images.length > 1 ? 's' : '' }}</span
                            >
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
