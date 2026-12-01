<template>
    <aside
        v-if="sortedHistoryItems.length > 0"
        class="hidden min-h-0 w-72 shrink-0 border-r border-neutral-200 bg-[#fbfbfa] md:flex md:flex-col dark:border-neutral-800 dark:bg-neutral-900"
    >
        <div class="flex min-h-0 flex-1 flex-col px-3 py-2">
            <div class="mb-2 flex items-center justify-between px-2">
                <div
                    class="flex items-center gap-2 text-xs font-medium tracking-[0.12em] text-neutral-400 uppercase"
                >
                    <Clock3 class="size-3.5" />
                    Recent
                </div>
                <button
                    type="button"
                    class="grid size-7 place-items-center rounded-md text-neutral-500 transition hover:bg-neutral-200/70 hover:text-neutral-900 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-neutral-800 dark:hover:text-neutral-100"
                    aria-label="Refresh chat history"
                    :disabled="chatStore.isRefreshing"
                    @click="emit('refresh')"
                >
                    <RefreshCw
                        class="size-3.5"
                        :class="{ 'animate-spin': chatStore.isRefreshing }"
                    />
                </button>
            </div>
            <p
                v-if="chatStore.refreshError"
                class="mb-2 px-2 text-xs text-red-600 dark:text-red-400"
                role="alert"
            >
                {{ chatStore.refreshError }}
            </p>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <p
                    v-if="sortedHistoryItems.length === 0"
                    class="px-2 py-4 text-sm text-neutral-500 dark:text-neutral-400"
                >
                    Your recent chats will appear here.
                </p>
                <button
                    v-for="item in sortedHistoryItems"
                    :key="item.id"
                    type="button"
                    class="mb-1 flex w-full items-start gap-3 rounded-lg px-3 py-2.5 text-left transition"
                    :class="
                        selectedHistoryId === item.id
                            ? 'bg-neutral-200/70 dark:bg-neutral-800'
                            : 'hover:bg-neutral-100 dark:hover:bg-neutral-800/60'
                    "
                    @click="emit('select', item)"
                >
                    <!-- <ImageIcon class="mt-0.5 size-4 shrink-0 text-neutral-400" /> -->
                    <span class="min-w-0 flex-1">
                        <span class="flex min-w-0 items-center gap-2">
                            <StatusIndicator
                                :status="item.status"
                                style-name="dot"
                            />
                            <span
                                v-if="item.recentUpdate && ['SUCCESS', 'FAILURE'].includes(item.status)"
                                class="relative inline-flex size-2 shrink-0"
                                role="img"
                                aria-label="New update"
                                title="New update"
                            >
                                <span
                                    class="absolute inline-flex size-full animate-ping rounded-full bg-orange-400 opacity-75"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    class="relative inline-flex size-2 rounded-full bg-orange-500"
                                    aria-hidden="true"
                                ></span>
                            </span>
                            <span class="truncate text-sm font-medium">{{
                                item.title
                            }}</span>
                        </span>
                        <span class="mt-1 block text-xs text-neutral-400">{{
                            formatRelativeTime(item.time)
                        }}</span>
                    </span>
                </button>
            </div>
        </div>
    </aside>
</template>


<script setup lang="ts">
import { useNow } from '@vueuse/core';
import {
    Clock3,
    Image as ImageIcon,
    RefreshCw,
    Search,
    Sparkles,
} from '@lucide/vue';
import { computed } from 'vue';
import type { HistoryItem } from '../types';
import { useChatStore } from '@/stores/chatStore';
import StatusIndicator from '@/components/StatusIndicator.vue';

const chatStore = useChatStore();
const now = useNow({ interval: 60_000 });
const relativeTimeFormatter = new Intl.RelativeTimeFormat(undefined, {
    numeric: 'auto',
});
const relativeTimeUnits: {
    unit: Intl.RelativeTimeFormatUnit;
    seconds: number;
}[] = [
    { unit: 'year', seconds: 31_536_000 },
    { unit: 'month', seconds: 2_592_000 },
    { unit: 'week', seconds: 604_800 },
    { unit: 'day', seconds: 86_400 },
    { unit: 'hour', seconds: 3_600 },
    { unit: 'minute', seconds: 60 },
];

const sortedHistoryItems = computed(() =>
    [...chatStore.historyItems].sort(
        (first, second) => Date.parse(second.time) - Date.parse(first.time),
    ),
);
const selectedHistoryId = computed(() => {
    return chatStore.selectedHistory?.id
})

function formatRelativeTime(time: string): string {
    const timestamp = Date.parse(time);

    if (Number.isNaN(timestamp)) {
        return time;
    }

    const elapsedSeconds = Math.round((timestamp - now.value.getTime()) / 1000);

    if (Math.abs(elapsedSeconds) < 60) {
        return 'just now';
    }

    const { unit, seconds } =
        relativeTimeUnits.find(
            ({ seconds }) => Math.abs(elapsedSeconds) >= seconds,
        ) ?? relativeTimeUnits[relativeTimeUnits.length - 1];

    return relativeTimeFormatter.format(
        Math.round(elapsedSeconds / seconds),
        unit,
    );
}

const emit = defineEmits<{
    select: [historyItem: HistoryItem];
    refresh: [];
}>();

</script>

