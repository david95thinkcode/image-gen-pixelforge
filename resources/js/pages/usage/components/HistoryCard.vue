<template>
    <li
        class="overflow-hidden rounded-xl border border-neutral-200 bg-white dark:border-neutral-800 dark:bg-neutral-900"
    >
        <button
            type="button"
            class="group block w-full cursor-pointer text-left transition hover:bg-neutral-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-neutral-500 dark:hover:bg-neutral-800/50"
            :aria-label="`View generation details for ${item.title}`"
            @click="emit('select', item)"
        >
            <article class="flex min-w-0 gap-4 p-4">
                <div
                    class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-lg bg-neutral-100 text-center text-xs text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400"
                >
                    <img
                        v-if="item.image_url"
                        :src="item.image_url"
                        :alt="item.title"
                        class="size-full object-cover transition duration-300 group-hover:scale-105"
                    />
                    <StatusIndicator
                        v-else
                        :status="item.status"
                        style-name="classic"
                    />
                </div>

                <div class="min-w-0 flex-1">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <StatusIndicator
                            :status="item.status"
                            style-name="classic"
                        />
                        <time
                            class="text-xs text-neutral-500 dark:text-neutral-400"
                        >
                            {{ formatDate(item.time) }}
                        </time>
                    </div>

                    <p
                        class="mt-3 line-clamp-2 text-sm font-medium text-neutral-900 dark:text-neutral-100"
                    >
                        {{ item.title }}
                    </p>

                    <dl class="mt-3 grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <dt class="text-neutral-500 dark:text-neutral-400">
                                Estimated cost
                            </dt>
                            <dd class="mt-0.5 font-medium">
                                {{ formatCost(item.estimated_cost) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-neutral-500 dark:text-neutral-400">
                                Actual cost
                            </dt>
                            <dd class="mt-0.5 font-medium">
                                {{
                                    item.actual_cost === null
                                        ? '--'
                                        : formatCost(item.actual_cost)
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </article>
        </button>

        <div
            class="border-t border-neutral-200 px-4 py-2.5 dark:border-neutral-800"
        >
            <button
                type="button"
                class="text-xs font-medium text-neutral-600 underline underline-offset-2 hover:text-neutral-950 disabled:opacity-50 dark:text-neutral-300 dark:hover:text-white"
                :disabled="isLoadingDetails"
                @click="toggleDetails"
            >
                {{
                    isLoadingDetails
                        ? 'Loading usage...'
                        : isDetailsOpen
                          ? 'Hide usage details'
                          : 'Usage details'
                }}
            </button>
        </div>

        <div
            v-if="isDetailsOpen"
            class="border-t border-neutral-200 px-4 py-3 dark:border-neutral-800"
        >
            <p
                v-if="isLoadingDetails"
                class="text-xs text-neutral-500 dark:text-neutral-400"
                role="status"
            >
                Loading usage details...
            </p>
            <p
                v-else-if="detailsError"
                class="text-xs text-red-600 dark:text-red-400"
                role="alert"
            >
                {{ detailsError }}
            </p>
            <dl
                v-else-if="details?.usage"
                class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4"
            >
                <div v-for="token in usageTokens" :key="token.key">
                    <dt class="text-neutral-500 dark:text-neutral-400">
                        {{ token.label }}
                    </dt>
                    <dd class="mt-0.5 font-medium">
                        {{ details.usage[token.key] ?? '--' }}
                    </dd>
                </div>
            </dl>
            <p v-else class="text-xs text-neutral-500 dark:text-neutral-400">
                Usage details are not available yet.
            </p>
        </div>
    </li>
</template>

<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { onUnmounted, ref, watch } from 'vue';
import type {
    HistoryDetails,
    HistoryDetailsResponse,
    HistoryItem,
    Usage,
} from '../types';
import StatusIndicator from '@/components/StatusIndicator.vue';

const props = defineProps<{
    item: HistoryItem;
}>();
const emit = defineEmits<{
    select: [item: HistoryItem];
}>();

const detailsRequest = useHttp<Record<string, never>, HistoryDetailsResponse>(
    {},
);
const details = ref<HistoryDetails | null>(null);
const isDetailsOpen = ref(false);
const isLoadingDetails = ref(false);
const detailsError = ref<string | null>(null);
let detailsRequestId = 0;

const usageTokens: { key: keyof Usage; label: string }[] = [
    { key: 'input_text_tokens', label: 'Text input' },
    { key: 'input_image_tokens', label: 'Image input' },
    { key: 'output_tokens', label: 'Output' },
    { key: 'reasoning_tokens', label: 'Reasoning' },
];

watch(
    () => [props.item.status, props.item.updated_at, props.item.actual_cost],
    () => {
        if (isDetailsOpen.value) {
            void loadDetails();
        }
    },
);

onUnmounted(() => {
    detailsRequestId++;
});

async function toggleDetails(): Promise<void> {
    if (isDetailsOpen.value) {
        detailsRequestId++;
        isDetailsOpen.value = false;
        details.value = null;
        detailsError.value = null;
        isLoadingDetails.value = false;
        return;
    }

    isDetailsOpen.value = true;
    await loadDetails();
}

async function loadDetails(): Promise<void> {
    const requestId = ++detailsRequestId;
    isLoadingDetails.value = true;
    detailsError.value = null;

    try {
        const response = await detailsRequest.get(
            `/api/v1/usage/history/${encodeURIComponent(props.item.id)}`,
        );

        if (requestId !== detailsRequestId) {
            return;
        }

        if (!response) {
            detailsError.value =
                'Could not load usage details. Please try again.';
            return;
        }

        details.value = response.data;
    } catch {
        if (requestId === detailsRequestId) {
            detailsError.value =
                'Could not load usage details. Please try again.';
        }
    } finally {
        if (requestId === detailsRequestId) {
            isLoadingDetails.value = false;
        }
    }
}

function formatCost(cost: number): string {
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
</script>
