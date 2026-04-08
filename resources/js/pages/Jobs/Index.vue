<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Job {
    id: number;
    name: string;
    created_at: string;
    receipts_count: number;
    total_amount: number;
    receipts_preview: Array<{
        vendor: string;
        date: string | null;
    }>;
}

defineProps<{
    jobs: Job[];
}>();
</script>

<template>
    <Head title="Expense Jobs">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div
        class="min-h-screen bg-[#FDFDFC] p-6 text-[#1b1b18] lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div class="mx-auto max-w-7xl">
            <div class="mb-8 flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-semibold">Expense Jobs</h1>
                    <p class="mt-2 text-[#706f6c] dark:text-[#A1A09A]">
                        View and manage your receipt batches.
                    </p>
                </div>
                <Link
                    href="/receipts/upload"
                    class="rounded-lg border border-black bg-[#1b1b18] px-5 py-2.5 text-sm font-medium leading-normal text-white transition-colors hover:bg-black dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:border-white dark:hover:bg-white"
                >
                    Create Job
                </Link>
            </div>

            <div v-if="jobs.length === 0" class="text-center py-12">
                <svg
                    class="mx-auto mb-4 h-16 w-16 text-[#706f6c] dark:text-[#A1A09A]"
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
                <p class="text-lg text-[#706f6c] dark:text-[#A1A09A]">No expense jobs yet</p>
                <p class="mt-2 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                    Upload your first batch of receipts to get started
                </p>
            </div>

            <div v-else class="space-y-4">
                <Link
                    v-for="job in jobs"
                    :key="job.id"
                    :href="`/jobs/${job.id}/edit`"
                    class="block rounded-lg bg-white p-6 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] transition-all hover:shadow-[inset_0px_0px_0px_2px_rgba(245,48,3,0.3)] dark:bg-[#161615] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] dark:hover:shadow-[inset_0px_0px_0px_2px_rgba(255,68,51,0.3)]"
                >
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center gap-3">
                                <h2 class="text-lg font-semibold">{{ job.name }}</h2>
                                <span
                                    class="rounded-full bg-[#f53003] bg-opacity-10 px-3 py-1 text-xs font-medium text-[#f53003] dark:bg-[#FF4433] dark:bg-opacity-10 dark:text-[#FF4433]"
                                >
                                    {{ job.receipts_count }} receipt{{ job.receipts_count !== 1 ? 's' : '' }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-[#706f6c] dark:text-[#A1A09A]">
                                {{ job.created_at }}
                            </p>

                            <div v-if="job.receipts_preview.length > 0" class="mt-4 space-y-2">
                                <div
                                    v-for="(receipt, index) in job.receipts_preview"
                                    :key="index"
                                    class="flex items-center gap-2 text-sm"
                                >
                                    <svg
                                        class="h-4 w-4 text-[#706f6c] dark:text-[#A1A09A]"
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
                                    <span class="font-medium">{{ receipt.vendor }}</span>
                                    <span v-if="receipt.date" class="text-[#706f6c] dark:text-[#A1A09A]">
                                        • {{ receipt.date }}
                                    </span>
                                </div>
                                <p
                                    v-if="job.receipts_count > 3"
                                    class="text-sm text-[#706f6c] dark:text-[#A1A09A]"
                                >
                                    + {{ job.receipts_count - 3 }} more
                                </p>
                            </div>
                        </div>

                        <div class="text-right">
                            <div class="text-2xl font-semibold">
                                ${{ Number(job.total_amount).toFixed(2) }}
                            </div>
                            <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">Total</p>
                        </div>
                    </div>
                </Link>
            </div>
        </div>
    </div>
</template>
