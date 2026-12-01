<template>
    <Dialog v-if="item" :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[90vh] gap-0 overflow-y-auto p-0 sm:max-w-6xl sm:rounded-2xl"
            close-button-class="grid size-9 cursor-pointer place-items-center rounded-full bg-red-600 text-white shadow-lg shadow-red-600/30 transition-colors hover:bg-red-700 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-600"
        >
            <div
                class="grid min-h-0 md:grid-cols-[minmax(0,1.35fr)_minmax(18rem,0.8fr)]"
            >
                <div
                    class="flex min-h-64 items-center justify-center bg-neutral-100 p-4 sm:min-h-80 sm:p-8 dark:bg-neutral-950"
                >
                    <img
                        v-if="item.image_url"
                        :src="item.image_url"
                        :alt="item.title"
                        class="max-h-[70vh] max-w-full rounded-lg object-contain shadow-xl"
                    />
                    <div
                        v-else
                        class="flex min-h-56 w-full max-w-md flex-col items-center justify-center rounded-xl border border-dashed border-neutral-300 bg-white/70 px-6 text-center dark:border-neutral-700 dark:bg-neutral-900/70"
                    >
                        <span
                            class="mb-3 grid size-12 place-items-center rounded-full bg-neutral-100 text-neutral-500 dark:bg-neutral-800 dark:text-neutral-300"
                            aria-hidden="true"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                class="size-6"
                            >
                                <rect
                                    x="3"
                                    y="3"
                                    width="18"
                                    height="18"
                                    rx="2"
                                />
                                <circle cx="8.5" cy="8.5" r="1.5" />
                                <path d="m21 15-5-5L5 21" />
                            </svg>
                        </span>
                        <p class="font-medium">
                            {{
                                isFailedStatus(item.status)
                                    ? 'Image generation failed'
                                    : 'Your image is on its way'
                            }}
                        </p>
                        <p
                            class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
                        >
                            {{
                                isFailedStatus(item.status)
                                    ? 'This generation did not produce an image.'
                                    : 'The preview will appear here when generation is complete.'
                            }}
                        </p>
                    </div>
                </div>

                <section class="flex min-w-0 flex-col gap-6 p-5 sm:p-7">
                    <DialogHeader class="gap-3 pr-7 text-left">
                        <StatusIndicator
                            :status="item.status"
                            style-name="classic"
                        />
                        <DialogTitle class="text-xl leading-snug">
                            Generation details
                        </DialogTitle>
                        <DialogDescription>
                            Review the prompt, image settings, and cost for this
                            image.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="min-w-0">
                        <div class="flex items-center justify-between gap-3">
                            <h3
                                class="text-xs font-semibold tracking-wide text-neutral-500 uppercase dark:text-neutral-400"
                            >
                                Prompt
                            </h3>
                            <button
                                type="button"
                                class="shrink-0 rounded-md px-2.5 py-1.5 text-xs font-medium text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-950 focus-visible:outline-2 focus-visible:outline-neutral-500 dark:text-neutral-300 dark:hover:bg-neutral-800 dark:hover:text-white"
                                @click="copy(item.title)"
                            >
                                {{ copied ? 'Copied' : 'Copy prompt' }}
                            </button>
                        </div>
                        <p
                            class="mt-2 max-h-40 overflow-y-auto rounded-xl border border-neutral-200 bg-neutral-50 p-3.5 text-sm leading-relaxed break-words whitespace-pre-wrap text-neutral-700 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-200"
                        >
                            {{ item.title }}
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-3">
                        <div
                            class="rounded-xl border border-neutral-200 p-3.5 dark:border-neutral-800"
                        >
                            <dt
                                class="text-xs text-neutral-500 dark:text-neutral-400"
                            >
                                Image size
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold">
                                {{ item.size.replace('x', ' × ') }} px
                            </dd>
                        </div>
                        <div
                            class="rounded-xl border border-neutral-200 p-3.5 dark:border-neutral-800"
                        >
                            <dt
                                class="text-xs text-neutral-500 dark:text-neutral-400"
                            >
                                Quality
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold capitalize">
                                {{ item.quality }}
                            </dd>
                        </div>
                        <div
                            class="rounded-xl border border-neutral-200 p-3.5 dark:border-neutral-800"
                        >
                            <dt
                                class="text-xs text-neutral-500 dark:text-neutral-400"
                            >
                                Estimated cost
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold">
                                {{ formatCost(item.estimated_cost) }}
                            </dd>
                        </div>
                        <div
                            class="rounded-xl border border-neutral-200 p-3.5 dark:border-neutral-800"
                        >
                            <dt
                                class="text-xs text-neutral-500 dark:text-neutral-400"
                            >
                                Actual cost
                            </dt>
                            <dd class="mt-1.5 text-sm font-semibold">
                                {{ formatCost(item.actual_cost) }}
                            </dd>
                        </div>
                    </dl>

                    <section
                        class="rounded-xl border border-neutral-200 p-4 dark:border-neutral-800"
                        aria-labelledby="token-usage-heading"
                    >
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-2"
                        >
                            <h3
                                id="token-usage-heading"
                                class="text-sm font-semibold"
                            >
                                Token usage
                            </h3>
                            <span
                                class="text-xs text-neutral-500 dark:text-neutral-400"
                            >
                                Per generation
                            </span>
                        </div>
                        <p
                            v-if="isLoadingUsage"
                            class="mt-3 text-sm text-neutral-500 dark:text-neutral-400"
                            role="status"
                        >
                            Loading token usage...
                        </p>
                        <p
                            v-else-if="usageError"
                            class="mt-3 text-sm text-red-600 dark:text-red-400"
                            role="alert"
                        >
                            {{ usageError }}
                        </p>
                        <dl
                            v-else-if="usage"
                            class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3"
                        >
                            <div v-for="token in usageTokens" :key="token.key">
                                <dt
                                    class="text-xs text-neutral-500 dark:text-neutral-400"
                                >
                                    {{ token.label }}
                                </dt>
                                <dd class="mt-1 text-sm font-semibold">
                                    {{ formatTokenCount(usage[token.key]) }}
                                </dd>
                            </div>
                        </dl>
                        <p
                            v-else
                            class="mt-3 text-sm text-neutral-500 dark:text-neutral-400"
                        >
                            Token usage is not available for this generation.
                        </p>
                    </section>

                    <div
                        class="mt-auto border-t border-neutral-200 pt-4 dark:border-neutral-800"
                    >
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt
                                    class="text-xs text-neutral-500 dark:text-neutral-400"
                                >
                                    Generated
                                </dt>
                                <dd
                                    class="mt-1 text-neutral-700 dark:text-neutral-200"
                                >
                                    <time>{{ formatDate(item.time) }}</time>
                                </dd>
                            </div>
                            <div v-if="item.updated_at">
                                <dt
                                    class="text-xs text-neutral-500 dark:text-neutral-400"
                                >
                                    Last updated
                                </dt>
                                <dd
                                    class="mt-1 text-neutral-700 dark:text-neutral-200"
                                >
                                    <time>{{
                                        formatDate(item.updated_at)
                                    }}</time>
                                </dd>
                            </div>
                            <div class="col-span-2 min-w-0">
                                <dt
                                    class="text-xs text-neutral-500 dark:text-neutral-400"
                                >
                                    Generation ID
                                </dt>
                                <dd
                                    class="mt-1 font-mono text-xs break-all text-neutral-700 dark:text-neutral-200"
                                >
                                    {{ item.id }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </section>
            </div>
        </DialogContent>
    </Dialog>
</template>

<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { onUnmounted, ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import StatusIndicator from '@/components/StatusIndicator.vue';
import type { HistoryDetailsResponse, HistoryItem, Usage } from '../types';

const props = defineProps<{
    item: HistoryItem | null;
    open: boolean;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
}>();

const { copy, copied } = useClipboard();
const usageRequest = useHttp<Record<string, never>, HistoryDetailsResponse>({});
const usage = ref<Usage | null>(null);
const isLoadingUsage = ref(false);
const usageError = ref<string | null>(null);
const isDownloadingImage = ref(false);
const downloadError = ref<string | null>(null);
let usageRequestId = 0;

const usageTokens: { key: keyof Usage; label: string }[] = [
    { key: 'input_text_tokens', label: 'Text input' },
    { key: 'input_image_tokens', label: 'Image input' },
    { key: 'output_tokens', label: 'Output' },
    { key: 'reasoning_tokens', label: 'Reasoning' },
];

watch(
    () =>
        [
            props.open,
            props.item?.id,
            props.item?.status,
            props.item?.updated_at,
        ] as const,
    ([isOpen, itemId]) => {
        if (!isOpen || !itemId) {
            usageRequestId++;
            usage.value = null;
            usageError.value = null;
            isLoadingUsage.value = false;
            return;
        }

        void loadUsage(itemId);
    },
    { immediate: true },
);

onUnmounted(() => {
    usageRequestId++;
});

function isFailedStatus(status: string): boolean {
    return ['failed', 'failure', 'error'].includes(status.trim().toLowerCase());
}

function formatCost(cost: number | null): string {
    if (cost === null) {
        return 'Not available';
    }

    return cost.toLocaleString(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 6,
    });
}

function formatDate(time: string): string {
    const timestamp = Date.parse(time);

    return Number.isNaN(timestamp)
        ? time
        : new Date(timestamp).toLocaleString();
}

function formatTokenCount(count: number | undefined): string {
    return count === undefined ? '--' : count.toLocaleString();
}

function imageFileExtension(contentType: string): string {
    const mimeType = contentType.split(';', 1)[0]?.trim().toLowerCase();
    const extensions: Record<string, string> = {
        'image/avif': 'avif',
        'image/gif': 'gif',
        'image/jpeg': 'jpg',
        'image/png': 'png',
        'image/svg+xml': 'svg',
        'image/webp': 'webp',
    };

    return mimeType ? (extensions[mimeType] ?? 'img') : 'img';
}

async function downloadImage(): Promise<void> {
    const item = props.item;
    if (!item?.image_url) {
        return;
    }

    isDownloadingImage.value = true;
    downloadError.value = null;

    try {
        const response = await fetch(item.image_url, { credentials: 'omit' });
        if (!response.ok) {
            throw new Error('Image request failed.');
        }

        const imageBlob = await response.blob();
        if (imageBlob.size === 0) {
            throw new Error('Image response was empty.');
        }

        const downloadUrl = URL.createObjectURL(imageBlob);
        const downloadLink = document.createElement('a');
        downloadLink.href = downloadUrl;
        downloadLink.download = `pixelforge-generation-${item.id}.${imageFileExtension(imageBlob.type)}`;
        document.body.append(downloadLink);
        downloadLink.click();
        downloadLink.remove();
        window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
    } catch {
        downloadError.value = 'Could not download the image. Please try again.';
    } finally {
        isDownloadingImage.value = false;
    }
}

async function loadUsage(itemId: string): Promise<void> {
    const requestId = ++usageRequestId;
    usage.value = null;
    isLoadingUsage.value = true;
    usageError.value = null;

    try {
        const response = await usageRequest.get(
            `/api/v1/usage/history/${encodeURIComponent(itemId)}`,
        );

        if (requestId !== usageRequestId) {
            return;
        }

        if (!response) {
            usageError.value = 'Could not load token usage. Please try again.';
            return;
        }

        usage.value = response.data.usage;
    } catch {
        if (requestId === usageRequestId) {
            usageError.value = 'Could not load token usage. Please try again.';
        }
    } finally {
        if (requestId === usageRequestId) {
            isLoadingUsage.value = false;
        }
    }
}
</script>
