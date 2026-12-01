export type HistoryItem = {
    id: string;
    title: string;
    time: string;
    status: string;
    recentUpdate: ChatUpdate|null;
};

export type GenerationResponse = {
    data: {
        id: string;
        title: string,
        time: string,
        status: string;
        image_url: string | null;
        count: number;
        prompt: string;
        cost: string;
    }
}

export type GenerationRequest = {
    prompt: string,
    size: string,
    quality: string,
    reference_images: string[],
}

export type GenerationEstimateResponse = {
    data: {
        input_text_tokens: {
            tokens_count: number;
            cost: number;
        }
        input_image_tokens: {
            tokens_count: number;
            cost: number;
            input_images: string[];
        };
        output_tokens: {
            tokens_count: number;
            cost: number;
        };
        reasoning_tokens: {
            tokens_count: number;
            cost: number;
        };
        total_cost: number;
        credits_required: number;
        credits_balance: number;
        can_afford: boolean;
    };
    message: string;
};

export type ChatListResponse = {
    data: HistoryItem[];
};

export type ChatDetails = {
    id: string;
    title: string;
    status: string;
    image_url: string | null;
    is_active: boolean;
    time: string;
    actual_cost: number | null;
    estimated_cost: number;
};

export type ChatDetailsResponse = {
    data: ChatDetails;
};

export type ChatUpdate = {
    id: string,
    status: string,
    image_url: string | null,
    updated_at: string | null,
    cost: number | null,
}
