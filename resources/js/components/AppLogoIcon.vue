<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        :class="className"
        v-bind="$attrs"
    >
        <rect
            x="1"
            y="1"
            width="38"
            height="38"
            rx="12"
            fill="#292044"
        />
        <path
            d="M20 6.5 23.4 16.6 33.5 20 23.4 23.4 20 33.5 16.6 23.4 6.5 20 16.6 16.6 20 6.5Z"
            fill="#FFF1C7"
        />
        <rect x="27" y="6" width="4.5" height="4.5" rx="1.3" fill="#8CF0D0" />
        <rect x="8" y="28" width="4" height="4" rx="1.2" fill="#C5AEFF" />
    </svg>
</template>
