<?php

namespace App\Contracts;

interface LlmIndexable
{
    public function llmTitle(): string;

    public function llmUrl(): string;

    public function llmSummary(): string;

    public function llmMarkdownBody(): string;
}
