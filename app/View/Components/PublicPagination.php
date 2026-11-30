<?php

declare(strict_types=1);

namespace App\View\Components;

use Illuminate\Contracts\Pagination\LengthAwarePaginator as PaginatorContract;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Server-rendered pagination for the public news index (artboard
 * 08-noticias-index): brand-styled, 44px touch targets, aria-current on the
 * active page and no JavaScript.
 */
class PublicPagination extends Component
{
    public function __construct(public PaginatorContract $articles)
    {
    }

    public function render(): View
    {
        return view('components.public-pagination');
    }
}
