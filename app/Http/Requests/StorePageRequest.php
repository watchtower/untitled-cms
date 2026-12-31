<?php

namespace App\Http\Requests;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! $this->user()->can('create', Page::class)) {
            return false;
        }

        // Creating a page that is live straight away is publishing it.
        return $this->input('status') !== 'published'
            || $this->user()->can('publish', Page::class);
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:255', Rule::unique(Page::class, 'slug')],
            'content' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'template' => 'nullable|string',
            'parent_id' => 'nullable|exists:pages,_id',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:255',
        ];
    }
}
