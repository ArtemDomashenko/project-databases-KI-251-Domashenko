USE demo;

-- Додавання клієнтів
INSERT INTO `Client`
(first_name, last_name, phone, email)
VALUES
('Dmytro', 'Miller', '+380501212233', 'dmytro@example.com'),
('Ivan', 'Petrenko', '+380671234567', 'ivan@example.com'),
('Oleh', 'Kovalenko', '+380931234567', 'oleg@example.com'),
('Andrii', 'Kovalenko', '+380501112233', 'andriy1@example.com'),
('Oleksandr', 'Miller', '+380502223344', 'oleksandr2@example.com'),
('Iryna', 'Shevchenko', '+380503334455', 'iryna3@example.com'),
('Maksym', 'Bondarenko', '+380504445566', 'maksym4@example.com'),
('Olena', 'Tkachenko', '+380505556677', 'olena5@example.com'),
('Dmytro', 'Marchenko', '+380506667788', 'dmytro6@example.com'),
('Nataliia', 'Lysenko', '+380507778899', 'nataliya7@example.com');

-- Додавання категорій
INSERT INTO `Category`
(name, description)
VALUES
('Engine', 'Car engine spare parts'),
('Braking system', 'Brake system components'),
('Pendant', 'Car suspension parts'),
('Electricity', 'Vehicle electrical components'),
('Exhaust system', 'Car exhaust system'),
('Tires and Rims', 'Car tires and rims'),
('Fluids and Oils', 'Car fluids and oils'),
('Steering system', 'Vehicle steering system components'),
('Filters', 'Filters for cars'),
('Cooling system', 'Cooling system components');

-- Додавання автозапчастин
INSERT INTO `AutoPart`
(category_id, name, manufacturer, price, stock_quantity, description)
VALUES
(1, 'Oil Pump', 'Pierburg', 3500.00, 20, 'Car oil pump'),
(1, 'Piston Rings', 'Goetze', 1500.00, 14, 'Car Piston Rings'),
(2, 'Brake pads', 'Brembo', 850.00, 10, 'Front brake pads'),
(2, 'Brake disc', 'ATE', 1200.00, 8, 'Brake disc'),
(3, 'Rear shock absorber', 'KYB', 2800.00, 6, 'Rear shock absorber'),
(3, 'Rear suspension spring', 'Lesjofors', 950.00, 12, 'Rear suspension spring'),
(3, 'Front shock absorber', 'KYB', 2800.00, 6, 'Front shock absorber'),
(3, 'Front suspension spring', 'Lesjofors', 950.00, 12, 'Front suspension spring'),
(4, 'Battery', 'Varta', 3500.00, 5, 'Car battery'),
(4, 'Spark plug', 'NGK', 180.00, 30, 'Spark plug'),
(5, 'Muffler', 'Bosal', 1950.00, 20, 'Car muffler'),
(5, 'Catalytic Converter', 'Bosal', 3800.00, 20, 'Car catalytic Converter'),
(6, 'Summer Tires', 'Michelin', 7000.00, 25, 'Summer car tires'),
(6, 'Winter Tires', 'Michelin', 7000.00, 19, 'Winter car tires'),
(6, 'Car wheels', 'Zorat Wheels', 5000.00, 12, 'Car wheels'),
(7, 'Engine Oil', 'Motul', 3200.00, 15, 'Engine Oil'),
(7, 'Brake Fluid', 'Bosch', 320.00, 23, 'Brake Fluid DOT4'),
(7, 'Antifreeze', 'K2', 520.00, 19, 'Antifreeze'),
(8, 'Steering Rack', 'Bosch', 9200.00, 25, 'Steering Rack car'),
(8, 'Steering Column', 'Nexteer', 16000.00, 12, 'Steering Column car'),
(9, 'Oil filter', 'Bosch', 250.00, 20, 'Oil purification filter'),
(9, 'Air filter', 'MANN', 320.00, 15, 'Air purification filter'),
(10, 'Radiator', 'Denso', 6200.00, 18, 'Car radiator'),
(10, 'Cooling Fan', 'Denso', 5320.00, 19, 'Car Cooling Fan');

-- Додавання замовлень
INSERT INTO `Orders`
(client_id, order_date, status, total_amount)
VALUES
(1, '2026-11-20', 'Completed', 180.00),
(2, '2026-11-21', 'In processing', 850.00),
(3, '2026-11-22', 'Completed', 1500.00),
(4, '2026-11-15', 'Completed', 950.00),
(5, '2026-11-21', 'In processing', 3200.00),
(6, '2026-11-23', 'In processing', 3500.00),
(7, '2026-11-19', 'Completed', 250.00),
(8, '2026-11-21', 'In processing', 320.00),
(9, '2026-11-24', 'In processing', 7000.00),
(10, '2026-11-16', 'Completed', 5600.00);

-- Додавання позицій замовлень
INSERT INTO `OrderItem`
(order_id, part_id, quantity, price)
VALUES
(1, 10, 1, 180.00),
(2, 3, 1, 850.00),
(3, 2, 1, 1500.00),
(4, 6, 1, 950.00),
(5, 16, 1, 3200.00),
(6, 1, 1, 3500.00),
(7, 21, 1, 250.00),
(8, 17, 1, 320.00),
(9, 14, 1, 7000.00),
(10, 5, 2, 2800.00);