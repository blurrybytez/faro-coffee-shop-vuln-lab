<?php
declare(strict_types=1);

namespace Faro\Controllers;

use Faro\Repositories\CategoryRepository;
use Faro\Repositories\OrderRepository;
use Faro\Repositories\ProductRepository;
use Faro\Services\ImportService;
use Faro\Services\StatusTransitionException;

final class AdminController extends BaseController
{
    private function admin(): array
    {
        return $this->requireRole('administrador');
    }

    private function validStatuses(): array
    {
        return ['pendiente', 'preparando', 'enviado', 'entregado', 'cancelado'];
    }

    private function findProductOr404(int $id): array
    {
        $product = (new ProductRepository())->find($id);
        if ($product === null) {
            $this->notFound("We couldn't find that product", 'It may no longer exist in the catalog.', '/admin/products', 'Back to products');
        }
        return $product;
    }

    public function dashboard(): void
    {
        $this->admin();
        $orders = new OrderRepository();
        $products = new ProductRepository();
        $this->view('admin/dashboard', [
            'title' => 'Overview — Faro Store',
            'pendingCount' => $orders->pendingCount(),
            'totalOrders' => $orders->totalOrders(),
            'salesToday' => $orders->salesToday(),
            'activeProducts' => $products->activeCount(),
            'recentOrders' => $orders->recentOrders(5),
            'lowStock' => $products->lowStock(4),
        ], 'admin');
    }

    public function products(): void
    {
        $this->admin();
        $this->view('admin/products/index', [
            'title' => 'Products — Faro Store',
            'products' => (new ProductRepository())->allAdmin(),
        ], 'admin');
    }

    public function productCreate(): void
    {
        $this->admin();
        $categories = (new CategoryRepository())->all();
        $old = [
            'sku' => '', 'nombre' => '', 'categoria_id' => (string) ($categories[0]['id'] ?? ''),
            'precio' => '', 'stock' => '0', 'descripcion_corta' => '', 'descripcion_larga' => '', 'destacado' => 0,
        ];
        $this->view('admin/products/form', [
            'title' => 'New product — Faro Store',
            'product' => null,
            'categories' => $categories,
            'old' => $old,
            'errors' => [],
        ], 'admin');
    }

    public function productStore(): void
    {
        $this->admin();
        $this->requireCsrf();
        $categories = (new CategoryRepository())->all();
        [$data, $errors, $old, $newImageExt] = $this->validateProduct($_POST, $_FILES['imagen'] ?? [], null);

        if ($errors === []) {
            if ($newImageExt !== null) {
                $imagePath = $this->storeUploadedImage($_FILES['imagen'], $newImageExt);
                if ($imagePath === null) {
                    $errors['imagen'] = 'We could not save the image';
                } else {
                    $data['imagen'] = $imagePath;
                }
            }
        }

        if ($errors !== []) {
            $this->view('admin/products/form', [
                'title' => 'New product — Faro Store',
                'product' => null,
                'categories' => $categories,
                'old' => $old,
                'errors' => $errors,
            ], 'admin');
            return;
        }

        $repo = new ProductRepository();
        $data['slug'] = $repo->uniqueSlug($data['nombre']);
        $data['activo'] = 1;
        $repo->create($data);
        flash('success', 'The product was created successfully');
        $this->redirect('/admin/products');
    }

    public function productEdit(array $params): void
    {
        $this->admin();
        $product = $this->findProductOr404((int) ($params['id'] ?? 0));
        $this->view('admin/products/form', [
            'title' => 'Edit ' . $product['nombre'] . ' — Faro Store',
            'product' => $product,
            'categories' => (new CategoryRepository())->all(),
            'old' => $this->oldFromProduct($product),
            'errors' => [],
        ], 'admin');
    }

    public function productUpdate(array $params): void
    {
        $this->admin();
        $this->requireCsrf();
        $product = $this->findProductOr404((int) ($params['id'] ?? 0));
        $categories = (new CategoryRepository())->all();
        [$data, $errors, $old, $newImageExt] = $this->validateProduct($_POST, $_FILES['imagen'] ?? [], $product);

        if ($errors === []) {
            if ($newImageExt !== null) {
                $imagePath = $this->storeUploadedImage($_FILES['imagen'], $newImageExt);
                if ($imagePath === null) {
                    $errors['imagen'] = 'We could not save the image';
                } else {
                    $data['imagen'] = $imagePath;
                }
            }
        }

        if ($errors !== []) {
            $this->view('admin/products/form', [
                'title' => 'Edit ' . $product['nombre'] . ' — Faro Store',
                'product' => $product,
                'categories' => $categories,
                'old' => $old,
                'errors' => $errors,
            ], 'admin');
            return;
        }

        (new ProductRepository())->update((int) $product['id'], $data);
        flash('success', 'We saved the product changes');
        $this->redirect('/admin/products');
    }

    public function productDeactivate(array $params): void
    {
        $this->admin();
        $this->requireCsrf();
        $product = $this->findProductOr404((int) ($params['id'] ?? 0));
        (new ProductRepository())->setActive((int) $product['id'], false);
        flash('success', 'The product is now inactive');
        $this->redirect('/admin/products');
    }

    public function productActivate(array $params): void
    {
        $this->admin();
        $this->requireCsrf();
        $product = $this->findProductOr404((int) ($params['id'] ?? 0));
        (new ProductRepository())->setActive((int) $product['id'], true);
        flash('success', 'The product is published again');
        $this->redirect('/admin/products');
    }

    public function orders(): void
    {
        $this->admin();
        $estado = trim((string) ($_GET['status'] ?? ''));
        $q = trim((string) ($_GET['q'] ?? ''));
        $errors = [];
        $orders = [];
        if ($estado !== '' && !in_array($estado, $this->validStatuses(), true)) {
            $errors[] = 'Invalid status';
        } else {
            $orders = (new OrderRepository())->allAdmin($estado, $q);
        }
        $this->view('admin/orders/index', [
            'title' => 'Orders — Faro Store',
            'orders' => $orders,
            'estado' => $estado,
            'q' => $q,
            'errors' => $errors,
        ], 'admin');
    }

    public function orderShow(array $params): void
    {
        $this->admin();
        $repo = new OrderRepository();
        $order = $repo->findByNumeroForAdmin($params['numero'] ?? '');
        if ($order === null) {
            $this->notFound("We couldn't find that order", 'Check the order number and try again.', '/admin/orders', 'Back to orders');
        }
        $this->view('admin/orders/show', [
            'title' => 'Order ' . $order['numero'] . ' — Faro Store',
            'order' => $order,
            'items' => $repo->items((int) $order['id']),
            'transitions' => OrderRepository::transitions(),
            'validStatuses' => $this->validStatuses(),
        ], 'admin');
    }

    public function orderStatus(array $params): void
    {
        $this->admin();
        $this->requireCsrf();
        $repo = new OrderRepository();
        $numero = $params['numero'] ?? '';
        $order = $repo->findByNumeroForAdmin($numero);
        if ($order === null) {
            $this->notFound("We couldn't find that order", 'Check the order number and try again.', '/admin/orders', 'Back to orders');
        }
        $newStatus = (string) ($_POST['estado'] ?? '');
        try {
            $updated = $repo->updateStatus($numero, $newStatus);
            flash('success', 'The order is now ' . status_label($updated['estado']));
            $this->redirect('/admin/orders/' . rawurlencode($numero));
        } catch (StatusTransitionException $e) {
            flash('error', $e->getMessage());
            $this->redirect('/admin/orders/' . rawurlencode($numero));
        }
    }

    public function importForm(): void
    {
        $this->admin();
        $this->view('admin/import', [
            'title' => 'Import products — Faro Store',
            'result' => null,
        ], 'admin');
    }

    public function importStore(): void
    {
        $admin = $this->admin();
        $this->requireCsrf();
        $result = (new ImportService())->import($_FILES['archivo'] ?? [], (int) $admin['id']);
        $this->view('admin/import', [
            'title' => 'Import products — Faro Store',
            'result' => $result,
        ], 'admin');
    }

    private function oldFromProduct(array $product): array
    {
        return [
            'sku' => $product['sku'],
            'nombre' => $product['nombre'],
            'categoria_id' => (string) $product['categoria_id'],
            'precio' => number_format((float) $product['precio'], 2, '.', ''),
            'stock' => (string) $product['stock'],
            'descripcion_corta' => $product['descripcion_corta'],
            'descripcion_larga' => $product['descripcion_larga'],
            'destacado' => (int) $product['destacado'],
        ];
    }

    /** @return array{0: array, 1: array, 2: array, 3: ?string} */
    private function validateProduct(array $post, array $file, ?array $existing): array
    {
        $errors = [];
        $categories = new CategoryRepository();
        $repo = new ProductRepository();

        $old = [
            'sku' => trim((string) ($post['sku'] ?? '')),
            'nombre' => trim((string) ($post['nombre'] ?? '')),
            'categoria_id' => trim((string) ($post['categoria_id'] ?? '')),
            'precio' => trim((string) ($post['precio'] ?? '')),
            'stock' => trim((string) ($post['stock'] ?? '')),
            'descripcion_corta' => trim((string) ($post['descripcion_corta'] ?? '')),
            'descripcion_larga' => trim((string) ($post['descripcion_larga'] ?? '')),
            'destacado' => isset($post['destacado']) ? 1 : 0,
        ];

        $sku = $existing !== null ? $existing['sku'] : strtoupper($old['sku']);
        if ($existing === null) {
            if (!preg_match('/^[A-Z0-9-]{4,20}$/', $sku)) {
                $errors['sku'] = 'SKU must be 4 to 20 alphanumeric characters or hyphens';
            } elseif ($repo->skuExists($sku)) {
                $errors['sku'] = 'A product with that SKU already exists';
            }
        }
        $old['sku'] = $sku;

        $nameLen = mb_strlen($old['nombre']);
        if ($nameLen < 3 || $nameLen > 80) {
            $errors['nombre'] = 'Name must be between 3 and 80 characters';
        }

        $categoryId = (int) $old['categoria_id'];
        if ($categoryId <= 0 || $categories->find($categoryId) === null) {
            $errors['categoria_id'] = 'Select a valid category';
        }

        $priceRaw = $old['precio'];
        $price = null;
        if (is_numeric($priceRaw) && (float) $priceRaw <= 0) {
            $errors['precio'] = 'Price must be greater than 0';
        } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $priceRaw)) {
            $errors['precio'] = 'Enter a valid price';
        } else {
            $price = (float) $priceRaw;
            if ($price > 99999.99) {
                $errors['precio'] = 'Price cannot exceed S/ 99,999.99';
            }
        }

        $stock = null;
        if (!preg_match('/^\d+$/', $old['stock']) || (int) $old['stock'] > 9999) {
            $errors['stock'] = 'Stock must be a whole number between 0 and 9999';
        } else {
            $stock = (int) $old['stock'];
        }

        $shortLen = mb_strlen($old['descripcion_corta']);
        if ($shortLen < 10 || $shortLen > 160) {
            $errors['descripcion_corta'] = 'Short description must be between 10 and 160 characters';
        }
        if (mb_strlen($old['descripcion_larga']) > 2000) {
            $errors['descripcion_larga'] = 'Long description cannot exceed 2000 characters';
        }

        $newImageExt = null;
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_NO_FILE) {
            if ($uploadError !== UPLOAD_ERR_OK) {
                $errors['imagen'] = 'We could not receive the image';
            } elseif ((int) ($file['size'] ?? 0) > 1024 * 1024) {
                $errors['imagen'] = 'The image cannot exceed 1 MB';
            } else {
                $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $errors['imagen'] = 'The image must be JPG, PNG or WebP';
                } elseif (@getimagesize((string) ($file['tmp_name'] ?? '')) === false) {
                    $errors['imagen'] = 'The image is not valid';
                } else {
                    $newImageExt = $ext === 'jpeg' ? 'jpg' : $ext;
                }
            }
        }

        $data = [
            'sku' => $sku,
            'nombre' => $old['nombre'],
            'categoria_id' => $categoryId,
            'precio' => $price ?? 0.0,
            'stock' => $stock ?? 0,
            'descripcion_corta' => $old['descripcion_corta'],
            'descripcion_larga' => $old['descripcion_larga'],
            'imagen' => $existing['imagen'] ?? '/assets/img/products/default.svg',
            'destacado' => (int) $old['destacado'],
            'activo' => $existing !== null ? (int) $existing['activo'] : 1,
        ];

        return [$data, $errors, $old, $newImageExt];
    }

    private function storeUploadedImage(array $file, string $ext): ?string
    {
        $dir = config('uploads_dir') . '/products';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $name = bin2hex(random_bytes(10)) . '.' . $ext;
        $target = $dir . '/' . $name;
        if (!move_uploaded_file((string) ($file['tmp_name'] ?? ''), $target)) {
            return null;
        }
        return '/uploads/products/' . $name;
    }
}
