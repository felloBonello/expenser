<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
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
    images: [] as File[],
});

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
</script>

<template>
    <Head title="Upload Receipt">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div
        class="min-h-screen bg-[#FDFDFC] p-6 text-[#1b1b18] lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div class="mx-auto max-w-4xl">
            <div class="mb-8">
                <h1 class="text-3xl font-semibold">Receipt Scanner</h1>
                <p class="mt-2 text-[#706f6c] dark:text-[#A1A09A]">
                    Upload a receipt image and we'll extract the details for you.
                </p>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Upload Section -->
                <div
                    class="rounded-lg bg-white p-6 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <h2 class="mb-4 text-lg font-medium">Upload Receipt</h2>

                    <form @submit.prevent="handleSubmit">
                        <div class="mb-4">
                            <label
                                class="mb-2 block cursor-pointer rounded-lg border-2 border-dashed border-[#e3e3e0] bg-[#FDFDFC] p-8 text-center transition-colors hover:border-[#f53003] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:hover:border-[#FF4433]"
                            >
                                <input
                                    type="file"
                                    accept="image/*"
                                    multiple
                                    class="hidden"
                                    @change="handleFileChange"
                                />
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
                            class="w-full rounded-lg border border-black bg-[#1b1b18] px-5 py-2.5 text-sm font-medium leading-normal text-white transition-colors hover:bg-black disabled:cursor-not-allowed disabled:opacity-50 dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:border-white dark:hover:bg-white"
                        >
                            <span v-if="form.processing">Processing {{ form.images.length }} receipt{{ form.images.length > 1 ? 's' : '' }}...</span>
                            <span v-else>Scan {{ form.images.length > 0 ? form.images.length : '' }} Receipt{{ form.images.length > 1 ? 's' : '' }}</span>
                        </button>
                    </form>
                </div>

                <!-- Results Section -->
                <div
                    class="rounded-lg bg-white p-6 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:bg-[#161615] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <h2 class="mb-4 text-lg font-medium">Extracted Data</h2>

                    <div v-if="!hasResult" class="text-center text-[#706f6c] dark:text-[#A1A09A]">
                        <svg
                            class="mx-auto mb-3 h-12 w-12"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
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
                            <div class="mb-4 rounded-lg border border-[#f53003] bg-[#fff2f2] p-3 dark:border-[#FF4433] dark:bg-[#1D0002]">
                                <div class="text-sm font-medium text-[#f53003] dark:text-[#FF4433]">
                                    {{ receipts.length }} receipt{{ receipts.length > 1 ? 's' : '' }} processed successfully!
                                </div>
                            </div>

                            <!-- Display each receipt -->
                            <div class="space-y-4">
                                <div
                                    v-for="(receipt, index) in receipts"
                                    :key="receipt.id"
                                    class="rounded-lg border border-[#e3e3e0] p-4 dark:border-[#3E3E3A]"
                                >
                                    <div class="mb-3 border-b border-[#e3e3e0] pb-2 font-medium dark:border-[#3E3E3A]">
                                        Receipt #{{ index + 1 }}
                                    </div>

                                    <div class="space-y-3">
                                        <div
                                            v-if="receipt.parsed_data.vendor"
                                            class="rounded-lg border border-[#e3e3e0] p-3 dark:border-[#3E3E3A]"
                                        >
                                            <div class="text-xs font-medium uppercase text-[#706f6c] dark:text-[#A1A09A]">
                                                Vendor
                                            </div>
                                            <div class="mt-1 font-medium">{{ receipt.parsed_data.vendor }}</div>
                                        </div>

                                        <div
                                            v-if="receipt.parsed_data.date"
                                            class="rounded-lg border border-[#e3e3e0] p-3 dark:border-[#3E3E3A]"
                                        >
                                            <div class="text-xs font-medium uppercase text-[#706f6c] dark:text-[#A1A09A]">
                                                Date
                                            </div>
                                            <div class="mt-1">{{ receipt.parsed_data.date }}</div>
                                        </div>

                                        <div
                                            v-if="receipt.parsed_data.total"
                                            class="rounded-lg border border-[#e3e3e0] p-3 dark:border-[#3E3E3A]"
                                        >
                                            <div class="text-xs font-medium uppercase text-[#706f6c] dark:text-[#A1A09A]">
                                                Total
                                            </div>
                                            <div class="mt-1 text-xl font-semibold">
                                                ${{ Number(receipt.parsed_data.total).toFixed(2) }}
                                            </div>
                                        </div>

                                        <!-- Raw JSON for this receipt -->
                                        <details>
                                            <summary
                                                class="cursor-pointer text-sm font-medium text-[#706f6c] hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-[#EDEDEC]"
                                            >
                                                View Raw JSON
                                            </summary>
                                            <pre
                                                class="mt-2 overflow-auto rounded-lg bg-[#FDFDFC] p-4 text-xs dark:bg-[#0a0a0a]"
                                            >{{ JSON.stringify(receipt.parsed_data, null, 2) }}</pre>
                                        </details>
                                    </div>
                                </div>
                            </div>

                            <!-- Auto-fill Form Button for entire job -->
                            <div v-if="job?.id" class="mt-4 rounded-lg border-2 border-[#f53003] bg-[#fff2f2] p-4 dark:border-[#FF4433] dark:bg-[#1D0002]">
                                <div class="mb-2 flex items-center gap-2">
                                    <svg class="h-5 w-5 text-[#f53003] dark:text-[#FF4433]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                    <h3 class="font-medium text-[#f53003] dark:text-[#FF4433]">Auto-Fill Google Forms</h3>
                                </div>
                                <p class="mb-3 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                                    Run this command to automatically fill {{ receipts.length }} expense form{{ receipts.length > 1 ? 's' : '' }} in separate tabs:
                                </p>
                                <div class="flex gap-2">
                                    <code class="flex-1 overflow-x-auto rounded bg-[#1b1b18] px-3 py-2 text-sm font-mono text-white dark:bg-black">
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
                                    Each receipt will open in a separate tab. Receipt images will be copied to your Desktop for easy manual upload.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
