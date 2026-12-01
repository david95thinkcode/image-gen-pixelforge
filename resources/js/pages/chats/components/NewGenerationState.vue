<template>
    <section class="flex min-h-0 flex-1 flex-col overflow-y-auto p-4 md:p-8">
        <header class="mx-auto w-full max-w-[42rem] shrink-0 text-center">
            <h1 class="text-2xl font-semibold text-neutral-950 dark:text-neutral-100">
                Create a new image
            </h1>
            <p
                class="mt-1 text-sm text-neutral-500 dark:text-neutral-400"
            >
                Describe your idea, choose the size and quality, and optionally
                add reference image URLs.
            </p>
        </header>
        <div class="flex min-h-0 flex-1 items-center justify-center">
            <div
                class="aspect-square w-full max-w-xs rounded-2xl border border-neutral-200 bg-neutral-100 dark:border-neutral-800 dark:bg-neutral-900"
                role="img"
                aria-label="Image preview"
            />
        </div>
        <div class="mx-auto w-full max-w-[42rem] shrink-0">
            <GenerationForm
                ref="generationFormRef"
                :is-processing="isProcessing"
                :show-greeting="showGreeting"
                :reset-key="resetKey"
                @submit="emit('submit', $event)"
            />
        </div>
    </section>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import GenerationForm from './GenerationForm.vue';
import type { GenerationRequest } from '../types';

defineProps<{
    isProcessing: boolean;
    showGreeting: boolean;
    resetKey: number;
}>();

const emit = defineEmits<{
    submit: [request: GenerationRequest];
}>();

const generationFormRef = ref<InstanceType<typeof GenerationForm> | null>(null);

onMounted(() => {
    generationFormRef.value?.focusPrompt();
});
</script>
