<script setup lang="ts">

defineProps<{
    title: string;
    imageUrl?: string | null;
}>();
</script>

<template>
    <section
        class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden p-4 md:p-8"
        :aria-label="`Preview for ${title}`"
    >
        <div
            class="relative aspect-[4/3] w-full max-w-[820px] overflow-hidden rounded-2xl border border-neutral-200 bg-neutral-100 shadow-[0_24px_70px_-28px_rgba(0,0,0,0.35)] dark:border-neutral-800 dark:bg-neutral-900"
        >
            <img
                v-if="imageUrl"
                :src="imageUrl"
                :alt="title"
                class="absolute inset-0 size-full object-contain"
            />
            <template v-else>
                <div
                    class="absolute inset-0 bg-[linear-gradient(160deg,#dce7df_0%,#a7b6aa_38%,#6f806f_68%,#334136_100%)]"
                ></div>
                <div
                    class="absolute inset-x-0 bottom-0 h-[58%] bg-[linear-gradient(145deg,transparent_25%,rgba(24,38,29,0.85)_26%,rgba(24,38,29,0.92)_70%,transparent_71%)]"
                ></div>
                <div
                    class="absolute bottom-[18%] left-[12%] h-[48%] w-[58%] -rotate-1 rounded-t-sm border-[10px] border-b-0 border-neutral-100/75 bg-[linear-gradient(135deg,rgba(230,244,237,0.65),rgba(83,106,91,0.25))] shadow-2xl"
                >
                    <div
                        class="absolute inset-x-[18%] top-0 h-full border-x-4 border-neutral-100/50"
                    ></div>
                    <div
                        class="absolute bottom-0 left-[23%] h-[70%] w-[54%] border-x-[3px] border-t-[3px] border-neutral-100/60"
                    ></div>
                </div>
            </template>
            <div
                class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-white/10"
            ></div>
        </div>
    </section>
</template>
