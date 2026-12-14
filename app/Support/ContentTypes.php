<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;

/**
 * Definitions for the minimal CMS content modules. Each module is rendered by
 * the generic admin index/edit pages; images attach via named media collections.
 */
final class ContentTypes
{
    /**
     * @return array<string, array{model: class-string, label: string, singular: string, title: string, slugFrom: string|null, sortable: bool, fields: list<array{name: string, label: string, type: string, rules: list<string>}>, media: array<string, array{label: string, multiple: bool, description?: string}>}>
     */
    public static function all(): array
    {
        return [
            'posts' => [
                'model' => Post::class,
                'label' => 'Blog posts',
                'singular' => 'Post',
                'title' => 'title',
                'slugFrom' => 'title',
                'sortable' => false,
                'fields' => [
                    ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
                    ['name' => 'excerpt', 'label' => 'Excerpt', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                    ['name' => 'body', 'label' => 'Body', 'type' => 'longtext', 'rules' => ['nullable', 'string']],
                    ['name' => 'is_published', 'label' => 'Published', 'type' => 'switch', 'rules' => ['boolean']],
                ],
                'media' => [
                    'featured' => ['label' => 'Featured image', 'multiple' => false],
                    'content' => ['label' => 'Content images', 'multiple' => true, 'description' => 'Images used inside the post body.'],
                ],
            ],
            'projects' => [
                'model' => Project::class,
                'label' => 'Projects',
                'singular' => 'Project',
                'title' => 'title',
                'slugFrom' => 'title',
                'sortable' => true,
                'fields' => [
                    ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
                    ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                    ['name' => 'body', 'label' => 'Description', 'type' => 'longtext', 'rules' => ['nullable', 'string']],
                    ['name' => 'is_published', 'label' => 'Published', 'type' => 'switch', 'rules' => ['boolean']],
                ],
                'media' => [
                    'thumbnail' => ['label' => 'Thumbnail', 'multiple' => false],
                    'gallery' => ['label' => 'Project gallery', 'multiple' => true, 'description' => 'Drag to reorder.'],
                ],
            ],
            'services' => [
                'model' => Service::class,
                'label' => 'Services',
                'singular' => 'Service',
                'title' => 'title',
                'slugFrom' => 'title',
                'sortable' => true,
                'fields' => [
                    ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:200']],
                    ['name' => 'summary', 'label' => 'Summary', 'type' => 'textarea', 'rules' => ['nullable', 'string', 'max:1000']],
                    ['name' => 'body', 'label' => 'Description', 'type' => 'longtext', 'rules' => ['nullable', 'string']],
                    ['name' => 'ideal_for', 'label' => 'Ideal for (e.g. "Concerts, church services and large gatherings")', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:200']],
                    ['name' => 'is_published', 'label' => 'Published', 'type' => 'switch', 'rules' => ['boolean']],
                ],
                'media' => [
                    'image' => ['label' => 'Service image', 'multiple' => false],
                ],
            ],
            'testimonials' => [
                'model' => Testimonial::class,
                'label' => 'Testimonials',
                'singular' => 'Testimonial',
                'title' => 'author_name',
                'slugFrom' => null,
                'sortable' => true,
                'fields' => [
                    ['name' => 'author_name', 'label' => 'Name', 'type' => 'text', 'rules' => ['required', 'string', 'max:150']],
                    ['name' => 'author_role', 'label' => 'Role / organization', 'type' => 'text', 'rules' => ['nullable', 'string', 'max:150']],
                    ['name' => 'quote', 'label' => 'Quote', 'type' => 'textarea', 'rules' => ['required', 'string', 'max:2000']],
                    ['name' => 'is_published', 'label' => 'Published', 'type' => 'switch', 'rules' => ['boolean']],
                ],
                'media' => [
                    'photo' => ['label' => 'Photo (optional)', 'multiple' => false],
                ],
            ],
        ];
    }

    /** @return array{model: class-string, label: string, singular: string, title: string, slugFrom: string|null, sortable: bool, fields: list<array{name: string, label: string, type: string, rules: list<string>}>, media: array<string, array{label: string, multiple: bool, description?: string}>} */
    public static function get(string $type): array
    {
        return self::all()[$type] ?? abort(404);
    }
}
