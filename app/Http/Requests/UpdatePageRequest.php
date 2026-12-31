<?php

namespace App\Http\Requests;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('page');

        if (! $page || ! $this->user()->can('update', $page)) {
            return false;
        }

        // Editing a live page keeps needing only pages.edit; changing whether it is
        // live (publishing or unpublishing) also needs pages.publish.
        return ! $page->wouldChangePublishState($this->input('status'))
            || $this->user()->can('publish', $page);
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:255', Rule::unique(Page::class, 'slug')->ignore($this->route('page'))],
            'content' => 'nullable|string',
            'status' => 'required|in:draft,published',
            'template' => 'nullable|string',
            'parent_id' => 'nullable|exists:pages,_id',
            'seo_title' => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:255',
        ];
    }
}
