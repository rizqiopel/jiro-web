<?php

namespace App\Contracts;

interface Seoable
{
    public function seoTitle(): string;

    public function seoDescription(): string;

    public function seoCanonicalUrl(): string;

    public function seoImageUrl(): ?string;

    public function seoSchemaType(): string;

    public function seoShouldIndex(): bool;
}
