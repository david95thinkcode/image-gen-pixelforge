<template>
    <form
        class="pointer-events-auto mx-auto flex w-full flex-col gap-2 rounded-2xl border border-neutral-200 bg-white p-2 shadow-[0_12px_40px_-12px_rgba(0,0,0,0.18)] dark:border-neutral-700 dark:bg-neutral-900"
        @submit.prevent="submitPrompt"
    >
        <p
            v-if="showGreeting"
            class="px-3 pt-2 text-sm font-medium text-neutral-600 dark:text-neutral-300"
        >
            Hello! What would you like to create today?
        </p>
        <div class="flex items-end gap-2">
            <textarea
                ref="promptInput"
                v-model="prompt"
                rows="1"
                class="max-h-48 min-h-20 flex-1 resize-none border-0 bg-transparent px-3 py-4 outline-none placeholder:text-neutral-400"
                placeholder="Describe the image you want to create..."
                aria-label="Image prompt"
                :disabled="isProcessing"
                @keydown.enter.exact.prevent="submitPrompt"
            ></textarea>
            <button
                type="submit"
                class="grid size-11 shrink-0 place-items-center rounded-xl bg-neutral-950 text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-200"
                :disabled="
                    !prompt.trim() ||
                    isProcessing ||
                    referenceImageCharacterCount > 255
                "
                aria-label="Generate image"
            >
                <ArrowUp class="size-5" />
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-3 pb-2">
            <label
                class="flex items-center gap-2 text-xs font-medium text-neutral-600 dark:text-neutral-300"
            >
                Image size
                <select
                    v-model="size"
                    class="rounded-lg border border-neutral-200 bg-white px-2 py-1.5 text-xs text-neutral-900 outline-none focus:border-neutral-400 disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                    aria-label="Image size"
                    :disabled="isProcessing"
                >
                    <option value="1024x1024">Square (1024 × 1024)</option>
                    <option value="1536x1024">Landscape (1536 × 1024)</option>
                    <option value="1024x1536">Portrait (1024 × 1536)</option>
                </select>
            </label>
            <label
                class="flex items-center gap-2 text-xs font-medium text-neutral-600 dark:text-neutral-300"
            >
                Quality
                <select
                    v-model="quality"
                    class="rounded-lg border border-neutral-200 bg-white px-2 py-1.5 text-xs text-neutral-900 outline-none focus:border-neutral-400 disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                    aria-label="Image quality"
                    :disabled="isProcessing"
                >
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                </select>
            </label>
            <div class="w-full space-y-2">
                <div class="flex items-center justify-between gap-3">
                    <span
                        class="text-xs font-medium text-neutral-600 dark:text-neutral-300"
                    >
                        Reference image URLs
                    </span>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium text-neutral-600 transition hover:bg-neutral-100 disabled:cursor-not-allowed disabled:opacity-50 dark:text-neutral-300 dark:hover:bg-neutral-800"
                        :disabled="isProcessing"
                        @click="addReferenceImage"
                    >
                        <Plus class="size-3.5" />
                        Add URL
                    </button>
                </div>
                <div
                    v-for="referenceImage in referenceImageUrls"
                    :key="referenceImage.id"
                    class="flex items-center gap-2"
                >
                    <input
                        v-model="referenceImage.url"
                        type="url"
                        inputmode="url"
                        placeholder="https://example.com/image.png"
                        aria-label="Reference image URL"
                        class="min-w-0 flex-1 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 outline-none placeholder:text-neutral-400 focus:border-neutral-400 disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                        :disabled="isProcessing"
                    />
                    <button
                        type="button"
                        class="grid size-9 shrink-0 place-items-center rounded-lg text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-900 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-neutral-800 dark:hover:text-neutral-100"
                        aria-label="Remove reference image URL"
                        :disabled="isProcessing"
                        @click="removeReferenceImage(referenceImage.id)"
                    >
                        <X class="size-4" />
                    </button>
                </div>
                <!-- <p
                    class="text-right text-xs"
                    :class="
                        referenceImageCharacterCount > 255
                            ? 'text-red-600 dark:text-red-400'
                            : 'text-neutral-400'
                    "
                >
                    {{ referenceImageCharacterCount }}/255 characters combined
                </p> -->
                <p
                    v-if="referenceImageCharacterCount > 255"
                    class="text-xs text-red-600 dark:text-red-400"
                    role="alert"
                >
                    Reference URLs must fit within 255 characters combined.
                </p>
            </div>
        </div>
    </form>
</template>


<script setup lang="ts">
import { ArrowUp, Plus, X } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import type { GenerationRequest } from '../types';

const props = defineProps<{
    isProcessing: boolean;
    showGreeting: boolean;
    resetKey: number;
}>();

const emit = defineEmits<{
    submit: [request: GenerationRequest];
}>();

const prompt = ref('');
const promptInput = ref<HTMLTextAreaElement | null>(null);
const size = ref<GenerationRequest['size']>('1024x1024');
const quality = ref<GenerationRequest['quality']>('low');
const referenceImageUrls = ref<Array<{ id: number; url: string }>>([]);
let nextReferenceImageId = 0;

onMounted(() => {
    // prompt.value = 'I want a forest with 5 animals of different category';
});

const referenceImageCharacterCount = computed(
    () =>
        Array.from(
            referenceImageUrls.value
                .map(({ url }) => url.trim())
                .filter(Boolean)
                .join(','),
        ).length,
);

function focusPrompt(): void {
    promptInput.value?.focus();
}

watch(
    () => props.resetKey,
    () => {
        prompt.value = '';
        referenceImageUrls.value = [];
    },
);

function submitPrompt(): void {
    const trimmedPrompt = prompt.value.trim();

    if (
        !trimmedPrompt ||
        props.isProcessing ||
        referenceImageCharacterCount.value > 255
    ) {
        return;
    }

    emit('submit', {
        prompt: trimmedPrompt,
        size: size.value,
        quality: quality.value,
        reference_images: referenceImageUrls.value
            .map(({ url }) => url.trim())
            .filter(Boolean),
    });
}

function addReferenceImage(): void {
    referenceImageUrls.value.push({
        id: nextReferenceImageId++,
        url: '',
    });
}

function removeReferenceImage(referenceImageId: number): void {
    referenceImageUrls.value = referenceImageUrls.value.filter(
        ({ id }) => id !== referenceImageId,
    );
}

defineExpose({ focusPrompt });
</script>

