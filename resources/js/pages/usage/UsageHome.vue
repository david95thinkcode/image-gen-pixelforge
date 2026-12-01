<template>
    <main class="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-8">
        <header
            class="flex flex-wrap items-start justify-between gap-4 border-b border-neutral-200 pb-5 dark:border-neutral-800"
        >
            <div>
                <h1 class="text-2xl font-semibold">Generation history</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Review generation status, images, and costs.
                </p>
            </div>
            <button
                type="button"
                class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium transition hover:bg-neutral-100 disabled:opacity-50 dark:border-neutral-700 dark:hover:bg-neutral-900"
                :disabled="isLoading"
                @click="loadHistory()"
            >
                {{ isLoading ? 'Refreshing...' : 'Refresh' }}
            </button>
        </header>

        <p
            v-if="historyError"
            class="text-sm text-red-600 dark:text-red-400"
            role="alert"
        >
            {{ historyError }}
        </p>
        <p
            v-if="!historyError && isLoading && history.length === 0"
            class="text-sm text-neutral-500"
            role="status"
        >
            Loading generation history...
        </p>
        <p
            v-if="!historyError && !isLoading && history.length === 0"
            class="text-sm text-neutral-500 dark:text-neutral-400"
        >
            Your generations will appear here.
        </p>

        <ul v-if="history.length > 0" class="grid gap-4 lg:grid-cols-2">
            <HistoryCard
                v-for="item in history"
                :key="item.id"
                :item="item"
                @select="openHistoryItem"
            />
        </ul>

        <HistoryItemDetails
            :item="selectedHistoryItem"
            :open="isHistoryItemDetailsOpen"
            @update:open="isHistoryItemDetailsOpen = $event"
        />

        <nav
            v-if="historyPagination"
            class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-4 dark:border-neutral-800"
            aria-label="Generation history pagination"
        >
            <p class="text-sm text-neutral-500 dark:text-neutral-400">
                Showing {{ historyPagination.from ?? 0 }}-{{
                    historyPagination.to ?? 0
                }}
                of {{ historyPagination.total }}
            </p>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50 dark:border-neutral-700"
                    :disabled="isLoading || historyPagination.current_page <= 1"
                    @click="loadHistory(historyPagination.current_page - 1)"
                >
                    Previous
                </button>
                <button
                    v-for="page in visiblePageNumbers"
                    :key="page"
                    type="button"
                    class="min-w-9 rounded-md border px-3 py-1.5 text-sm disabled:cursor-default disabled:opacity-100"
                    :class="
                        page === historyPagination.current_page
                            ? 'border-neutral-950 bg-neutral-950 text-white dark:border-white dark:bg-white dark:text-neutral-950'
                            : 'border-neutral-300 hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-900'
                    "
                    :aria-current="
                        page === historyPagination.current_page
                            ? 'page'
                            : undefined
                    "
                    :disabled="
                        isLoading || page === historyPagination.current_page
                    "
                    @click="loadHistory(page)"
                >
                    {{ page }}
                </button>
                <button
                    type="button"
                    class="rounded-md border border-neutral-300 px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50 dark:border-neutral-700"
                    :disabled="
                        isLoading ||
                        historyPagination.current_page >=
                            historyPagination.last_page
                    "
                    @click="loadHistory(historyPagination.current_page + 1)"
                >
                    Next
                </button>
            </div>
        </nav>
    </main>
</template>

<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { useChannel } from '@laravel/echo-vue';
import { computed, onMounted, ref } from 'vue';
import HistoryCard from './components/HistoryCard.vue';
import HistoryItemDetails from './components/HistoryItemDetails.vue';
import type { HistoryItem, HistoryResponse, PaginationMeta } from './types';

type Props = {
    user: number | string;
};

type GenerationUpdate = {
    id: string;
    status: string;
    image_url: string | null;
    updated_at: string | null;
    cost: number | null;
};

type EmptyRequest = Record<string, never>;

const props = defineProps<Props>();
const historyRequest = useHttp<EmptyRequest, HistoryResponse>({});
const history = ref<HistoryItem[]>([]);
const historyPagination = ref<PaginationMeta | null>(null);
const historyError = ref<string | null>(null);
const isLoading = ref(false);
const selectedHistoryItem = ref<HistoryItem | null>(null);
const isHistoryItemDetailsOpen = ref(false);
let historyRequestId = 0;

const visiblePageNumbers = computed(() => {
    const pagination = historyPagination.value;
    if (!pagination) {
        return [];
    }

    const lastPage = Math.min(
        pagination.last_page,
        pagination.current_page + 2,
    );
    const firstPage = Math.max(1, lastPage - 4);

    return Array.from(
        { length: lastPage - firstPage + 1 },
        (_, index) => firstPage + index,
    );
});

onMounted(() => {
    void loadHistory();
});

function openHistoryItem(item: HistoryItem): void {
    selectedHistoryItem.value = item;
    isHistoryItemDetailsOpen.value = true;
}

const userChannel = useChannel<'pusher'>(`App.Models.User.${props.user}`);
userChannel.channel().listenToAll((eventName: string, payload: unknown) => {
    if (eventName !== '.image-job.updated' || !isGenerationUpdate(payload)) {
        return;
    }

    const item = history.value.find(
        (generation) => generation.id === payload.id,
    );
    if (!item) {
        void loadHistory();
        return;
    }

    item.status = payload.status;
    item.image_url = payload.image_url;
    item.updated_at = payload.updated_at;
    if (payload.cost !== null) {
        item.actual_cost = payload.cost;
    }
});

function isGenerationUpdate(payload: unknown): payload is GenerationUpdate {
    if (typeof payload !== 'object' || payload === null) {
        return false;
    }

    const update = payload as Record<string, unknown>;

    return (
        typeof update.id === 'string' &&
        typeof update.status === 'string' &&
        (typeof update.image_url === 'string' || update.image_url === null) &&
        (typeof update.updated_at === 'string' || update.updated_at === null) &&
        (typeof update.cost === 'number' || update.cost === null)
    );
}

async function loadHistory(
    page = historyPagination.value?.current_page ?? 1,
): Promise<void> {
    const requestId = ++historyRequestId;
    isLoading.value = true;
    historyError.value = null;

    try {
        const response = await historyRequest.get(
            `/api/v1/usage/history?page=${page}`,
        );
        if (requestId !== historyRequestId) {
            return;
        }

        if (!response) {
            historyError.value =
                'Could not load generation history. Please try again.';
            return;
        }

        history.value = response.data;
        historyPagination.value = response.meta;
    } catch {
        if (requestId === historyRequestId) {
            historyError.value =
                'Could not load generation history. Please try again.';
        }
    } finally {
        if (requestId === historyRequestId) {
            isLoading.value = false;
        }
    }
}
</script>
