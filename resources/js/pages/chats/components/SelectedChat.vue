<template>
    <section class="min-h-0 flex-1 overflow-y-auto p-4 md:p-8">
        <div class="mx-auto max-w-3xl space-y-6">
            <template v-if="generation">
                <SubmittedPromptBubble :prompt="generation.title" />
                <p
                    v-if="
                        generation.estimatedCost !== null &&
                        generation.state !== 'success'
                    "
                    class="text-sm text-neutral-500 dark:text-neutral-400"
                >
                    Estimated cost:
                    <span class="font-medium text-neutral-900 dark:text-neutral-100">
                        {{ formatCost(generation.estimatedCost) }}
                    </span>
                </p>
                <div
                    v-if="generation.state === 'success'"
                    class="flex items-center gap-2 text-sm text-neutral-500 dark:text-neutral-400"
                    role="status"
                    aria-live="polite"
                >
                    <span>{{ getGenerationStatusMessage(generation.state) }}</span>
                </div>
                <div
                    v-if="
                        generation.state === 'submitting' ||
                        generation.state === 'in-progress'
                    "
                    class="mx-auto flex w-full max-w-xs flex-col items-center gap-3"
                    role="status"
                    aria-live="polite"
                >
                    <div
                        class="grid aspect-square w-full place-items-center rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <img
                            src="/images/progres.gif"
                            alt="Image generation in progress"
                            class="max-h-full max-w-full object-contain"
                        />
                    </div>
                    <p class="text-center text-sm font-medium text-black dark:text-white">
                        {{ getGenerationStatusMessage(generation.state) }}
                    </p>
                </div>
                <div
                    v-if="generation.state === 'failed'"
                    class="mx-auto flex w-full max-w-xs flex-col items-center gap-3"
                    role="alert"
                >
                    <div
                        class="grid aspect-square w-full place-items-center rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <img
                            src="/images/systeme.png"
                            alt="Image generation failed"
                            class="max-h-full max-w-full object-contain"
                        />
                    </div>
                    <p class="text-center text-sm font-medium text-black dark:text-white">
                        {{ getGenerationStatusMessage(generation.state) }}
                    </p>
                </div>
                <div v-if="generation.state === 'success'" class="space-y-4">
                    <ImagePreview
                        :title="generation.title"
                        :image-url="generation.imageUrl"
                    />
                    <dl class="space-y-1 text-sm text-neutral-500 dark:text-neutral-400">
                        <div
                            v-if="generation.estimatedCost !== null"
                            class="flex items-center justify-between gap-4"
                        >
                            <dt>Estimated cost</dt>
                            <dd class="font-medium text-neutral-900 dark:text-neutral-100">
                                {{ formatCost(generation.estimatedCost) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt>Actual cost</dt>
                            <dd class="font-medium text-neutral-900 dark:text-neutral-100">
                                {{
                                    generation.actualCost === null
                                        ? 'Pending'
                                        : formatCost(generation.actualCost)
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </template>
            <div
                v-else-if="chatStore.isLoadingChatDetails"
                class="space-y-6"
                role="status"
                aria-live="polite"
            >
                <template
                    v-if="
                        selectedHistoryIsGenerating && chatStore.selectedHistory
                    "
                >
                    <SubmittedPromptBubble
                        :prompt="chatStore.selectedHistory.title"
                    />
                    <div
                        class="mx-auto flex w-full max-w-xs flex-col items-center gap-3"
                    >
                        <div
                            class="grid aspect-square w-full place-items-center rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                        >
                            <img
                                src="/images/progres.gif"
                                alt="Image generation in progress"
                                class="max-h-full max-w-full object-contain"
                            />
                        </div>
                        <p
                            class="text-center text-sm font-medium text-black dark:text-white"
                        >
                            Creating your image...
                        </p>
                    </div>
                </template>
                <span
                    v-else
                    class="text-sm text-neutral-500 dark:text-neutral-400"
                >
                    Loading chat details...
                </span>
            </div>
            <div
                v-else-if="chatStore.chatDetailsError"
                class="text-sm text-red-600 dark:text-red-400"
                role="alert"
            >
                {{ chatStore.chatDetailsError }}
            </div>
            <template v-else-if="chatDetails">
                <SubmittedPromptBubble :prompt="chatDetails.title" />
                <div
                    v-if="
                        chatStore.getGenerationState(chatDetails.status) === 'success' &&
                        chatDetails.image_url
                    "
                    class="space-y-4"
                >
                    <ImagePreview
                        :title="chatDetails.title"
                        :image-url="chatDetails.image_url"
                    />
                    <dl class="space-y-1 text-sm text-neutral-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-4">
                            <dt>Estimated cost</dt>
                            <dd class="font-medium text-neutral-900 dark:text-neutral-100">
                                {{ formatCost(chatDetails.estimated_cost) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt>Actual cost</dt>
                            <dd class="font-medium text-neutral-900 dark:text-neutral-100">
                                {{
                                    chatDetails.actual_cost === null
                                        ? 'Pending'
                                        : formatCost(chatDetails.actual_cost)
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
                <div
                    v-else-if="
                        chatStore.getGenerationState(chatDetails.status) === 'in-progress'
                    "
                    class="mx-auto flex w-full max-w-xs flex-col items-center gap-3"
                    role="status"
                >
                    <div
                        class="grid aspect-square w-full place-items-center rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <img
                            src="/images/progres.gif"
                            alt="Image generation in progress"
                            class="max-h-full max-w-full object-contain"
                        />
                    </div>
                    <p class="text-center text-sm font-medium text-black dark:text-white">
                        {{ getStatusMessage(chatDetails.status) }}
                    </p>
                </div>
                <div
                    v-else-if="
                        chatStore.getGenerationState(chatDetails.status) === 'failed'
                    "
                    class="mx-auto flex w-full max-w-xs flex-col items-center gap-3"
                    role="alert"
                >
                    <div
                        class="grid aspect-square w-full place-items-center rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                    >
                        <img
                            src="/images/systeme.png"
                            alt="Image generation failed"
                            class="max-h-full max-w-full object-contain"
                        />
                    </div>
                    <p class="text-center text-sm font-medium text-black dark:text-white">
                        {{ getStatusMessage(chatDetails.status) }}
                    </p>
                </div>
                <div
                    v-else
                    class="flex aspect-[4/3] items-center justify-center rounded-2xl border border-neutral-200 bg-neutral-100 p-6 text-center text-sm text-neutral-500 dark:border-neutral-800 dark:bg-neutral-900 dark:text-neutral-400"
                    role="status"
                >
                    {{ getStatusMessage(chatDetails.status) }}
                </div>
            </template>
        </div>
    </section>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import ImagePreview from './ImagePreview.vue';
import SubmittedPromptBubble from './SubmittedPromptBubble.vue';
import { useChatStore } from '@/stores/chatStore';
import type { GenerationState } from '@/stores/chatStore';

type GenerationDisplay = {
    title: string;
    state: GenerationState | null;
    imageUrl: string | null;
    estimatedCost: number | null;
    actualCost: number | null;
};

defineProps<{
    generation?: GenerationDisplay | null;
}>();

const chatStore = useChatStore();
const chatDetails = computed(() => chatStore.chatDetails);
const selectedHistoryIsGenerating = computed(
    () =>
        chatStore.selectedHistory !== null &&
        chatStore.getGenerationState(chatStore.selectedHistory.status) ===
            'in-progress',
);

function getGenerationStatusMessage(state: GenerationState): string {
    if (state === 'submitting') {
        return 'Submitting your prompt...';
    }

    if (state === 'in-progress') {
        return 'Creating your image...';
    }

    if (state === 'success') {
        return 'Your image is ready.';
    }

    return 'Image generation failed. Please try again.';
}

function getStatusMessage(status: string): string {
    const state = chatStore.getGenerationState(status);

    if (state === 'in-progress') {
        return 'Creating your image...';
    }

    if (state === 'failed') {
        return 'This image generation failed.';
    }

    return 'No image preview is available for this chat.';
}

function formatCost(cost: number): string {
    return cost.toLocaleString(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 6,
    });
}
</script>

