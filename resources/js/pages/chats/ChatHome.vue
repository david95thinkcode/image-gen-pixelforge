<template>
    <div
        class="flex h-[calc(100vh-4rem)] overflow-hidden bg-[#f7f7f5] text-neutral-950 dark:bg-neutral-950 dark:text-neutral-100"
    >
        <HistorySidebar
            :selected-history-id="chatStore.selectedHistory?.id"
            @select="selectHistory"
            @refresh="refreshHistory"
        />

        <main class="relative flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden">
            <header
                class="flex h-16 shrink-0 items-center justify-between border-b border-neutral-200 px-4 md:px-6 dark:border-neutral-800"
            >
                <div class="md:hidden">
                    <div
                        class="grid size-9 place-items-center rounded-lg bg-neutral-950 text-white dark:bg-white dark:text-neutral-950"
                    >
                        <Sparkles class="size-4" />
                    </div>
                </div>
                <div class="hidden items-center gap-2 md:flex">
                    <span
                        v-if="chatStore.selectedHistory"
                        class="flex items-center gap-2 text-sm font-medium"
                    >
                        <StatusIndicator
                            :status="chatStore.selectedHistory.status"
                            style-name="classic"
                        />
                        <span>{{ chatStore.selectedHistory.title }}</span>
                    </span>
                </div>
            </header>

            <NewGenerationState
                v-if="isGenerationFormVisible"
                :is-processing="
                    genRequest.processing ||
                    estimateRequest.processing ||
                    estimateDialogOpen
                "
                :show-greeting="!submittedPrompt && !chatStore.selectedHistory"
                :reset-key="formResetKey"
                @submit="submitPrompt"
            />
            <SelectedChat
                v-else-if="submittedPrompt"
                :generation="activeGeneration"
            />
            <SelectedChat
                v-else-if="chatStore.selectedHistory"
                :key="chatStore.selectedHistory.id"
            />

            <button
                v-if="!isGenerationFormVisible"
                type="button"
                class="absolute bottom-6 left-1/2 z-30 flex h-14 -translate-x-1/2 items-center justify-center whitespace-nowrap rounded-full bg-gradient-to-br from-orange-400 via-orange-500 to-amber-600 px-6 text-sm font-semibold text-white shadow-lg shadow-orange-500/30 transition-all duration-300 hover:scale-105 hover:animate-pulse hover:from-orange-500 hover:via-orange-600 hover:to-amber-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-500"
                aria-label="Generate new image"
                title="Generate new image"
                aria-expanded="false"
                @click="toggleGenerationForm"
            >
                Generate new image
            </button>

            <Dialog
                :open="estimateDialogOpen"
                @update:open="handleEstimateDialogOpenChange"
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Confirm generation</DialogTitle>
                        <DialogDescription v-if="pendingEstimate">
                            Estimated generation cost:
                            <span class="font-semibold text-foreground">
                                {{
                                    formatEstimatedCost(
                                        pendingEstimate.total_cost,
                                    )
                                }}
                            </span>
                        </DialogDescription>
                        <DialogDescription>
                            This is an estimate; failed generations are not
                            billed.
                        </DialogDescription>
                        <p
                            v-if="pendingEstimate"
                            class="text-sm text-muted-foreground"
                        >
                            {{ formatCredits(pendingEstimate.credits_required) }} credits
                            required ·
                            {{ formatCredits(pendingEstimate.credits_balance) }} available
                        </p>
                        <p
                            v-if="pendingEstimate && !pendingEstimate.can_afford"
                            class="text-sm text-destructive"
                            role="alert"
                        >
                            You need
                            {{
                                formatCredits(
                                    pendingEstimate.credits_required -
                                    pendingEstimate.credits_balance,
                                )
                            }}
                            more credits.
                            <Link
                                class="underline underline-offset-4"
                                :href="creditsIndex()"
                            >
                                Buy credits
                            </Link>
                        </p>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            @click="handleEstimateDialogOpenChange(false)"
                        >
                            No, cancel
                        </Button>
                        <Button
                            :disabled="!pendingEstimate?.can_afford"
                            @click="confirmGeneration"
                        >
                            Yes, generate
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </main>
    </div>
</template>

<script setup lang="ts">
import { MoreHorizontal, Settings2, Sparkles } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import HistorySidebar from './components/HistorySidebar.vue';
import NewGenerationState from './components/NewGenerationState.vue';
import SelectedChat from './components/SelectedChat.vue';
import StatusIndicator from '@/components/StatusIndicator.vue';
import type {
    ChatDetailsResponse,
    ChatUpdate,
    GenerationEstimateResponse,
    GenerationRequest,
    GenerationResponse,
    HistoryItem,
} from './types';
import { useHttp } from '@inertiajs/vue3';
import { useChannel } from '@laravel/echo-vue';
import { useChatStore } from '@/stores/chatStore';
import type { GenerationState } from '@/stores/chatStore';
import { useToast } from 'vue-toastification';
import { index as creditsIndex } from '@/routes/credits';

type Props = {
    chats: HistoryItem[],
    user: number
}

const props = defineProps<Props>();

const chatStore = useChatStore();
const toast = useToast();

onMounted(() => {
    chatStore.setHistoryItems(props.chats);
});

const formResetKey = ref(0);
const isGenerationFormOpen = ref(true);
const submittedPrompt = ref('');
const generationState = ref<GenerationState | null>(null);

const genRequest = useHttp<GenerationRequest, GenerationResponse>(
    { prompt: '', size: '1024x1024', quality: 'low', reference_images: [] }
);
const estimateRequest = useHttp<GenerationRequest, GenerationEstimateResponse>(
    { prompt: '', size: '1024x1024', quality: 'low', reference_images: [] }
);
const actualCostRequest = useHttp<Record<string, never>, ChatDetailsResponse>({});

const genResults = ref<GenerationResponse['data'] | null>(null)
const estimatedCost = ref<number | null>(null)
const actualCost = ref<number | null>(null)
const actualCostLookupJobId = ref<string | null>(null)
const pendingEstimate = ref<GenerationEstimateResponse['data'] | null>(null)
const pendingGeneration = ref<GenerationRequest | null>(null)
const estimateDialogOpen = ref(false)

const isGenerationFormVisible = computed(
    () =>
        isGenerationFormOpen.value &&
        !chatStore.selectedHistory,
);
function toggleGenerationForm(): void {
    if (isGenerationFormVisible.value) {
        isGenerationFormOpen.value = false;
        return;
    }

    chatStore.setSelectedHistory(null);
    isGenerationFormOpen.value = true;
}

// used to register chat updates received from websocket
const stashUpdates = ref<ChatUpdate[]>([])

function applyChatUpdate(update: ChatUpdate): void {
    if (genResults.value?.id !== update.id) {
        return;
    }
    genResults.value = {
        ...genResults.value,
        status: update.status,
        image_url: update.image_url,
    };
    if (update.cost !== null) {
        actualCost.value = update.cost;
    }
    generationState.value = chatStore.getGenerationState(update.status);
    if (generationState.value === 'success') {
        void loadActualCost(update.id);
    }
}

const userChannel = useChannel<'pusher'>(`App.Models.User.${props.user}`);
userChannel.channel().listenToAll((eventName: string, payload: unknown) => {
    // console.log("Event name => ", eventName)
    // console.log("Event payload => ", payload);

    if (eventName === '.image-job.updated') {
        // console.log("Received an update")
        const item = payload as ChatUpdate
        if (item != null) {
            if (genResults.value?.id === item.id) {
                applyChatUpdate(item);
            } else if (generationState.value === 'submitting') {
                stashUpdates.value.push(item);
            }
            chatStore.addChatUpdate(item)
            
        }
        
    }
});

onMounted(() => {
    // setTimeout(() => {
    //     chatStore.addChatUpdate({
    //         "id": "01a21d3c-a97e-714f-a1b7-966fe9285f28",
    //         "image_url": "https://picsum.photos/seed/picsum/200/300",
    //         "status": "SUCCESS",
    //         "updated_at": "2026-11-27T16:57:33.000000Z",
    //         "cost": null
    //     })
    // }, 5000);
})

const activeGeneration = computed(() => ({
    title: submittedPrompt.value,
    state: generationState.value,
    imageUrl: genResults.value?.image_url ?? null,
    estimatedCost: estimatedCost.value,
    actualCost: actualCost.value,
}));

const refreshHistory = () => {
    chatStore.refreshHistory()
}

async function submitPrompt(formRequest: GenerationRequest): Promise<void> {
    if (
        genRequest.processing ||
        estimateRequest.processing ||
        estimateDialogOpen.value
    ) {
        return
    }

    estimateRequest.prompt = formRequest.prompt;
    estimateRequest.size = formRequest.size;
    estimateRequest.quality = formRequest.quality;
    estimateRequest.reference_images = formRequest.reference_images;

    let response: GenerationEstimateResponse | undefined;

    try {
        response = await estimateRequest.post('/api/v1/estimate');
    } catch (error) {
        console.error('Generation estimate request failed', error);
        toast.error(
            'Could not retrieve a generation estimate. Please try again.',
        );
        return
    }

    if (
        !response ||
        typeof response.data?.total_cost !== 'number' ||
        !Number.isFinite(response.data.total_cost) ||
        response.data.total_cost < 0 ||
        typeof response.data.credits_required !== 'number' ||
        typeof response.data.credits_balance !== 'number' ||
        typeof response.data.can_afford !== 'boolean'
    ) {
        toast.error(
            'Could not retrieve a valid generation estimate. Please try again.',
        );
        return;
    }

    pendingGeneration.value = {
        ...formRequest,
        reference_images: [...formRequest.reference_images],
    };
    pendingEstimate.value = response.data;
    estimateDialogOpen.value = true;
}

function handleEstimateDialogOpenChange(isOpen: boolean): void {
    estimateDialogOpen.value = isOpen;

    if (!isOpen) {
        pendingGeneration.value = null;
        pendingEstimate.value = null;
    }
}

async function confirmGeneration(): Promise<void> {
    const formRequest = pendingGeneration.value;
    const estimate = pendingEstimate.value;

    if (!formRequest || !estimate || !estimate.can_afford) {
        return;
    }

    handleEstimateDialogOpenChange(false);
    estimatedCost.value = estimate.total_cost;
    await submitGeneration(formRequest);
}

function formatEstimatedCost(cost: number): string {
    return cost.toLocaleString(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 6,
    });
}

function formatCredits(credits: number): string {
    return credits.toLocaleString(undefined, { maximumFractionDigits: 8 });
}

async function loadActualCost(jobId: string): Promise<void> {
    if (actualCostLookupJobId.value === jobId) {
        return;
    }

    actualCostLookupJobId.value = jobId;

    try {
        const response = await actualCostRequest.get(
            `/api/v1/generations/${encodeURIComponent(jobId)}`,
        );

        if (genResults.value?.id !== jobId) {
            return;
        }

        if (!response) {
            if (actualCost.value === null) {
                toast.error('Could not load the actual generation cost.');
            }
            return;
        }

        if (response.data.actual_cost !== null) {
            actualCost.value = response.data.actual_cost;
        }
    } catch (error) {
        console.error('Actual generation cost request failed', error);
        if (genResults.value?.id === jobId && actualCost.value === null) {
            toast.error('Could not load the actual generation cost.');
        }
    }
}

async function submitGeneration(formRequest: GenerationRequest): Promise<void> {
    isGenerationFormOpen.value = false;
    genResults.value = null;
    actualCost.value = null;
    actualCostLookupJobId.value = null;
    stashUpdates.value = [];
    submittedPrompt.value = formRequest.prompt;
    chatStore.setSelectedHistory(null);
    generationState.value = 'submitting';
    genRequest.prompt = formRequest.prompt;
    genRequest.size = formRequest.size;
    genRequest.quality = formRequest.quality;
    genRequest.reference_images = formRequest.reference_images;

    let response: GenerationResponse | undefined;

    try {
        response = await genRequest.post('/api/v1/generate');
    } catch (error) {
        console.error('Image generation request failed', error);
        generationState.value = 'failed';
        toast.error(
            'Image generation could not be started. Check your credit balance and try again.',
        );
        return
    }

    if (!response) {
        generationState.value = 'failed';
        return
    }

    genResults.value = response.data;
    generationState.value = chatStore.getGenerationState(response.data.status);
    if (generationState.value === 'success') {
        void loadActualCost(genResults.value.id);
    }

    chatStore.addHistoryItem({
        id: genResults.value.id,
        title: genResults.value.title,
        time: genResults.value.time,
        status: genResults.value.status,
        recentUpdate: null,
    }, true)
    const pendingUpdate = stashUpdates.value
        .filter((update) => update.id === genResults.value?.id)
        .at(-1);
    if (pendingUpdate) {
        applyChatUpdate(pendingUpdate);
        chatStore.addChatUpdate(pendingUpdate);
    }
    stashUpdates.value = [];

    if (generationState.value !== 'failed') {
        formResetKey.value++;
        genRequest.reference_images = [];
    }
}

function selectHistory(historyItem: HistoryItem): void {
    chatStore.onHistorySelected(historyItem)
    // Do not refresh UI when user is selected the item that is already the current selected item
    if (chatStore.selectedHistory?.id === historyItem.id) {
        return;
    }

    isGenerationFormOpen.value = false;
    chatStore.setSelectedHistory(historyItem);
    void chatStore.loadChatDetails(historyItem.id);
    submittedPrompt.value = '';
    genResults.value = null;
    estimatedCost.value = null;
    actualCost.value = null;
    actualCostLookupJobId.value = null;
    generationState.value = null;
}
</script>
