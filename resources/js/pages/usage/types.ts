export type Usage = {
    input_text_tokens?: number;
    input_image_tokens?: number;
    output_tokens?: number;
    reasoning_tokens?: number;
};

export type HistoryItem = {
    id: string;
    title: string;
    status: string;
    image_url: string | null;
    size: string;
    quality: string;
    time: string;
    updated_at: string | null;
    estimated_cost: number;
    actual_cost: number | null;
};

export type HistoryDetails = HistoryItem & {
    usage: Usage | null;
};

export type PaginationMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type HistoryResponse = {
    data: HistoryItem[];
    meta: PaginationMeta;
};

export type HistoryDetailsResponse = {
    data: HistoryDetails;
};
