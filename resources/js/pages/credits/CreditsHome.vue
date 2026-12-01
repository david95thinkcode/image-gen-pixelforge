<template>
    <main class="mx-auto w-full max-w-3xl space-y-6 p-4 md:p-8">
        <header class="border-b border-neutral-200 pb-5 dark:border-neutral-800">
            <h1 class="text-2xl font-semibold">Credits</h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Use credits to generate images. One credit is worth $1.00.
            </p>
        </header>

        <section
            class="space-y-4 rounded-xl border border-neutral-200 bg-white p-6 dark:border-neutral-800 dark:bg-neutral-900"
            aria-labelledby="credits-balance"
        >
            <div>
                <h2 id="credits-balance" class="text-sm text-neutral-500 dark:text-neutral-400">
                    Available balance
                </h2>
                <p class="mt-1 text-3xl font-semibold">
                    {{ formatCredits(balance) }}
                    <span class="text-base font-normal text-neutral-500">credits</span>
                </p>
            </div>

            <p class="text-sm text-neutral-600 dark:text-neutral-300">
                Image generation reserves the estimated cost before starting.
                Credits are returned if a generation fails.
            </p>

            <label
                for="credit-amount"
                class="flex max-w-xs flex-col gap-2 text-sm font-medium"
            >
                Credits to add
                <select
                    id="credit-amount"
                    v-model.number="selectedAmount"
                    class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-neutral-900 outline-none focus:border-neutral-500 disabled:opacity-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                    :disabled="purchaseRequest.processing"
                >
                    <option
                        v-for="amount in props.purchaseAmounts"
                        :key="amount"
                        :value="amount"
                    >
                        {{ amount }} credits
                    </option>
                </select>
            </label>

            <button
                type="button"
                class="rounded-lg bg-neutral-950 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-neutral-950 dark:hover:bg-neutral-200"
                :disabled="purchaseRequest.processing"
                @click="buyCredits"
            >
                {{
                    purchaseRequest.processing
                        ? 'Adding credits...'
                        : `Buy ${selectedAmount} credits`
                }}
            </button>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Demo purchase — no payment will be collected.
            </p>
        </section>
    </main>
</template>

<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useToast } from 'vue-toastification';
import { purchase as purchaseCredits } from '@/routes/credits';

type Props = {
    balance: number;
    purchaseAmounts: number[];
};

type PurchaseRequest = {
    amount: number;
};

type PurchaseResponse = {
    balance: number;
    added_credits: number;
};

const props = defineProps<Props>();
const balance = ref(props.balance);
const selectedAmount = ref(props.purchaseAmounts[0]);
const purchaseRequest = useHttp<PurchaseRequest, PurchaseResponse>({
    amount: selectedAmount.value,
});
const toast = useToast();

function formatCredits(credits: number): string {
    return credits.toLocaleString(undefined, { maximumFractionDigits: 8 });
}

async function buyCredits(): Promise<void> {
    try {
        purchaseRequest.amount = selectedAmount.value;
        const response = await purchaseRequest.post(purchaseCredits().url);
        if (!response) {
            throw new Error('Credit purchase returned no response.');
        }

        balance.value = response.balance;
        toast.success(`${response.added_credits} credits added to your balance.`);
    } catch (error) {
        console.error('Credit purchase failed', error);
        toast.error('Could not add credits. Please try again.');
    }
}
</script>
