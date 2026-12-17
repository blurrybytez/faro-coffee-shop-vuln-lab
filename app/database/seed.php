<?php
declare(strict_types=1);

use Faro\Services\AuthService;

function seed_database(PDO $pdo): void
{
    $auth = new AuthService();
    $pdo->beginTransaction();
    try {
        $pdo->exec("INSERT INTO categories (id, nombre, slug, descripcion) VALUES
            (1, 'Coffee', 'coffee', 'Origin coffees roasted in small batches.'),
            (2, 'Table', 'table', 'Ceramic and wood pieces for every day.'),
            (3, 'Gifts', 'gifts', 'Details ready to wrap and give.')");

        $products = [
            ['CAF-001', 'High-Altitude Coffee', 'high-altitude-coffee', 1, 42.90, 12, 'Washed Cusco coffee with notes of cacao, panela and orange.', 'Grown at 1,900 meters above sea level in the La Convención valley and roasted in small batches every week. Grind fresh and enjoy a balanced cup with a long sweetness and citrus acidity.', '/assets/img/products/cafe-altura.svg', 1, 1, 1],
            ['CAF-002', 'Decaf Coffee', 'decaf-coffee', 1, 36.90, 8, 'Medium roast, water-process decaffeinated, smooth and sweet.', 'For those looking for an evening cup without caffeine. The water process preserves the natural sugars of the bean and leaves notes of chocolate and toasted almond.', '/assets/img/products/cafe-descafeinado.svg', 1, 0, 2],
            ['CAF-003', 'Signature Cold Brew', 'signature-cold-brew', 1, 28.50, 6, 'Cold-steeped for 16 hours. Ready to serve over ice.', 'A 500 ml bottle made with high-altitude coffee and filtered water, cold-steeped for 16 hours. Serve it neat, over ice or with a splash of milk.', '/assets/img/products/cold-brew.svg', 1, 0, 3],
            ['CAF-004', 'Hand Grinder', 'hand-grinder', 1, 79.00, 0, 'Wooden and cast iron grinder with adjustable grind size.', 'Zapote wood body and a conical cast iron mechanism. Adjust the grind for French press, pour over or moka. The lower catch box collects the freshly ground coffee.', '/assets/img/products/molinillo.svg', 1, 0, 4],
            ['CAF-005', 'Whole Bean Coffee 1 kg', 'whole-bean-coffee-1-kg', 1, 68.00, 11, 'Our house blend in a one-kilo bag for the week.', 'A blend of Cusco and Amazonas beans with a medium roast. Ideal for espresso, French press or filter coffee. Stays fresh for up to six weeks in its valve bag.', '/assets/img/products/cafe-grano.svg', 1, 0, 5],
            ['MES-001', 'Stoneware Mug', 'stoneware-mug', 2, 30.00, 10, 'Hand-glazed 300 ml stoneware mug. Each piece is unique.', 'Thrown and glazed by hand in deep green stoneware. Its wide handle and rounded base make it comfortable for your morning coffee. Approximate capacity: 300 ml. Microwave and dishwasher safe.', '/assets/img/products/taza-gres.svg', 1, 1, 6],
            ['MES-002', 'Cloud Mug', 'cloud-mug', 2, 29.90, 7, 'White earthenware mug with hand-painted clouds. 280 ml capacity.', 'A bright white earthenware mug with blue-grey clouds painted by hand, one by one. Approximate capacity: 280 ml. Suitable for cold and hot drinks.', '/assets/img/products/taza-nube.svg', 1, 0, 7],
            ['MES-003', 'Dessert Plate', 'dessert-plate', 2, 24.00, 9, 'Deep green stoneware plate, ideal for desserts and fruit.', 'A 16 cm dessert plate, thrown in stoneware and glazed in deep green. Pairs with the mugs from the Table line for a complete table setting.', '/assets/img/products/plato-postre.svg', 1, 0, 8],
            ['MES-004', 'Cloud Coffee Table', 'cloud-coffee-table', 2, 110.00, 3, 'Low solid wood table with a 60 cm rounded top.', 'A 60 cm diameter solid tornillo wood top with three angled legs and a natural oil finish. Height: 42 cm. Ships unassembled with tools and an assembly guide.', '/assets/img/products/mesa-centro.svg', 1, 1, 9],
            ['REG-001', 'Coffee Mug Set', 'coffee-mug-set', 3, 89.00, 6, 'Two stoneware mugs and a bag of high-altitude coffee in a gift box.', 'The gift for anyone who enjoys coffee without rushing: two 300 ml stoneware mugs, a 250 g bag of High-Altitude Coffee and a card for a handwritten note, in a recycled cardboard box.', '/assets/img/products/set-tazas.svg', 1, 1, 10],
            ['REG-002', 'Faro Gift Box', 'faro-gift-box', 3, 34.00, 15, 'Gift box with coffee, a mug and a handwritten card.', 'A ready-to-give box with a 250 g bag of coffee, a stoneware mug, a bag of panela and a card for your message. We wrap it in tissue paper and cotton ribbon.', '/assets/img/products/caja-regalo.svg', 1, 0, 11],
            ['REG-003', 'Wooden Spoon Set', 'wooden-spoon-set', 3, 39.00, 9, 'Four hand-carved zapote wood spoons.', 'A set of four kitchen spoons carved and sanded by hand in zapote wood, treated with linseed oil. Ideal for pots, pans and salad bowls. Hand wash.', '/assets/img/products/cucharas.svg', 1, 0, 12],
            ['CAF-900', 'Reserve Coffee 2025', 'reserve-coffee-2025', 1, 58.00, 5, 'Limited-edition seasonal coffee, sold out in store.', 'A 2025 seasonal micro-lot, fermented in cherry and sun-dried. This edition is no longer for sale; we keep it in the internal catalog as a reference for our reserve collection.', '/assets/img/products/cafe-reserva.svg', 0, 0, 13],
            ['MES-900', 'Retired Mug', 'retired-mug', 2, 26.00, 4, 'Old ceramic mug retired from the seasonal catalog.', "A piece from Faro Store's first collection, retired from the catalog when we renewed our glazes. It is kept in internal inventory as a design reference and is not available for sale.", '/assets/img/products/taza-retirada.svg', 0, 0, 14],
        ];

        $insertProduct = $pdo->prepare(
            'INSERT INTO products (sku, nombre, slug, categoria_id, precio, stock, descripcion_corta, descripcion_larga, imagen, activo, destacado, creado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY))'
        );
        foreach ($products as $p) {
            $insertProduct->execute([$p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10], 30 - $p[11]]);
        }

        $users = [
            [1, 'Elena Quispe', 'admin@faro.test', '240610708', 'administrador'],
            [2, 'Mateo Salinas', 'operaciones@faro.test', 'FaroAdmin2026!', 'administrador'],
            [3, 'Camila Rojas', 'cliente@faro.test', 'Cliente2026!', 'cliente'],
            [4, 'Lucía Ramírez', 'lucia@faro.test', 'Lucia2026!', 'cliente'],
            [5, 'Diego Salazar', 'diego@faro.test', 'Diego2026!', 'cliente'],
        ];
        $insertUser = $pdo->prepare(
            'INSERT INTO users (id, nombre, correo, contrasena_hash, rol, creado_en) VALUES (?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL 60 DAY))'
        );
        foreach ($users as [$id, $name, $email, $plain, $role]) {
            $insertUser->execute([$id, $name, $email, $auth->hashPassword($plain), $role]);
        }

        $productIds = [];
        foreach ($pdo->query('SELECT id, sku, nombre, precio FROM products')->fetchAll() as $row) {
            $productIds[$row['sku']] = $row;
        }

        $orders = [
            [
                'numero' => 'FS-000001', 'cliente_id' => 3, 'estado' => 'entregado',
                'nombre_entrega' => 'Camila Rojas', 'telefono' => '+51 987 654 321',
                'direccion' => 'Av. Los Laureles 245, Apt 302', 'ciudad' => 'Lima', 'referencia' => 'Miraflores. Green gate, buzzer 302.',
                'creado_sql' => 'DATE_SUB(NOW(), INTERVAL 5 DAY)', 'actualizado_sql' => 'DATE_SUB(NOW(), INTERVAL 3 DAY)',
                'items' => [['CAF-001', 1], ['MES-001', 1]],
            ],
            [
                'numero' => 'FS-000002', 'cliente_id' => 3, 'estado' => 'enviado',
                'nombre_entrega' => 'Camila Rojas', 'telefono' => '+51 987 654 321',
                'direccion' => 'Av. Los Laureles 245, Apt 302', 'ciudad' => 'Lima', 'referencia' => 'Miraflores. Leave with the front desk.',
                'creado_sql' => 'DATE_SUB(NOW(), INTERVAL 2 DAY)', 'actualizado_sql' => 'DATE_SUB(NOW(), INTERVAL 1 DAY)',
                'items' => [['MES-004', 1], ['REG-002', 1]],
            ],
            [
                'numero' => 'FS-000003', 'cliente_id' => 4, 'estado' => 'pendiente',
                'nombre_entrega' => 'Lucía Ramírez', 'telefono' => '+51 912 345 678',
                'direccion' => 'Jr. Unión 456, Unit B', 'ciudad' => 'Lima', 'referencia' => 'Barranco. House with a blue door.',
                'creado_sql' => 'DATE_SUB(NOW(), INTERVAL 1 DAY)', 'actualizado_sql' => 'DATE_SUB(NOW(), INTERVAL 1 DAY)',
                'items' => [['REG-001', 1], ['CAF-003', 1]],
            ],
            [
                'numero' => 'FS-000004', 'cliente_id' => 3, 'estado' => 'preparando',
                'nombre_entrega' => 'Camila Rojas', 'telefono' => '+51 987 654 321',
                'direccion' => 'Av. Los Laureles 245, Apt 302', 'ciudad' => 'Lima', 'referencia' => 'Miraflores. Green gate, buzzer 302.',
                'creado_sql' => 'DATE_SUB(NOW(), INTERVAL 2 HOUR)', 'actualizado_sql' => 'DATE_SUB(NOW(), INTERVAL 30 MINUTE)',
                'items' => [['CAF-005', 1], ['MES-002', 1]],
            ],
            [
                'numero' => 'FS-000005', 'cliente_id' => 5, 'estado' => 'cancelado',
                'nombre_entrega' => 'Diego Salazar', 'telefono' => '+51 998 112 233',
                'direccion' => 'Av. Arequipa 2100, Tower 2', 'ciudad' => 'Lima', 'referencia' => 'Lince. Leave at reception.',
                'creado_sql' => 'DATE_SUB(NOW(), INTERVAL 3 DAY)', 'actualizado_sql' => 'DATE_SUB(NOW(), INTERVAL 2 DAY)',
                'items' => [['CAF-004', 1], ['CAF-001', 1]],
            ],
        ];

        $insertItem = $pdo->prepare(
            'INSERT INTO order_items (pedido_id, producto_id, sku, nombre_producto, precio_unitario, cantidad, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        foreach ($orders as $index => $order) {
            $subtotal = 0.0;
            $items = [];
            foreach ($order['items'] as [$sku, $qty]) {
                $p = $productIds[$sku];
                $line = round((float) $p['precio'] * $qty, 2);
                $subtotal += $line;
                $items[] = [$p, $qty, $line];
            }
            $subtotal = round($subtotal, 2);
            $shipping = $subtotal >= 100.0 ? 0.0 : 12.0;
            $total = round($subtotal + $shipping, 2);
            $id = $index + 1;

            $sql = str_replace(
                ['__CREADO__', '__ACTUALIZADO__'],
                [$order['creado_sql'], $order['actualizado_sql']],
                'INSERT INTO orders (id, numero, cliente_id, estado, metodo_pago, nombre_entrega, telefono, direccion, ciudad, referencia, subtotal, envio, total, creado_en, actualizado_en)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, __CREADO__, __ACTUALIZADO__)'
            );
            $pdo->prepare($sql)->execute([
                $id, $order['numero'], $order['cliente_id'], $order['estado'], 'contra_entrega',
                $order['nombre_entrega'], $order['telefono'], $order['direccion'], $order['ciudad'], $order['referencia'],
                $subtotal, $shipping, $total,
            ]);
            foreach ($items as [$p, $qty, $line]) {
                $insertItem->execute([$id, (int) $p['id'], $p['sku'], $p['nombre'], (float) $p['precio'], $qty, $line]);
            }
        }

        $pdo->commit();

        $pdo->exec("ALTER TABLE categories AUTO_INCREMENT = 4");
        $pdo->exec("ALTER TABLE products AUTO_INCREMENT = 15");
        $pdo->exec("ALTER TABLE users AUTO_INCREMENT = 6");
        $pdo->exec("ALTER TABLE orders AUTO_INCREMENT = 6");
        $pdo->exec("ALTER TABLE order_items AUTO_INCREMENT = 20");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
