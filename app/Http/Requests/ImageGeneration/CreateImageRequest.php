<?php

namespace App\Http\Requests\ImageGeneration;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateImageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Closure|ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'prompt' => [
                'required',
                Rule::string()->max(300),
            ],
            'quality' => [
                'required',
                Rule::string()->max(10),
                Rule::in(['low', 'medium', 'high']),
            ],
            'size' => [
                Rule::string()->max(12),
                Rule::in(['1024x1024', '1536x1024', '1024x1536']),
            ],
            'reference_images' => [
                'sometimes',
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_array($value)) {
                        return;
                    }

                    $referenceImages = array_filter(
                        $value,
                        static fn (mixed $url): bool => is_string($url) && $url !== '',
                    );

                    if (mb_strlen(implode(',', $referenceImages)) > 255) {
                        $fail('The comma-separated reference image URLs may not exceed 255 characters.');
                    }
                },
            ],
            'reference_images.*' => ['required', 'string', 'url', 'max:2048'],
        ];
    }
}
