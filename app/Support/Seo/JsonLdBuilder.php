<?php

namespace App\Support\Seo;

use App\Contracts\Seoable;
use App\Models\Entry;

class JsonLdBuilder
{
    /**
     * @param  array{name?: string, logo?: string|null, tagline?: string}  $branding
     * @param  array<string, string|null>  $siteProfile
     * @param  array{key?: string, organization_schema?: string}  $preset
     * @param  list<array{name: string, url: string}>  $breadcrumbs
     */
    public function buildScriptPayload(
        array $branding,
        array $siteProfile,
        array $preset,
        ?Entry $entry = null,
        array $breadcrumbs = [],
        ?Seoable $seoEntity = null,
    ): string {
        $brandName = (string) ($branding['name'] ?? config('app.name', 'Jiro Web'));
        $brandLogo = $branding['logo'] ?? null;
        $homeUrl = route('home');
        $orgId = rtrim($homeUrl, '/').'/#organization';
        $websiteId = rtrim($homeUrl, '/').'/#website';
        $language = str_replace('_', '-', app()->getLocale());

        $organization = [
            '@type' => (string) ($preset['organization_schema'] ?? 'Organization'),
            '@id' => $orgId,
            'name' => $brandName,
            'url' => $homeUrl,
            'logo' => url($brandLogo ?: '/jiro-icon.svg'),
        ];

        $orgDescription = $siteProfile['site_description'] ?? $branding['tagline'] ?? null;
        if (is_string($orgDescription) && trim($orgDescription) !== '') {
            $organization['description'] = trim($orgDescription);
        }

        if (! empty($siteProfile['public_email'])) {
            $organization['email'] = $siteProfile['public_email'];
        }

        if (! empty($siteProfile['address'])) {
            $organization['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $siteProfile['address'],
            ];
        }

        $sameAs = array_values(array_filter([
            $siteProfile['social_instagram'] ?? null,
            $siteProfile['social_youtube'] ?? null,
            $siteProfile['social_facebook'] ?? null,
            $siteProfile['social_tiktok'] ?? null,
            $siteProfile['social_x'] ?? null,
            $siteProfile['social_linkedin'] ?? null,
        ], fn ($url): bool => is_string($url) && trim($url) !== ''));

        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        $website = [
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => $homeUrl,
            'name' => $brandName,
            'inLanguage' => $language,
            'publisher' => ['@id' => $orgId],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('public.posts.index').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        $graph = [$organization, $website];

        if ($breadcrumbs !== []) {
            $listItems = [];
            foreach ($breadcrumbs as $index => $crumb) {
                $listItems[] = [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'],
                ];
            }
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => $listItems,
            ];
        }

        if ($entry !== null) {
            $canonical = $entry->seoCanonicalUrl();
            $entity = [
                '@type' => $entry->seoSchemaType(),
                '@id' => $canonical.'#entity',
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $canonical,
                ],
                'headline' => $entry->title,
                'name' => $entry->title,
                'description' => $entry->seoDescription(),
                'url' => $canonical,
                'inLanguage' => $language,
                'isPartOf' => ['@id' => $websiteId],
                'publisher' => ['@id' => $orgId],
            ];

            if (is_string($entry->tldr) && trim($entry->tldr) !== '') {
                $entity['abstract'] = trim($entry->tldr);
            }

            if ($entry->published_at !== null) {
                $entity['datePublished'] = $entry->published_at->toAtomString();
            }

            if ($entry->updated_at !== null) {
                $entity['dateModified'] = $entry->updated_at->toAtomString();
            }

            if ($entry->relationLoaded('author') && $entry->author !== null) {
                $entity['author'] = [
                    '@type' => 'Person',
                    'name' => $entry->author->name,
                ];
            }

            $imageUrl = $entry->seoImageUrl();
            if ($imageUrl !== null) {
                $entity['image'] = [$imageUrl];
            }

            if ($entry->relationLoaded('tags') && $entry->tags->isNotEmpty()) {
                $entity['keywords'] = $entry->tags->pluck('name')->implode(', ');
            }

            if (is_array($entry->sources) && $entry->sources !== []) {
                $citations = [];
                foreach ($entry->sources as $source) {
                    if (! empty($source['title']) && ! empty($source['url'])) {
                        $citations[] = [
                            '@type' => 'CreativeWork',
                            'name' => $source['title'],
                            'url' => $source['url'],
                        ];
                    }
                }
                if ($citations !== []) {
                    $entity['citation'] = $citations;
                }
            }

            $graph[] = $entity;

            if (is_array($entry->faqs) && $entry->faqs !== []) {
                $questions = [];
                foreach ($entry->faqs as $faq) {
                    if (! empty($faq['question']) && ! empty($faq['answer'])) {
                        $questions[] = [
                            '@type' => 'Question',
                            'name' => $faq['question'],
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $faq['answer'],
                            ],
                        ];
                    }
                }
                if ($questions !== []) {
                    $graph[] = [
                        '@type' => 'FAQPage',
                        '@id' => $canonical.'#faq',
                        'mainEntity' => $questions,
                    ];
                }
            }
        } elseif ($seoEntity !== null) {
            $canonical = $seoEntity->seoCanonicalUrl();
            $entity = [
                '@type' => $seoEntity->seoSchemaType(),
                '@id' => $canonical.'#entity',
                'name' => $seoEntity->seoTitle(),
                'description' => $seoEntity->seoDescription(),
                'url' => $canonical,
                'inLanguage' => $language,
                'isPartOf' => ['@id' => $websiteId],
                'publisher' => ['@id' => $orgId],
            ];
            $imageUrl = $seoEntity->seoImageUrl();
            if ($imageUrl !== null) {
                $entity['image'] = [$imageUrl];
            }
            $graph[] = $entity;
        }

        $encoded = json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return is_string($encoded) ? str_replace('</', '<\/', $encoded) : '{}';
    }
}
