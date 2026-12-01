import { useHttp } from '@inertiajs/vue3';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import type {
    ChatDetails,
    ChatDetailsResponse,
    ChatListResponse,
    ChatUpdate,
    HistoryItem,
} from '../pages/chats/types';
import { useToast } from 'vue-toastification';

type EmptyRequest = Record<string, never>;

export type GenerationState =
    | 'submitting'
    | 'in-progress'
    | 'success'
    | 'failed';

export function getGenerationState(status: string): GenerationState {
    const normalizedStatus = status
        .trim()
        .toLowerCase()
        .replace(/[\s-]/g, '_');

    if (['success', 'succeeded', 'complete', 'completed'].includes(normalizedStatus)) {
        return 'success';
    }

    if (['failed', 'failure', 'error'].includes(normalizedStatus)) {
        return 'failed';
    }

    if (
        ['pending', 'queued', 'processing', 'in_progress'].includes(
            normalizedStatus,
        )
    ) {
        return 'in-progress';
    }

    return 'failed';
}

const refreshErrorMessage = 'Could not refresh chat history. Please try again.';
const chatDetailsErrorMessage = 'Could not load this chat. Please try again.';

export const useChatStore = defineStore('chats', () => {
    const historyItems = ref<HistoryItem[]>([]);
    const refreshError = ref<string | null>(null);
    const updateToast = ref<string | null>(null);
    const chatDetails = ref<ChatDetails | null>(null);
    const selectedHistory = ref<HistoryItem | null>(null);
    const selectedChatId = ref<string|null>(null)
    const isLoadingChatDetails = ref(false);
    const chatDetailsError = ref<string | null>(null);
    const chatsRequest = useHttp<EmptyRequest, ChatListResponse>({});
    const chatDetailsRequest = useHttp<EmptyRequest, ChatDetailsResponse>({});
    let chatDetailsRequestId = 0;

    const isRefreshing = computed(() => chatsRequest.processing);

    function setHistoryItems(items: HistoryItem[]): void {
        historyItems.value = items.map(element => {
            // Add recentUpdate property to each element
            element.recentUpdate = null
            return element
        })
    }

    function setSelectedHistory(item: HistoryItem | null): void {
        selectedHistory.value = item;
    }

    function addHistoryItem(item: HistoryItem, setAsCurrent: boolean): void {
        console.log("Received adding item ", item)
        if (item.recentUpdate === undefined) {
            item.recentUpdate == null
        }
        historyItems.value.push(item);

        if (setAsCurrent) {
            selectedHistory.value = item
        }
    }


    function addChatUpdate(update: ChatUpdate): boolean {
        // console.log("Updating chat with ", update)
        const toast = useToast();
        const i = historyItems.value.findIndex(e => e.id === update.id);
        if (i <= -1) return false;

        console.log("Found at index " + i + " ", historyItems.value[i])
        historyItems.value[i].recentUpdate = update

        // Update original item time attribute
        // just to force the up to render list better (from desc to asc)
        if (update.updated_at != null) {
            const updateTime = new Date(update.updated_at)
            const existingDate = new Date(historyItems.value[i].time)
            if (updateTime > existingDate) {
                historyItems.value[i].time = update.updated_at;
                historyItems.value[i].status = update.status;
                if (update.status.toLocaleLowerCase() === 'success') {
                    toast.success("Image ready.");
                } else if (update.status.toLowerCase() === 'failure') {
                    toast.error("Image generation failed!");
                }
            }
        }
        
        // 
        if (chatDetails.value != null && chatDetails.value.id === update.id) {
            loadChatDetails(update.id)
        }


        return true
    }


    function onHistorySelected(item: HistoryItem) {
        const i = historyItems.value.findIndex(e => e.id === item.id);
        
        if (i <= -1) return false;
        
        // Cleaining to reset the state
        historyItems.value[i].recentUpdate = null;
    }

    async function loadChatDetails(historyId: string): Promise<void> {
        const currentRequestId = ++chatDetailsRequestId;
        chatDetails.value = null;
        chatDetailsError.value = null;
        isLoadingChatDetails.value = true;

        try {
            const response = await chatDetailsRequest.get(
                `/api/v1/generations/${encodeURIComponent(historyId)}`,
            );

            if (currentRequestId !== chatDetailsRequestId) {
                return;
            }

            if (!response) {
                chatDetailsError.value = chatDetailsErrorMessage;
                return;
            }

            chatDetails.value = response.data;
        } catch {
            if (currentRequestId === chatDetailsRequestId) {
                chatDetailsError.value = chatDetailsErrorMessage;
            }
        } finally {
            if (currentRequestId === chatDetailsRequestId) {
                isLoadingChatDetails.value = false;
            }
        }
    }


    async function refreshHistory(): Promise<void> {
        refreshError.value = null;

        try {
            const response = await chatsRequest.get('/api/v1/generations');

            if (!response) {
                refreshError.value = refreshErrorMessage;
                return;
            }

            historyItems.value = response.data;
        } catch {
            refreshError.value = refreshErrorMessage;
        }
    }

    return {
        historyItems,
        isRefreshing,
        refreshError,
        updateToast,
        chatDetails,
        selectedHistory,
        isLoadingChatDetails,
        chatDetailsError,
        selectedChatId,
        setHistoryItems,
        setSelectedHistory,
        addHistoryItem,
        refreshHistory,
        loadChatDetails,
        addChatUpdate,
        onHistorySelected,
        getGenerationState,
    };
});
