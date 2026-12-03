USE campus_equipment_checkout;

INSERT INTO categories (name, description)
SELECT 'Laptops', 'Laptops available for campus checkout'
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Laptops');

INSERT INTO equipment (category_id, asset_tag, name)
SELECT category_id, 'LAP-001', 'Dell Laptop'
FROM categories
WHERE name = 'Laptops'
  AND NOT EXISTS (SELECT 1 FROM equipment WHERE asset_tag = 'LAP-001');
