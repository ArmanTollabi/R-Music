<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Closure;
use App\Rules\TemporaryUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->input('slug');

        $this->merge([
            'slug' => filled($slug) ? (Category::normalizeSlug((string) $slug) ?: null) : null,
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category');
        $category = $category instanceof Category ? $category : null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($category?->getKey())],
            // فقط دسته‌ی اصلی می‌تواند والد باشد (دو سطح).
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                function (string $attribute, mixed $value, Closure $fail) use ($category) {
                    if ($category === null) {
                        return;
                    }

                    if ((int) $value === $category->getKey()) {
                        $fail(__('admin.errors.category_self_parent'));
                    } elseif ($category->children()->exists()) {
                        $fail(__('admin.errors.category_has_children'));
                    }
                },
            ],
            'cover_token' => ['nullable', 'string', new TemporaryUpload($this->user())],
            'remove_cover' => ['nullable', 'boolean'],
            'meta_description' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return __('admin.fields');
    }
}
