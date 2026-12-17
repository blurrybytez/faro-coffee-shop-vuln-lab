<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Repositories\CategoryRepository;
use Faro\Repositories\ProductRepository;

final class PublicController extends BaseController
{
    public function home(): void
    {
        $products = new ProductRepository();
        $categories = new CategoryRepository();
        $this->view('home', [
            'title' => 'Faro Store — Coffee and objects for a slower home',
            'featured' => $products->featured(6),
            'categories' => $categories->all(),
        ]);
    }

    public function catalog(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $categorySlug = trim((string) ($_GET['category'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'featured');
        if (!in_array($sort, ['featured', 'price_asc', 'price_desc', 'newest'], true)) {
            $sort = 'featured';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $categories = new CategoryRepository();
        $activeCategory = $categorySlug !== '' ? $categories->findBySlug($categorySlug) : null;

        $result = (new ProductRepository())->catalog($q, $categorySlug, $sort, $page);
        $this->view('catalog', [
            'title' => 'Catalog — Faro Store',
            'q' => $q,
            'categorySlug' => $categorySlug,
            'activeCategory' => $activeCategory,
            'sort' => $sort,
            'categories' => $categories->all(),
            'products' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'perPage' => $result['perPage'],
        ]);
    }

    public function product(array $params): void
    {
        $repo = new ProductRepository();
        $product = $repo->findActiveBySlug($params['slug'] ?? '');
        if ($product === null) {
            $this->notFound(
                "We couldn't find that product",
                'It may no longer be available or the link may have changed.',
                '/products',
                'Back to the catalog'
            );
        }
        $related = $repo->related((int) $product['categoria_id'], (int) $product['id'], 4);
        $this->view('product', [
            'title' => $product['nombre'] . ' — Faro Store',
            'product' => $product,
            'related' => $related,
        ]);
    }
}
