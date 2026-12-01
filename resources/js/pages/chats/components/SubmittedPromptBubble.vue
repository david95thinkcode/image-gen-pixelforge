<script setup lang="ts">
defineProps<{
    prompt: string;
}>();
</script>

<template>
    <div class="flex justify-end">
        <p
            class="max-w-[85%] rounded-2xl rounded-br-md bg-neutral-950 px-4 py-3 text-sm text-white shadow-sm dark:bg-white dark:text-neutral-950"
        >
            {{ prompt }}
        </p>
    </div>
</template>
