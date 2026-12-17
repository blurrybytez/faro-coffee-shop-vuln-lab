<?php
declare(strict_types=1);

namespace Faro\Services;

use Faro\Repositories\CategoryRepository;
use Faro\Repositories\ProductRepository;
use Throwable;
use ZipArchive;

final class ImportService
{
    private const MAX_ZIP_BYTES = 5 * 1024 * 1024;
    private const MAX_ROWS = 200;
    private const MAX_IMAGE_BYTES = 1024 * 1024;
    private const HEADERS = ['sku', 'name', 'category', 'price', 'stock', 'short_description', 'long_description', 'image'];
    private const IMAGE_TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    /** @return array{ok: bool, errors: string[], products: int} */
    public function import(array $file, int $adminId): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->fail(['Select a ZIP file to import.']);
        }
        if ((int) $file['size'] > self::MAX_ZIP_BYTES) {
            $originalName = (string) ($file['name'] ?? 'import.zip');
            $this->logImport($adminId, $originalName, 0, 0, 'rejected', ['The file exceeds the 5 MB limit']);
            return $this->fail(['The file exceeds the 5 MB limit']);
        }

        $zip = new ZipArchive();
        $opened = $zip->open((string) $file['tmp_name']);
        if ($opened !== true) {
            $this->logImport($adminId, (string) ($file['name'] ?? 'file'), 0, 0, 'rejected', ['The file must be a ZIP']);
            return $this->fail(['The file must be a ZIP']);
        }

        try {
            $originalName = (string) ($file['name'] ?? 'import.zip');
            if ($zip->locateName('products.csv') === false) {
                $errors = ['The archive does not contain products.csv at its root'];
                $this->logImport($adminId, $originalName, 0, 0, 'rejected', $errors);
                return $this->fail($errors);
            }

            $csv = $zip->getFromName('products.csv');
            $parsed = $this->parseCsv((string) $csv);
            if ($parsed['errors'] !== []) {
                $this->logImport($adminId, $originalName, count($parsed['rows']), 0, 'rejected', $parsed['errors']);
                return $this->fail($parsed['errors']);
            }

            $categories = [];
            foreach ((new CategoryRepository())->all() as $category) {
                $categories[mb_strtolower($category['nombre'])] = $category;
                $categories[mb_strtolower($category['slug'])] = $category;
            }

            $productRepo = new ProductRepository();
            $errors = [];
            $seenSkus = [];
            $rows = [];

            foreach ($parsed['rows'] as $rowNumber => $raw) {
                $rowErrors = [];
                $row = [
                    'sku' => strtoupper(trim($raw['sku'] ?? '')),
                    'nombre' => trim($raw['name'] ?? ''),
                    'categoria' => trim($raw['category'] ?? ''),
                    'precio' => trim($raw['price'] ?? ''),
                    'stock' => trim($raw['stock'] ?? ''),
                    'descripcion_corta' => trim($raw['short_description'] ?? ''),
                    'descripcion_larga' => trim($raw['long_description'] ?? ''),
                    'imagen' => trim($raw['image'] ?? ''),
                ];
                $prefix = 'Row ' . ($rowNumber + 1) . ': ';

                if (!preg_match('/^[A-Z0-9-]{4,20}$/', $row['sku'])) {
                    $rowErrors[] = $prefix . 'SKU must be 4 to 20 alphanumeric characters or hyphens';
                } else {
                    $skuKey = strtolower($row['sku']);
                    if (isset($seenSkus[$skuKey])) {
                        $rowErrors[] = $prefix . 'SKU ' . $row['sku'] . ' is repeated in the file';
                    } elseif ($productRepo->skuExists($row['sku'])) {
                        $rowErrors[] = $prefix . 'SKU ' . $row['sku'] . ' already exists';
                    }
                    $seenSkus[$skuKey] = true;
                }

                $nameLen = mb_strlen($row['nombre']);
                if ($nameLen < 3 || $nameLen > 80) {
                    $rowErrors[] = $prefix . 'name must be between 3 and 80 characters';
                }

                $categoryKey = mb_strtolower($row['categoria']);
                if ($categoryKey === '' || !isset($categories[$categoryKey])) {
                    $rowErrors[] = $prefix . "category '" . $row['categoria'] . "' does not exist";
                }

                if (!preg_match('/^-?\d+(\.\d+)?$/', $row['precio'])) {
                    $rowErrors[] = $prefix . 'price is not valid';
                } else {
                    $price = (float) $row['precio'];
                    if ($price <= 0) {
                        $rowErrors[] = $prefix . 'price must be greater than 0';
                    } elseif ($price > 99999.99 || !preg_match('/^\d+(\.\d{1,2})?$/', $row['precio'])) {
                        $rowErrors[] = $prefix . 'price is not valid';
                    }
                }

                if (!preg_match('/^\d+$/', $row['stock']) || (int) $row['stock'] > 9999) {
                    $rowErrors[] = $prefix . 'stock must be a whole number between 0 and 9999';
                }

                $shortLen = mb_strlen($row['descripcion_corta']);
                if ($shortLen < 10 || $shortLen > 160) {
                    $rowErrors[] = $prefix . 'short description must be between 10 and 160 characters';
                }
                if (mb_strlen($row['descripcion_larga']) > 2000) {
                    $rowErrors[] = $prefix . 'long description cannot exceed 2000 characters';
                }

                if ($row['imagen'] !== '') {
                    if (!preg_match('#^images/[A-Za-z0-9][A-Za-z0-9._-]*$#', $row['imagen']) || str_contains($row['imagen'], '..')) {
                        $rowErrors[] = $prefix . 'image path is not valid';
                    } elseif ($zip->locateName($row['imagen']) === false) {
                        $rowErrors[] = $prefix . 'the referenced image does not exist in the ZIP';
                    } else {
                        $stat = $zip->statName($row['imagen']);
                        $ext = strtolower(pathinfo($row['imagen'], PATHINFO_EXTENSION));
                        if (!isset(self::IMAGE_TYPES[$ext])) {
                            $rowErrors[] = $prefix . 'the image must be JPG, PNG or WebP';
                        } elseif ($stat !== false && (int) $stat['size'] > self::MAX_IMAGE_BYTES) {
                            $rowErrors[] = $prefix . 'the image exceeds the 1 MB limit';
                        } elseif (config('profile') === 'fixed') {
                            $bytes = $zip->getFromName($row['imagen']);
                            if ($bytes === false || @getimagesizefromstring($bytes) === false) {
                                $rowErrors[] = $prefix . 'the image is not valid';
                            }
                        }
                    }
                }

                if ($rowErrors !== []) {
                    array_push($errors, ...$rowErrors);
                    continue;
                }

                $row['categoria_id'] = (int) $categories[$categoryKey]['id'];
                $rows[] = $row;
            }

            if (config('profile') === 'fixed') {
                $allowed = ['products.csv' => true];
                foreach ($rows as $row) {
                    if ($row['imagen'] !== '') {
                        $allowed[$row['imagen']] = true;
                    }
                }
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = (string) $zip->getNameIndex($i);
                    if (str_ends_with($name, '/')) {
                        continue;
                    }
                    $stat = $zip->statIndex($i);
                    $mode = $stat !== false ? ((int) $stat['external_attr'] >> 16) & 0170000 : 0;
                    if (!isset($allowed[$name]) || str_contains($name, '..') || str_contains($name, '\\') || $mode === 0120000) {
                        $errors[] = 'The ZIP contains a disallowed entry: ' . $name;
                    }
                }
            }

            if ($errors !== []) {
                $this->logImport($adminId, $originalName, count($parsed['rows']), 0, 'rejected', $errors);
                return $this->fail($errors);
            }

            if (config('profile') === 'fixed') {
                $result = $this->importFixed($zip, $rows, $parsed['rows'], $adminId, $originalName, $productRepo);
            } else {
                $result = $this->importLegacy($zip, $rows, $parsed['rows'], $adminId, $originalName, $productRepo);
            }
            return $result;
        } finally {
            $zip->close();
        }
    }

    private function importLegacy(ZipArchive $zip, array $rows, array $rawRows, int $adminId, string $originalName, ProductRepository $productRepo): array
    {
        $batch = bin2hex(random_bytes(6));
        $baseDir = config('uploads_dir') . '/imports/' . $batch;
        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            return $this->fail(['We could not prepare the import directory']);
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }
            $dest = $baseDir . '/' . $name;
            $dir = dirname($dest);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $in = $zip->getStream($name);
            if ($in === false) {
                continue;
            }
            $out = @fopen($dest, 'wb');
            if ($out !== false) {
                stream_copy_to_stream($in, $out);
                fclose($out);
            }
            fclose($in);
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();
            foreach ($rows as $row) {
                $image = $row['imagen'] !== ''
                    ? '/uploads/imports/' . $batch . '/' . $row['imagen']
                    : '/assets/img/products/default.svg';
                $productRepo->create([
                    'sku' => $row['sku'],
                    'nombre' => $row['nombre'],
                    'slug' => $productRepo->uniqueSlug($row['nombre']),
                    'categoria_id' => $row['categoria_id'],
                    'precio' => (float) $row['precio'],
                    'stock' => (int) $row['stock'],
                    'descripcion_corta' => $row['descripcion_corta'],
                    'descripcion_larga' => $row['descripcion_larga'],
                    'imagen' => $image,
                    'activo' => 1,
                    'destacado' => 0,
                ]);
            }
            $this->recordImport($pdo, $adminId, $originalName, count($rawRows), count($rows));
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->removeDir($baseDir);
            return $this->fail(['We could not complete the import. Check the file and try again.']);
        }

        return ['ok' => true, 'errors' => [], 'products' => count($rows)];
    }

    private function importFixed(ZipArchive $zip, array $rows, array $rawRows, int $adminId, string $originalName, ProductRepository $productRepo): array
    {
        $storage = config('storage_dir') . '/imports';
        if (!is_dir($storage) && !mkdir($storage, 0775, true) && !is_dir($storage)) {
            return $this->fail(['We could not prepare the import directory']);
        }

        $written = [];
        foreach ($rows as $index => $row) {
            if ($row['imagen'] === '') {
                $rows[$index]['imagen_path'] = '/assets/img/products/default.svg';
                continue;
            }
            $bytes = $zip->getFromName($row['imagen']);
            $ext = strtolower(pathinfo($row['imagen'], PATHINFO_EXTENSION));
            if ($bytes === false || !isset(self::IMAGE_TYPES[$ext])) {
                foreach ($written as $path) {
                    @unlink($path);
                }
                return $this->fail(['We could not read one of the images in the ZIP']);
            }
            $filename = bin2hex(random_bytes(10)) . '.' . $ext;
            $path = $storage . '/' . $filename;
            if (file_put_contents($path, $bytes) === false) {
                foreach ($written as $writtenPath) {
                    @unlink($writtenPath);
                }
                return $this->fail(['We could not save the import images']);
            }
            $written[] = $path;
            $rows[$index]['imagen_path'] = '/media/imports/' . $filename;
        }

        $pdo = db();
        try {
            $pdo->beginTransaction();
            foreach ($rows as $row) {
                $productRepo->create([
                    'sku' => $row['sku'],
                    'nombre' => $row['nombre'],
                    'slug' => $productRepo->uniqueSlug($row['nombre']),
                    'categoria_id' => $row['categoria_id'],
                    'precio' => (float) $row['precio'],
                    'stock' => (int) $row['stock'],
                    'descripcion_corta' => $row['descripcion_corta'],
                    'descripcion_larga' => $row['descripcion_larga'],
                    'imagen' => $row['imagen_path'],
                    'activo' => 1,
                    'destacado' => 0,
                ]);
            }
            $this->recordImport($pdo, $adminId, $originalName, count($rawRows), count($rows));
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($written as $path) {
                @unlink($path);
            }
            return $this->fail(['We could not complete the import. Check the file and try again.']);
        }

        return ['ok' => true, 'errors' => [], 'products' => count($rows)];
    }

    /** @return array{rows: array<int, array>, errors: string[]} */
    private function parseCsv(string $csv): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $first = null;
        while (($line = fgetcsv($stream, null, ',', '"', '')) !== false) {
            if ($line === [null] || (count($line) === 1 && trim((string) $line[0]) === '')) {
                continue;
            }
            $first = $line;
            break;
        }
        if ($first === null) {
            fclose($stream);
            return ['rows' => [], 'errors' => ['The products.csv file is empty']];
        }

        $first[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $first[0]) ?? (string) $first[0];
        $headers = array_map(static fn ($h) => trim((string) $h), $first);
        if ($headers !== self::HEADERS) {
            fclose($stream);
            return ['rows' => [], 'errors' => ['The CSV does not have the required columns']];
        }

        $rows = [];
        $errors = [];
        $rowNumber = 0;
        while (($line = fgetcsv($stream, null, ',', '"', '')) !== false) {
            if ($line === [null] || (count($line) === 1 && trim((string) $line[0]) === '')) {
                continue;
            }
            $rowNumber++;
            if (count($line) !== count(self::HEADERS)) {
                $errors[] = 'Row ' . $rowNumber . ': the number of columns does not match the header';
                continue;
            }
            $rows[$rowNumber - 1] = array_combine(self::HEADERS, array_map(static fn ($v) => (string) $v, $line));
        }
        fclose($stream);

        if ($rowNumber > self::MAX_ROWS) {
            return ['rows' => [], 'errors' => ['The CSV exceeds the maximum of 200 rows']];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    private function recordImport(\PDO $pdo, int $adminId, string $name, int $rows, int $products): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO imports (administrador_id, archivo, filas, productos_creados, estado, errores, creado_en)
             VALUES (?, ?, ?, ?, ?, NULL, NOW())'
        );
        $stmt->execute([$adminId, mb_substr($name, 0, 190), $rows, $products, 'completed']);
    }

    private function logImport(int $adminId, string $name, int $rows, int $products, string $status, array $errors): void
    {
        try {
            $stmt = db()->prepare(
                'INSERT INTO imports (administrador_id, archivo, filas, productos_creados, estado, errores, creado_en)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $adminId,
                mb_substr($name, 0, 190),
                $rows,
                $products,
                $status,
                json_encode($errors, JSON_UNESCAPED_UNICODE),
            ]);
        } catch (Throwable) {
            // The import log must not prevent showing the result.
        }
    }

    private function fail(array $errors): array
    {
        return ['ok' => false, 'errors' => $errors, 'products' => 0];
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
