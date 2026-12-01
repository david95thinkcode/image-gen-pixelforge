<template>
    <span
        v-if="props.styleName === 'dot'"
        class="shrink-0"
        :class="indicator.className"
        role="img"
        :aria-label="label"
        :title="label"
    ></span>
    <span
        v-else
        class="inline-flex w-fit items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium"
        :class="getClassicStatusColor(props.status)"
    >
        <span
            v-if="indicator.classicDotClassName"
            :class="indicator.classicDotClassName"
            aria-hidden="true"
        ></span>
        <span
            v-else-if="indicator.classicSpinnerClassName"
            class="size-3 shrink-0 animate-spin rounded-full border-2 border-current border-t-transparent"
            :class="indicator.classicSpinnerClassName"
            aria-hidden="true"
        ></span>
        {{ label }}
    </span>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import {
    getClassicStatusColor,
    getClassicStatusLabel,
    getStatusIndicator,
} from '@/components/statusIndicator';

const props = defineProps<{
    status: string;
    styleName: 'dot' | 'classic';
}>();

const indicator = computed(() => getStatusIndicator(props.status));
const label = computed(() =>
    props.styleName === 'dot'
        ? indicator.value.label
        : getClassicStatusLabel(props.status),
);
</script>
