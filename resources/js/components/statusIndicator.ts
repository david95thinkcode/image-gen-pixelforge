export function getStatusIndicator(status: string): {
    label: string;
    className: string;
    classicDotClassName: string | null;
    classicSpinnerClassName: string | null;
} {
    const normalizedStatus = status.trim().toLowerCase().replace(/[\s-]/g, '_');

    if (['pending', 'queued'].includes(normalizedStatus)) {
        return {
            label: 'Pending',
            className: 'size-3 animate-pulse rounded-full bg-amber-500',
            classicDotClassName:
                'size-2 animate-pulse rounded-full bg-amber-500',
            classicSpinnerClassName: null,
        };
    }

    if (['processing', 'in_progress'].includes(normalizedStatus)) {
        return {
            label: 'In progress',
            className:
                'size-2 animate-pulse rounded-full bg-blue-500 ring-2 ring-blue-300 dark:ring-blue-700',
            classicDotClassName: null,
            classicSpinnerClassName: 'text-blue-600 dark:text-blue-400',
        };
    }

    if (
        ['success', 'succeeded', 'complete', 'completed'].includes(
            normalizedStatus,
        )
    ) {
        return {
            label: 'Completed',
            className: 'size-2 rounded-full bg-emerald-500',
            classicDotClassName: null,
            classicSpinnerClassName: null,
        };
    }

    if (['failed', 'failure', 'error'].includes(normalizedStatus)) {
        return {
            label: 'Failed',
            className: 'size-2 rounded-full bg-red-500',
            classicDotClassName: null,
            classicSpinnerClassName: null,
        };
    }

    return {
        label: 'Unknown status',
        className: 'size-2 rounded-full bg-neutral-400',
        classicDotClassName: null,
        classicSpinnerClassName: null,
    };
}

export function getClassicStatusLabel(status: string): string {
    const normalized = status.trim().toLowerCase();

    if (normalized === 'queued') {
        return 'Queued';
    }

    if (normalized === 'pending') {
        return 'Pending';
    }

    if (['processing', 'in_progress'].includes(normalized)) {
        return 'In progress';
    }

    if (
        ['success', 'succeeded', 'complete', 'completed'].includes(normalized)
    ) {
        return 'Completed';
    }

    if (['failed', 'failure', 'error'].includes(normalized)) {
        return 'Failed';
    }

    return status;
}

export function getClassicStatusColor(status: string): string {
    const normalized = status.trim().toLowerCase();

    if (
        ['success', 'succeeded', 'complete', 'completed'].includes(normalized)
    ) {
        return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300';
    }

    if (['failed', 'failure', 'error'].includes(normalized)) {
        return 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300';
    }

    if (normalized === 'queued') {
        return 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300';
    }

    if (normalized === 'pending') {
        return 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300';
    }

    if (['processing', 'in_progress'].includes(normalized)) {
        return 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300';
    }

    return 'bg-neutral-100 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300';
}
